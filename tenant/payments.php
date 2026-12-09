<?php
/**
 * Ahmedabad PG Manager — Tenant Payments & UPI QR Code Generator
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('tenant', '../login.php');

$tenantId = (int)$_SESSION['user_id'];
$preSelectedBookingId = (int)($_GET['booking_id'] ?? 0);

$paymentSuccess = '';
$paymentError = '';
$newPaymentId = 0;
$txnId = '';
$paidAmount = 0;

// Handle Online / UPI / Card / NetBanking Payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'make_payment') {
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $paymentMethod = $_POST['payment_method'] ?? 'upi';
    $rentMonth = trim($_POST['rent_month'] ?? date('F Y'));
    if (empty($rentMonth)) $rentMonth = date('F Y');

    // Verify booking belongs to this tenant and is approved or pending
    $stmt = $pdo->prepare("
        SELECT bk.*, r.room_number, b.bed_number, p.pg_name 
        FROM bookings bk
        JOIN beds b ON bk.bed_id = b.bed_id
        JOIN rooms r ON b.room_id = r.room_id
        JOIN pg_properties p ON r.pg_id = p.pg_id
        WHERE bk.booking_id = ? AND bk.tenant_id = ? AND bk.status IN ('approved', 'pending')
    ");
    $stmt->execute([$bookingId, $tenantId]);
    $booking = $stmt->fetch();

    if (!$booking) {
        $paymentError = "Invalid booking selection. Please select an active or pending booking.";
    } elseif ($amount <= 0) {
        $paymentError = "Please specify a valid payment amount.";
    } else {
        // Prevent duplicate payment: check if rent for this month has already been settled
        $dupCheck = $pdo->prepare("
            SELECT payment_id, transaction_id, payment_date 
            FROM payments 
            WHERE booking_id = ? AND status = 'paid' AND notes LIKE ?
        ");
        $dupCheck->execute([$bookingId, "%$rentMonth%"]);
        $existingPay = $dupCheck->fetch();

        if ($existingPay) {
            $paymentError = "Duplicate Payment Prevented: Rent for {$rentMonth} has already been verified and settled on Booking #{$bookingId} (Transaction Ref: {$existingPay['transaction_id']}).";
        } else {
            // Rapid submission check (within 30 seconds for same booking)
            $rapidCheck = $pdo->prepare("
                SELECT payment_id 
                FROM payments 
                WHERE booking_id = ? AND tenant_id = ? AND status = 'paid' AND payment_date >= DATE_SUB(NOW(), INTERVAL 30 SECOND)
            ");
            $rapidCheck->execute([$bookingId, $tenantId]);
            if ($rapidCheck->fetch()) {
                $paymentError = "Duplicate Payment Prevented: A payment was just recorded for this booking a few moments ago. Please check your transaction history below.";
            } else {
                $prefix = match($paymentMethod) {
                    'card' => 'CARD_AHM_',
                    'netbanking' => 'NETB_AHM_',
                    'cash' => 'CASH_REC_',
                    default => 'UPI_AHM_'
                };
                $txnId = $prefix . strtoupper(substr(md5(uniqid((string)mt_rand(), true)), 0, 10));
                $notes = "Monthly rent for " . $rentMonth . " (" . strtoupper($paymentMethod) . ")";

                try {
                    $pdo->beginTransaction();

                    // Insert payment record
                    $insPay = $pdo->prepare("
                        INSERT INTO payments (booking_id, tenant_id, amount, payment_method, transaction_id, payment_date, status, notes)
                        VALUES (?, ?, ?, ?, ?, NOW(), 'paid', ?)
                    ");
                    $insPay->execute([$bookingId, $tenantId, $amount, $paymentMethod, $txnId, $notes]);
                    $newPaymentId = (int)$pdo->lastInsertId();

                    // If booking was pending, confirm it now
                    if ($booking['status'] === 'pending') {
                        $updBk = $pdo->prepare("UPDATE bookings SET status = 'approved' WHERE booking_id = ?");
                        $updBk->execute([$bookingId]);
                    }

                    // Ensure bed is firmly marked occupied
                    $updBed = $pdo->prepare("UPDATE beds SET status = 'occupied' WHERE bed_id = ?");
                    $updBed->execute([$booking['bed_id']]);

                    $pdo->commit();
                    $paidAmount = $amount;
                    $paymentSuccess = "Payment of " . formatCurrency($amount) . " confirmed for {$rentMonth}! Transaction Ref: " . $txnId;
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $paymentError = "Payment failed to record: " . $e->getMessage();
                }
            }
        }
    }
}

// Check if manager_upi_id column exists in pg_properties for backward compatibility
$hasMgrCols = false;
try {
    $chkCol = $pdo->query("SHOW COLUMNS FROM pg_properties LIKE 'manager_upi_id'");
    $hasMgrCols = ($chkCol && $chkCol->rowCount() > 0);
} catch (Exception $e) {
    $hasMgrCols = false;
}

$upiSelect = $hasMgrCols 
    ? "p.manager_upi_id, p.manager_qr_code, u.name AS manager_name, u.upi_id AS user_upi_id, u.qr_code AS user_qr_code" 
    : "'rajesh.swastik@icici' AS manager_upi_id, 'assets/images/qr_manager_rajesh.svg' AS manager_qr_code, u.name AS manager_name, 'rajesh.swastik@icici' AS user_upi_id, 'assets/images/qr_manager_rajesh.svg' AS user_qr_code";

// Fetch Tenant Bookings ready for payment (Approved + Pending)
$apprStmt = $pdo->prepare("
    SELECT bk.*, p.pg_name, {$upiSelect},
           r.room_number, b.bed_number
    FROM bookings bk
    JOIN beds b ON bk.bed_id = b.bed_id
    JOIN rooms r ON b.room_id = r.room_id
    JOIN pg_properties p ON r.pg_id = p.pg_id
    LEFT JOIN users u ON p.manager_id = u.user_id
    WHERE bk.tenant_id = ? AND bk.status IN ('approved', 'pending')
    ORDER BY bk.booking_date DESC
");
$apprStmt->execute([$tenantId]);
$approvedBookings = $apprStmt->fetchAll();

// Fetch Payment History
$histStmt = $pdo->prepare("
    SELECT pm.*, p.pg_name, r.room_number, b.bed_number
    FROM payments pm
    JOIN bookings bk ON pm.booking_id = bk.booking_id
    JOIN beds b ON bk.bed_id = b.bed_id
    JOIN rooms r ON b.room_id = r.room_id
    JOIN pg_properties p ON r.pg_id = p.pg_id
    WHERE pm.tenant_id = ?
    ORDER BY pm.payment_date DESC
");
$histStmt->execute([$tenantId]);
$payments = $histStmt->fetchAll();

$pageTitle = "Payments & Rent Settlement — Ahmedabad PG Manager";
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <?php $activeNav = 'payments'; require_once __DIR__ . '/../includes/sidebar-tenant.php'; ?>

    <!-- Main Content -->
    <main class="dashboard-main">
        <div class="dash-header">
            <div>
                <h1>Rent Payments &amp; Invoices</h1>
                <p style="color: var(--slate-600); font-size: 0.95rem;">Instant rent settlement with dynamic UPI QR code generator, Card/NetBanking, and official HRA receipts.</p>
            </div>
            <a href="download-stay-summary.php" target="_blank" class="btn btn-outline" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 700;">
                📄 HRA Tax Certificate
            </a>
        </div>

        <?php if (!empty($paymentSuccess)): ?>
            <!-- Animated Payment Done Modal Screen -->
            <div id="paymentSuccessModal" style="position: fixed; inset: 0; background: rgba(15, 23, 42, 0.8); backdrop-filter: blur(8px); z-index: 9999; display: flex; align-items: center; justify-content: center; padding: 20px;">
                <div style="background: white; border-radius: 24px; padding: 40px 32px; max-width: 480px; width: 100%; text-align: center; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35); animation: popIn 0.35s ease-out;">
                    <!-- Animated Check Circle -->
                    <div style="width: 80px; height: 80px; background: #ecfdf5; border-radius: 50%; margin: 0 auto 20px auto; display: flex; align-items: center; justify-content: center; border: 4px solid #10b981;">
                        <svg style="width: 44px; height: 44px; color: #059669;" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>

                    <h2 style="font-size: 1.6rem; font-weight: 800; color: #0f172a; margin-bottom: 8px;">Payment Confirmed!</h2>
                    <p style="color: #64748b; font-size: 0.92rem; margin-bottom: 24px;">Your rent payment has been successfully recorded and your bed reservation is fully confirmed.</p>

                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px; margin-bottom: 24px; text-align: left; font-size: 0.85rem;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                            <span style="color: #64748b;">Transaction Status:</span>
                            <span style="color: #059669; font-weight: 800;">✓ SETTLED &amp; VERIFIED</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                            <span style="color: #64748b;">Amount Paid:</span>
                            <span style="color: #0f172a; font-weight: 800; font-size: 1.05rem;"><?= formatCurrency($paidAmount) ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: #64748b;">Transaction Ref:</span>
                            <span style="font-family: monospace; color: #2563eb; font-weight: 700;"><?= e($txnId) ?></span>
                        </div>
                    </div>

                    <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
                        <?php if (!empty($newPaymentId)): ?>
                            <a href="payment-receipt.php?payment_id=<?= $newPaymentId ?>" target="_blank" class="btn btn-primary" style="flex: 1; min-width: 170px; padding: 12px; font-weight: 700; background: #2563eb; border: none; border-radius: 12px; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 6px;">
                                🖨️ View &amp; Print Receipt
                            </a>
                        <?php endif; ?>
                        <button onclick="document.getElementById('paymentSuccessModal').style.display='none'" class="btn btn-primary" style="flex: 1; min-width: 140px; padding: 12px; font-weight: 700; background: #059669; border: none; border-radius: 12px;">
                            ✓ Done
                        </button>
                    </div>
                </div>
            </div>

            <style>
                @keyframes popIn {
                    0% { transform: scale(0.85); opacity: 0; }
                    100% { transform: scale(1); opacity: 1; }
                }
            </style>
        <?php endif; ?>

        <?php if (!empty($paymentError)): ?>
            <div class="flash-alert flash-error" style="border-radius: var(--radius-md); margin-bottom: 24px;">
                ⚠️ <?= e($paymentError) ?>
            </div>
        <?php endif; ?>

        <!-- Active Pay Rent Card -->
        <?php if (!empty($approvedBookings)): 
            $selectedBooking = $approvedBookings[0];
            if ($preSelectedBookingId > 0) {
                foreach ($approvedBookings as $bCandidate) {
                    if ((int)$bCandidate['booking_id'] === $preSelectedBookingId) {
                        $selectedBooking = $bCandidate;
                        break;
                    }
                }
            }
            $defaultMgrName = $selectedBooking['manager_name'] ?? 'PG Manager';
            $defaultMgrUpi = !empty($selectedBooking['manager_upi_id']) ? $selectedBooking['manager_upi_id'] : (!empty($selectedBooking['user_upi_id']) ? $selectedBooking['user_upi_id'] : 'rajesh.swastik@icici');
            $defaultMgrQr = !empty($selectedBooking['manager_qr_code']) ? $selectedBooking['manager_qr_code'] : (!empty($selectedBooking['user_qr_code']) ? $selectedBooking['user_qr_code'] : 'assets/images/qr_manager_rajesh.svg');
            $defaultRent = (float)$selectedBooking['rent_amount'];
        ?>
            <div style="background: var(--white); padding: 30px; border-radius: 20px; border: 1px solid var(--slate-200); box-shadow: 0 4px 12px rgba(0,0,0,0.03); margin-bottom: 32px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 22px; flex-wrap: wrap; gap: 10px;">
                    <div>
                        <h3 style="font-size: 1.35rem; font-weight: 800; color: var(--dark); margin: 0;">Make Rent Payment</h3>
                        <p style="font-size: 0.85rem; color: var(--slate-500); margin: 4px 0 0 0;">Zero brokerage direct manager settlement for your Ahmedabad accommodation.</p>
                    </div>
                    <span style="background: #f0fdf4; color: #166534; font-size: 0.75rem; font-weight: 800; padding: 6px 14px; border-radius: 20px; border: 1px solid #bbf7d0;">
                        🔒 256-Bit SSL Encrypted
                    </span>
                </div>

                <!-- Booking, Rent Month & Amount Selector -->
                <div style="display: grid; grid-template-columns: 2fr 1.2fr 1fr; gap: 16px; margin-bottom: 24px;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="booking_id" style="font-size: 0.82rem; font-weight: 700; color: #334155; text-transform: uppercase;">Select Bed / Stay *</label>
                        <select name="booking_id" id="booking_id" onchange="onBookingChange(this)" style="padding: 11px 14px; font-size: 0.95rem; border-radius: 12px; border: 1.5px solid #cbd5e1; width: 100%;">
                            <?php foreach ($approvedBookings as $ab): 
                                $mgrName = $ab['manager_name'] ?? 'PG Manager';
                                $mgrUpi = !empty($ab['manager_upi_id']) ? $ab['manager_upi_id'] : (!empty($ab['user_upi_id']) ? $ab['user_upi_id'] : 'rajesh.swastik@icici');
                                $mgrQr = !empty($ab['manager_qr_code']) ? $ab['manager_qr_code'] : (!empty($ab['user_qr_code']) ? $ab['user_qr_code'] : 'assets/images/qr_manager_rajesh.svg');
                                $isPending = ($ab['status'] === 'pending');
                            ?>
                                <option value="<?= (int)$ab['booking_id'] ?>" 
                                        data-rent="<?= (float)$ab['rent_amount'] ?>"
                                        data-pg="<?= e($ab['pg_name']) ?>"
                                        data-manager-name="<?= e($mgrName) ?>"
                                        data-manager-upi="<?= e($mgrUpi) ?>"
                                        data-manager-qr="<?= e($mgrQr) ?>"
                                        data-status="<?= e($ab['status']) ?>"
                                        <?= ($selectedBooking['booking_id'] === $ab['booking_id']) ? 'selected' : '' ?>>
                                    #<?= (int)$ab['booking_id'] ?> — <?= e($ab['pg_name']) ?> (Room <?= e($ab['room_number']) ?>, <?= e($ab['bed_number']) ?>) <?= $isPending ? '• [Pending Confirmation]' : '• [Active Stay]' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="displayMonth" style="font-size: 0.82rem; font-weight: 700; color: #334155; text-transform: uppercase;">Rent Month *</label>
                        <select id="displayMonth" onchange="onMonthChange(this.value)" style="padding: 11px 14px; font-size: 0.95rem; border-radius: 12px; border: 1.5px solid #cbd5e1; width: 100%;">
                            <?php
                            for ($i = -1; $i <= 3; $i++) {
                                $mTime = strtotime("$i month");
                                $mVal = date('F Y', $mTime);
                                $isCur = ($i === 0) ? 'selected' : '';
                                echo "<option value=\"$mVal\" $isCur>$mVal" . ($i === 0 ? ' (Current Month)' : '') . "</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="displayAmount" style="font-size: 0.82rem; font-weight: 700; color: #334155; text-transform: uppercase;">Amount to Pay (INR ₹) *</label>
                        <input type="number" step="0.01" id="displayAmount" value="<?= $defaultRent ?>" oninput="onAmountInput(this.value)" style="padding: 11px 14px; font-size: 1.05rem; font-weight: 800; border-radius: 12px; border: 1.5px solid #cbd5e1; width: 100%; color: #0f172a;">
                    </div>
                </div>

                <!-- Payment Method Selection Tabs -->
                <div style="background: #f8fafc; border-radius: 16px; border: 1px solid #e2e8f0; padding: 20px;">
                    <label style="font-size: 0.82rem; font-weight: 800; color: #334155; text-transform: uppercase; margin-bottom: 12px; display: block;">Select Payment Method</label>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 10px; margin-bottom: 24px;">
                        <button type="button" id="tabUpi" onclick="switchPayMethod('upi')" style="padding: 12px 14px; border-radius: 12px; border: 2px solid #2563eb; background: #eff6ff; color: #1e40af; font-weight: 800; font-size: 0.85rem; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px;">
                            📱 UPI QR Code
                        </button>
                        <button type="button" id="tabCard" onclick="switchPayMethod('card')" style="padding: 12px 14px; border-radius: 12px; border: 1.5px solid #cbd5e1; background: #ffffff; color: #475569; font-weight: 700; font-size: 0.85rem; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px;">
                            💳 Debit / Credit Card
                        </button>
                        <button type="button" id="tabNet" onclick="switchPayMethod('netbanking')" style="padding: 12px 14px; border-radius: 12px; border: 1.5px solid #cbd5e1; background: #ffffff; color: #475569; font-weight: 700; font-size: 0.85rem; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px;">
                            🏦 Net Banking
                        </button>
                        <button type="button" id="tabCash" onclick="switchPayMethod('cash')" style="padding: 12px 14px; border-radius: 12px; border: 1.5px solid #cbd5e1; background: #ffffff; color: #475569; font-weight: 700; font-size: 0.85rem; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px;">
                            💵 Cash at Property
                        </button>
                    </div>

                    <!-- Panel 1: UPI Panel -->
                    <div id="panelUpi" style="display: block;">
                        <form method="POST" action="payments.php">
                            <input type="hidden" name="action" value="make_payment">
                            <input type="hidden" name="payment_method" value="upi">
                            <input type="hidden" name="booking_id" class="targetBookingId" value="<?= (int)$selectedBooking['booking_id'] ?>">
                            <input type="hidden" name="rent_month" class="targetRentMonth" value="<?= date('F Y') ?>">
                            <input type="hidden" name="amount" class="targetAmount" value="<?= $defaultRent ?>">
                            <input type="hidden" name="notes" value="Paid via Living PG Manager UPI QR simulation">

                            <div style="display: flex; gap: 24px; align-items: center; flex-wrap: wrap; background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 22px;">
                                <!-- QR Display -->
                                <div style="text-align: center; border: 2px dashed #cbd5e1; padding: 14px; border-radius: 16px; background: #f8fafc;">
                                    <img id="upiQrImg" 
                                         src="../<?= e($defaultMgrQr) ?>" 
                                         alt="Manager QR Code" 
                                         style="width: 140px; height: 140px; object-fit: contain; display: block; margin: 0 auto 8px;"
                                         onerror="this.src='https://api.qrserver.com/v1/create-qr-code/?size=140x140&data=upi://pay?pa=<?= urlencode($defaultMgrUpi) ?>';">
                                    <span style="font-size: 0.72rem; font-weight: 800; color: #059669; background: #ecfdf5; padding: 2px 8px; border-radius: 6px;">Scan with Any App</span>
                                </div>

                                <div style="flex: 1; min-width: 240px;">
                                    <div style="font-size: 0.8rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Direct Remittance Beneficiary:</div>
                                    <div id="upiMgrName" style="font-size: 1.15rem; font-weight: 800; color: #0f172a; margin-top: 2px;"><?= e($defaultMgrName) ?></div>
                                    <div id="upiMgrPg" style="font-size: 0.82rem; color: #475569; margin-bottom: 8px;">Property: <?= e($selectedBooking['pg_name']) ?></div>
                                    
                                    <div style="background: #f1f5f9; padding: 8px 12px; border-radius: 8px; display: inline-block; font-family: monospace; font-size: 0.85rem; color: #1e40af; font-weight: 700; margin-bottom: 12px;">
                                        UPI ID: <span id="upiIdText"><?= e($defaultMgrUpi) ?></span>
                                    </div>

                                    <div style="display: flex; gap: 6px; margin-bottom: 14px;">
                                        <span style="font-size: 0.72rem; padding: 3px 8px; border-radius: 6px; background: #e2e8f0; font-weight: 700; color: #334155;">GPay</span>
                                        <span style="font-size: 0.72rem; padding: 3px 8px; border-radius: 6px; background: #e2e8f0; font-weight: 700; color: #334155;">PhonePe</span>
                                        <span style="font-size: 0.72rem; padding: 3px 8px; border-radius: 6px; background: #e2e8f0; font-weight: 700; color: #334155;">Paytm</span>
                                        <span style="font-size: 0.72rem; padding: 3px 8px; border-radius: 6px; background: #e2e8f0; font-weight: 700; color: #334155;">BHIM</span>
                                    </div>

                                    <button type="submit" class="btn btn-primary" style="padding: 12px 24px; font-weight: 800; font-size: 0.95rem; border-radius: 12px; background: #059669; border-color: #059669;">
                                        ✓ Verify &amp; Complete UPI Payment
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Panel 2: Card Panel -->
                    <div id="panelCard" style="display: none;">
                        <form method="POST" action="payments.php">
                            <input type="hidden" name="action" value="make_payment">
                            <input type="hidden" name="payment_method" value="card">
                            <input type="hidden" name="booking_id" class="targetBookingId" value="<?= (int)$selectedBooking['booking_id'] ?>">
                            <input type="hidden" name="rent_month" class="targetRentMonth" value="<?= date('F Y') ?>">
                            <input type="hidden" name="amount" class="targetAmount" value="<?= $defaultRent ?>">
                            <input type="hidden" name="notes" value="Paid via Visa/MasterCard Credit or Debit Card">

                            <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 22px; max-width: 500px;">
                                <div class="form-group" style="margin-bottom: 14px;">
                                    <label style="font-size: 0.78rem; font-weight: 700; color: #334155; text-transform: uppercase;">Card Number</label>
                                    <input type="text" value="4532 •••• •••• 8892" placeholder="Card Number" style="padding: 10px 14px; border-radius: 10px; border: 1.5px solid #cbd5e1; width: 100%;">
                                </div>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                                    <div class="form-group" style="margin-bottom: 0;">
                                        <label style="font-size: 0.78rem; font-weight: 700; color: #334155; text-transform: uppercase;">Expiry Date</label>
                                        <input type="text" value="08 / 28" placeholder="MM/YY" style="padding: 10px 14px; border-radius: 10px; border: 1.5px solid #cbd5e1; width: 100%;">
                                    </div>
                                    <div class="form-group" style="margin-bottom: 0;">
                                        <label style="font-size: 0.78rem; font-weight: 700; color: #334155; text-transform: uppercase;">CVV Code</label>
                                        <input type="password" value="892" maxlength="4" placeholder="CVV" style="padding: 10px 14px; border-radius: 10px; border: 1.5px solid #cbd5e1; width: 100%;">
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; font-weight: 800; font-size: 0.95rem; border-radius: 12px; background: #2563eb; border-color: #2563eb;">
                                    ✓ Pay via Card
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Panel 3: Net Banking Panel -->
                    <div id="panelNet" style="display: none;">
                        <form method="POST" action="payments.php">
                            <input type="hidden" name="action" value="make_payment">
                            <input type="hidden" name="payment_method" value="netbanking">
                            <input type="hidden" name="booking_id" class="targetBookingId" value="<?= (int)$selectedBooking['booking_id'] ?>">
                            <input type="hidden" name="rent_month" class="targetRentMonth" value="<?= date('F Y') ?>">
                            <input type="hidden" name="amount" class="targetAmount" value="<?= $defaultRent ?>">
                            <input type="hidden" name="notes" value="Paid via Indian Net Banking Portal">

                            <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 22px; max-width: 500px;">
                                <div class="form-group" style="margin-bottom: 16px;">
                                    <label style="font-size: 0.78rem; font-weight: 700; color: #334155; text-transform: uppercase;">Select Your Bank</label>
                                    <select style="padding: 10px 14px; border-radius: 10px; border: 1.5px solid #cbd5e1; width: 100%;">
                                        <option>State Bank of India (SBI)</option>
                                        <option>HDFC Bank</option>
                                        <option>ICICI Bank</option>
                                        <option>Axis Bank</option>
                                        <option>Bank of Baroda</option>
                                        <option>Kotak Mahindra Bank</option>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; font-weight: 800; font-size: 0.95rem; border-radius: 12px; background: #2563eb; border-color: #2563eb;">
                                    ✓ Authenticate with Net Banking
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Panel 4: Cash at Property -->
                    <div id="panelCash" style="display: none;">
                        <form method="POST" action="payments.php">
                            <input type="hidden" name="action" value="make_payment">
                            <input type="hidden" name="payment_method" value="cash">
                            <input type="hidden" name="booking_id" class="targetBookingId" value="<?= (int)$selectedBooking['booking_id'] ?>">
                            <input type="hidden" name="rent_month" class="targetRentMonth" value="<?= date('F Y') ?>">
                            <input type="hidden" name="amount" class="targetAmount" value="<?= $defaultRent ?>">
                            <input type="hidden" name="notes" value="Cash handed directly to PG Manager/Caretaker">

                            <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 22px; max-width: 500px;">
                                <p style="font-size: 0.85rem; color: #475569; margin-bottom: 16px; line-height: 1.6;">
                                    Handing physical cash to the PG Caretaker? Submitting this generates an official payment slip with voucher ID for manager verification.
                                </p>
                                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; font-weight: 800; font-size: 0.95rem; border-radius: 12px; background: #d97706; border-color: #d97706;">
                                    ✓ Generate Cash Handover Slip
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div style="background: #ffffff; padding: 40px; border-radius: 18px; border: 1px solid var(--slate-200); text-align: center; margin-bottom: 30px;">
                <div style="font-size: 2.5rem; margin-bottom: 12px;">🛏️</div>
                <h3 style="font-size: 1.25rem; font-weight: 800; color: #0f172a; margin-bottom: 6px;">No Active or Pending Bookings Requiring Payment</h3>
                <p style="color: #64748b; font-size: 0.9rem; max-width: 440px; margin: 0 auto 20px;">
                    You do not have any room reservations pending payment right now. Explore available rooms and book a verified stay in Ahmedabad.
                </p>
                <a href="../browse-pg.php" class="btn btn-primary" style="padding: 10px 22px; font-weight: 700; border-radius: 10px;">
                    Explore Ahmedabad PGs
                </a>
            </div>
        <?php endif; ?>

        <!-- Payment History Table -->
        <div style="background: var(--white); padding: 24px; border-radius: var(--radius-lg); border: 1px solid var(--slate-200); box-shadow: var(--shadow-sm);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 10px;">
                <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--dark); margin: 0;">Transaction History &amp; Receipts</h3>
                <span style="font-size: 0.85rem; color: var(--slate-500); font-weight: 600;">Official HRA Printable Tax Receipts</span>
            </div>

            <div class="table-responsive" style="margin-bottom: 0;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Receipt ID</th>
                            <th>Transaction Ref</th>
                            <th>PG Property</th>
                            <th>Room / Bed</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th style="text-align: right;">Official Receipt</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($payments)): ?>
                            <?php foreach ($payments as $p): ?>
                                <tr>
                                    <td>#<?= (int)$p['payment_id'] ?></td>
                                    <td><code><?= e($p['transaction_id'] ?? 'OFFLINE_REF') ?></code></td>
                                    <td><strong><?= e($p['pg_name']) ?></strong></td>
                                    <td>Room <?= e($p['room_number']) ?> (<?= e($p['bed_number']) ?>)</td>
                                    <td><strong><?= formatCurrency($p['amount']) ?></strong></td>
                                    <td><span style="text-transform: uppercase; font-weight: 700; color: #0284c7;"><?= str_replace('_', ' ', e($p['payment_method'])) ?></span></td>
                                    <td><?= formatDate($p['payment_date']) ?></td>
                                    <td><span class="badge badge-approved"><?= ucfirst(e($p['status'])) ?></span></td>
                                    <td style="text-align: right;">
                                        <a href="payment-receipt.php?payment_id=<?= (int)$p['payment_id'] ?>" 
                                           target="_blank" 
                                           class="btn btn-outline-sm" 
                                           style="display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; font-size: 0.75rem; font-weight: 700; border-radius: 6px; text-decoration: none; border: 1px solid #2563eb; color: #2563eb; background: #eff6ff;">
                                            📄 View Receipt ↗
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" style="text-align: center; padding: 40px; color: var(--slate-500);">
                                    No payment records found.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<script>
function onBookingChange(sel) {
    const opt = sel.options[sel.selectedIndex];
    const rent = opt.getAttribute('data-rent') || '8500';
    const mgrName = opt.getAttribute('data-manager-name') || 'PG Manager';
    const mgrUpi = opt.getAttribute('data-manager-upi') || 'rajesh.swastik@icici';
    const mgrQr = opt.getAttribute('data-manager-qr') || 'assets/images/qr_manager_rajesh.svg';
    const pgName = opt.getAttribute('data-pg') || 'Accommodation';
    const bookingId = sel.value;

    document.getElementById('displayAmount').value = rent;
    document.querySelectorAll('.targetBookingId').forEach(el => el.value = bookingId);
    document.querySelectorAll('.targetAmount').forEach(el => el.value = rent);

    const upiQrImg = document.getElementById('upiQrImg');
    const upiMgrName = document.getElementById('upiMgrName');
    const upiMgrPg = document.getElementById('upiMgrPg');
    const upiIdText = document.getElementById('upiIdText');

    if (upiQrImg) upiQrImg.src = '../' + mgrQr;
    if (upiMgrName) upiMgrName.textContent = mgrName;
    if (upiMgrPg) upiMgrPg.textContent = 'Property: ' + pgName;
    if (upiIdText) upiIdText.textContent = mgrUpi;
}

function onAmountInput(val) {
    document.querySelectorAll('.targetAmount').forEach(el => el.value = val);
}

function onMonthChange(val) {
    document.querySelectorAll('.targetRentMonth').forEach(el => el.value = val);
}

function switchPayMethod(method) {
    const tabs = {
        upi: document.getElementById('tabUpi'),
        card: document.getElementById('tabCard'),
        netbanking: document.getElementById('tabNet'),
        cash: document.getElementById('tabCash'),
    };
    const panels = {
        upi: document.getElementById('panelUpi'),
        card: document.getElementById('panelCard'),
        netbanking: document.getElementById('panelNet'),
        cash: document.getElementById('panelCash'),
    };

    for (let k in tabs) {
        if (!tabs[k] || !panels[k]) continue;
        if (k === method) {
            tabs[k].style.borderColor = '#2563eb';
            tabs[k].style.background = '#eff6ff';
            tabs[k].style.color = '#1e40af';
            panels[k].style.display = 'block';
        } else {
            tabs[k].style.borderColor = '#cbd5e1';
            tabs[k].style.background = '#ffffff';
            tabs[k].style.color = '#475569';
            panels[k].style.display = 'none';
        }
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
