<?php
/**
 * Ahmedabad PG Manager — Manager Payments & Cash Book
 * Records manual cash/bank transfers and monitors online transactions
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('manager', '../login.php');

$managerId = (int)$_SESSION['user_id'];
$preSelectedBooking = (int)($_GET['booking_id'] ?? 0);

$msgSuccess = '';
$msgError = '';

// Handle Manual Payment Entry
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'record_payment') {
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $paymentMethod = $_POST['payment_method'] ?? 'cash';
    $validMethods = ['cash', 'upi', 'netbanking', 'card', 'online'];
    if (!in_array($paymentMethod, $validMethods, true)) {
        $paymentMethod = 'cash';
    }
    $rentMonth = trim($_POST['rent_month'] ?? date('F Y'));
    $receiptRef = trim($_POST['transaction_id'] ?? '');
    if (empty($receiptRef)) {
        $prefix = match($paymentMethod) {
            'cash' => 'CASH_REC_',
            'upi' => 'UPI_MGR_',
            'netbanking' => 'NEFT_MGR_',
            'card' => 'POS_MGR_',
            default => 'OFFLINE_'
        };
        $receiptRef = $prefix . strtoupper(substr(md5(uniqid((string)mt_rand(), true)), 0, 10));
    }
    $notes = "Monthly rent for " . $rentMonth . " (" . strtoupper($paymentMethod) . ")";

    // Verify booking belongs to this manager
    $stmt = $pdo->prepare("
        SELECT bk.*, b.bed_id 
        FROM bookings bk
        JOIN beds b ON bk.bed_id = b.bed_id
        JOIN rooms r ON b.room_id = r.room_id
        JOIN pg_properties p ON r.pg_id = p.pg_id
        WHERE bk.booking_id = ? AND p.manager_id = ?
    ");
    $stmt->execute([$bookingId, $managerId]);
    $booking = $stmt->fetch();

    if (!$booking) {
        $msgError = "Unauthorized: This booking does not belong to your PG properties.";
    } elseif ($amount <= 0) {
        $msgError = "Amount must be greater than zero.";
    } else {
        // Check for duplicate payment for the same rent month
        $dupCheck = $pdo->prepare("
            SELECT payment_id, transaction_id FROM payments 
            WHERE booking_id = ? AND status = 'paid' AND notes LIKE ?
        ");
        $dupCheck->execute([$bookingId, "%" . $rentMonth . "%"]);
        $existingPay = $dupCheck->fetch();

        if ($existingPay) {
            $msgError = "Duplicate Payment Prevented: Rent for {$rentMonth} is already recorded on Booking #{$bookingId} (Ref: {$existingPay['transaction_id']}).";
        } else {
            try {
                $pdo->beginTransaction();

                $ins = $pdo->prepare("
                    INSERT INTO payments (booking_id, tenant_id, amount, payment_method, transaction_id, payment_date, status, notes)
                    VALUES (?, ?, ?, ?, ?, NOW(), 'paid', ?)
                ");
                $ins->execute([$bookingId, $booking['tenant_id'], $amount, $paymentMethod, $receiptRef, $notes]);

                // Ensure bed is marked occupied
                $updBed = $pdo->prepare("UPDATE beds SET status = 'occupied' WHERE bed_id = ?");
                $updBed->execute([$booking['bed_id']]);

                $pdo->commit();
                $msgSuccess = "Rent payment of " . formatCurrency($amount) . " for {$rentMonth} recorded successfully under Ref: $receiptRef";
            } catch (Exception $e) {
                $pdo->rollBack();
                $msgError = "Payment failed: " . $e->getMessage();
            }
        }
    }
}

// Handle Manager Updating their UPI ID and QR Code
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_payment_credentials') {
    $upiId = trim($_POST['upi_id'] ?? '');
    $qrPath = null;

    if (isset($_FILES['qr_code_file']) && $_FILES['qr_code_file']['error'] === UPLOAD_ERR_OK) {
        $fileTmp = $_FILES['qr_code_file']['tmp_name'];
        $fileName = $_FILES['qr_code_file']['name'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'svg'];
        if (in_array($ext, $allowed)) {
            $uploadDir = __DIR__ . '/../uploads/qr/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $newFileName = 'qr_mgr_' . $managerId . '_' . time() . '.' . $ext;
            if (move_uploaded_file($fileTmp, $uploadDir . $newFileName)) {
                $qrPath = 'uploads/qr/' . $newFileName;
            }
        }
    }

    if (empty($upiId)) {
        $msgError = "UPI ID cannot be blank.";
    } else {
        try {
            if ($qrPath) {
                $upd = $pdo->prepare("UPDATE users SET upi_id = ?, qr_code = ? WHERE user_id = ?");
                $upd->execute([$upiId, $qrPath, $managerId]);
                $updPg = $pdo->prepare("UPDATE pg_properties SET manager_upi_id = ?, manager_qr_code = ? WHERE manager_id = ?");
                $updPg->execute([$upiId, $qrPath, $managerId]);
            } else {
                $upd = $pdo->prepare("UPDATE users SET upi_id = ? WHERE user_id = ?");
                $upd->execute([$upiId, $managerId]);
                $updPg = $pdo->prepare("UPDATE pg_properties SET manager_upi_id = ? WHERE manager_id = ?");
                $updPg->execute([$upiId, $managerId]);
            }
            $msgSuccess = "Your UPI ID & QR Code have been updated! All tenants living in your properties will now remit rent to these credentials.";
        } catch (Exception $e) {
            $msgError = "Failed to update payment settings: " . $e->getMessage();
        }
    }
}

// Fetch manager record
$mgrStmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$mgrStmt->execute([$managerId]);
$managerUser = $mgrStmt->fetch();

// Fetch active bookings in this manager's PGs for dropdown
$bookStmt = $pdo->prepare("
    SELECT bk.booking_id, bk.rent_amount, u.name as tenant_name, p.pg_name, r.room_number, b.bed_number
    FROM bookings bk
    JOIN users u ON bk.tenant_id = u.user_id
    JOIN beds b ON bk.bed_id = b.bed_id
    JOIN rooms r ON b.room_id = r.room_id
    JOIN pg_properties p ON r.pg_id = p.pg_id
    WHERE p.manager_id = ? AND bk.status = 'approved'
    ORDER BY p.pg_name, u.name
");
$bookStmt->execute([$managerId]);
$activeBookings = $bookStmt->fetchAll();

// Fetch payments for this manager's PGs
$payStmt = $pdo->prepare("
    SELECT pm.*, u.name as tenant_name, p.pg_name, r.room_number, b.bed_number
    FROM payments pm
    JOIN bookings bk ON pm.booking_id = bk.booking_id
    JOIN users u ON pm.tenant_id = u.user_id
    JOIN beds b ON bk.bed_id = b.bed_id
    JOIN rooms r ON b.room_id = r.room_id
    JOIN pg_properties p ON r.pg_id = p.pg_id
    WHERE p.manager_id = ?
    ORDER BY pm.payment_date DESC
");
$payStmt->execute([$managerId]);
$payments = $payStmt->fetchAll();

$pageTitle = "Payments & Collections";
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <?php $activeNav = 'payments'; require_once __DIR__ . '/../includes/sidebar-manager.php'; ?>

    <!-- Main Content -->
    <main class="dashboard-main">
        <div class="dash-header">
            <div>
                <h1>Rent Collections & Manual Payments</h1>
                <p style="color: var(--slate-600); font-size: 0.95rem;">Monitor online settlements and log manual cash or direct bank transfers.</p>
            </div>
        </div>

        <?php if (!empty($msgSuccess)): ?>
            <div class="flash-alert flash-success" style="border-radius: var(--radius-md); margin-bottom: 20px;">
                ✓ <?= e($msgSuccess) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($msgError)): ?>
            <div class="flash-alert flash-error" style="border-radius: var(--radius-md); margin-bottom: 20px;">
                ⚠️ <?= e($msgError) ?>
            </div>
        <?php endif; ?>

        <!-- Dedicated Manager UPI & QR Code Settings Card -->
        <div style="background: var(--white); padding: 26px; border-radius: var(--radius-lg); border: 1px solid var(--slate-200); box-shadow: var(--shadow-sm); margin-bottom: 30px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px; border-bottom: 1px solid var(--slate-100); pb-3;">
                <div>
                    <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--dark); margin: 0; display: flex; align-items: center; gap: 8px;">
                        <span>💳 Manager UPI ID &amp; QR Code Gateway</span>
                        <span style="font-size: 0.72rem; padding: 2px 8px; border-radius: 999px; background: #ecfdf5; color: #047857; font-weight: 700; border: 1px solid #a7f3d0;">Direct Escrow</span>
                    </h3>
                    <p style="font-size: 0.85rem; color: var(--slate-500); margin: 4px 0 0 0;">
                        Upload your personal banking QR code and register your UPI ID. Only tenants living in your managed properties can pay to this account.
                    </p>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 200px; gap: 24px; align-items: center;">
                <form method="POST" action="payments.php" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 16px;">
                    <input type="hidden" name="action" value="update_payment_credentials">

                    <div class="form-group">
                        <label for="upi_id">Your Official Manager UPI ID (VPA) *</label>
                        <input type="text" name="upi_id" id="upi_id" required 
                               value="<?= e($managerUser['upi_id'] ?? 'rajesh.swastik@icici') ?>" 
                               placeholder="e.g. yourname.pg@okaxis" 
                               style="font-family: monospace; font-weight: 700;">
                        <span style="font-size: 0.75rem; color: var(--slate-500); margin-top: 2px; display: block;">
                            Used for GPay, PhonePe, Paytm &amp; BHIM direct remittances.
                        </span>
                    </div>

                    <div class="form-group">
                        <label for="qr_code_file">Upload Your Distinct QR Code (From Computer / Mobile Storage)</label>
                        <input type="file" name="qr_code_file" id="qr_code_file" accept="image/*"
                               onchange="if(this.files && this.files[0]) { var r = new FileReader(); r.onload = function(e){ document.getElementById('mgrQrPreview').src = e.target.result; }; r.readAsDataURL(this.files[0]); }"
                               style="width: 100%; font-size: 0.85rem; padding: 8px; border: 1px solid var(--slate-300); border-radius: var(--radius-sm); background: var(--slate-50);">
                        <span style="font-size: 0.75rem; color: var(--slate-500); margin-top: 2px; display: block;">
                            Supports SVG, PNG, JPG, or WebP.
                        </span>
                    </div>

                    <div style="background: #fefce8; border: 1px solid #fef08a; padding: 12px; border-radius: 8px; font-size: 0.78rem; color: #854d0e;">
                        🛡️ <strong>Direct Property Transfer:</strong> Tenants can ONLY pay the manager whose PG they are currently living in. Unlinked tenants from other PGs cannot send rent to your account.
                    </div>

                    <div>
                        <button type="submit" class="btn btn-primary">Save UPI &amp; QR Settings</button>
                    </div>
                </form>

                <!-- Live QR Preview -->
                <div style="background: #0f172a; border-radius: 16px; padding: 16px; text-align: center; color: #ffffff;">
                    <span style="font-size: 0.68rem; text-transform: uppercase; font-weight: 800; color: #f59e0b; display: block; margin-bottom: 8px;">
                        Live QR Code
                    </span>
                    <div style="background: #ffffff; padding: 8px; border-radius: 10px; display: inline-block;">
                        <img id="mgrQrPreview" 
                             src="../<?= e(!empty($managerUser['qr_code']) ? $managerUser['qr_code'] : 'assets/images/qr_manager_rajesh.svg') ?>" 
                             alt="Manager QR" 
                             style="width: 130px; height: 130px; object-fit: contain; display: block;"
                             onerror="this.onerror=null; this.src='../assets/images/qr_manager_rajesh.svg';">
                    </div>
                    <div style="font-size: 0.72rem; font-family: monospace; color: #cbd5e1; margin-top: 8px; word-break: break-all;">
                        <?= e($managerUser['upi_id'] ?? 'rajesh.swastik@icici') ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Record Manual Payment Form -->
        <?php if (!empty($activeBookings)): ?>
            <div style="background: var(--white); padding: 24px; border-radius: var(--radius-lg); border: 1px solid var(--slate-200); box-shadow: var(--shadow-sm); margin-bottom: 30px;">
                <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--dark); margin-bottom: 16px;">Record Cash or Bank Collection</h3>

                <form method="POST" action="payments.php" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)) 160px; gap: 14px; align-items: flex-end;">
                    <input type="hidden" name="action" value="record_payment">

                    <div class="form-group">
                        <label for="booking_id">Select Tenant / Stay *</label>
                        <select name="booking_id" id="booking_id" required onchange="updateBookingRent(this)">
                            <?php foreach ($activeBookings as $ab): ?>
                                <option value="<?= (int)$ab['booking_id'] ?>" data-rent="<?= (float)$ab['rent_amount'] ?>" <?= ($preSelectedBooking === (int)$ab['booking_id']) ? 'selected' : '' ?>>
                                    <?= e($ab['tenant_name']) ?> — Room <?= e($ab['room_number']) ?> (<?= e($ab['pg_name']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="rent_month">Rent Month *</label>
                        <select name="rent_month" id="rent_month" required>
                            <?php
                            $curr = new DateTime();
                            for ($m = -2; $m <= 3; $m++) {
                                $dt = (clone $curr)->modify("$m months");
                                $mVal = $dt->format('F Y');
                                $sel = ($m === 0) ? 'selected' : '';
                                echo "<option value=\"$mVal\" $sel>$mVal</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="amount">Amount Collected (₹) *</label>
                        <input type="number" step="100" name="amount" id="amount" required placeholder="e.g. 8500" value="<?= (!empty($activeBookings[0]['rent_amount'])) ? (float)$activeBookings[0]['rent_amount'] : '' ?>">
                    </div>

                    <div class="form-group">
                        <label for="payment_method">Payment Method</label>
                        <select name="payment_method" id="payment_method">
                            <option value="cash" selected>💵 Cash Handover</option>
                            <option value="upi">📱 Direct UPI / QR</option>
                            <option value="netbanking">🏦 Bank Transfer / NEFT</option>
                            <option value="card">💳 Debit / Credit Card</option>
                            <option value="online">🌐 Online Portal</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="transaction_id">Receipt / Reference No</label>
                        <input type="text" name="transaction_id" id="transaction_id" placeholder="Auto-generated if blank">
                    </div>

                    <div>
                        <button type="submit" class="btn btn-primary" style="width: 100%;">Record Collection</button>
                    </div>
                </form>
            </div>

            <script>
            function updateBookingRent(selectElem) {
                const opt = selectElem.options[selectElem.selectedIndex];
                if (opt && opt.dataset.rent) {
                    document.getElementById('amount').value = opt.dataset.rent;
                }
            }
            // Trigger on load for pre-selected booking
            window.addEventListener('DOMContentLoaded', function() {
                const sel = document.getElementById('booking_id');
                if (sel) updateBookingRent(sel);
            });
            </script>
        <?php endif; ?>

        <!-- Payments Table -->
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Receipt ID</th>
                        <th>Tenant</th>
                        <th>PG Property</th>
                        <th>Room / Bed</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Reference / TXN</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Receipt</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($payments)): ?>
                        <?php foreach ($payments as $p): ?>
                            <tr>
                                <td>#<?= (int)$p['payment_id'] ?></td>
                                <td><strong><?= e($p['tenant_name']) ?></strong></td>
                                <td><?= e($p['pg_name']) ?></td>
                                <td>Room <?= e($p['room_number']) ?> - <?= e($p['bed_number']) ?></td>
                                <td><strong><?= formatCurrency($p['amount']) ?></strong></td>
                                <td><span style="text-transform: capitalize;"><?= str_replace('_', ' ', e($p['payment_method'])) ?></span></td>
                                <td><code><?= e($p['transaction_id'] ?? 'OFFLINE') ?></code></td>
                                <td><?= formatDate($p['payment_date']) ?></td>
                                <td><span class="badge badge-approved"><?= ucfirst(e($p['status'])) ?></span></td>
                                <td>
                                    <a href="../tenant/payment-receipt.php?payment_id=<?= (int)$p['payment_id'] ?>" target="_blank" class="btn btn-outline-sm" style="font-size: 0.72rem; padding: 2px 8px; border-color: #2563eb; color: #2563eb;">
                                        📄 View Receipt
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" style="text-align: center; padding: 40px; color: var(--slate-500);">
                                No payment records logged for your properties.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
