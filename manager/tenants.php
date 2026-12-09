<?php
/**
 * Ahmedabad PG Manager — Manager Tenants Directory
 * Shows tenants actively staying in manager's PG properties
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('manager', '../login.php');

$managerId = (int)$_SESSION['user_id'];

// Fetch tenants in this manager's PGs with current month payment telemetry
$stmt = $pdo->prepare("
    SELECT DISTINCT u.user_id, u.name, u.email, u.phone, u.profile_photo,
           p.pg_name, r.room_number, r.room_type, b.bed_number,
           bk.check_in_date, bk.rent_amount, bk.booking_id,
           (
               SELECT p2.payment_id 
               FROM payments p2 
               WHERE p2.booking_id = bk.booking_id 
                 AND p2.status = 'paid'
                 AND (
                     (YEAR(p2.payment_date) = YEAR(CURRENT_DATE) AND MONTH(p2.payment_date) = MONTH(CURRENT_DATE))
                     OR DATEDIFF(CURRENT_DATE, p2.payment_date) <= 35
                 )
               ORDER BY p2.payment_date DESC 
               LIMIT 1
           ) AS recent_payment_id,
           (
               SELECT p2.transaction_id 
               FROM payments p2 
               WHERE p2.booking_id = bk.booking_id 
                 AND p2.status = 'paid'
                 AND (
                     (YEAR(p2.payment_date) = YEAR(CURRENT_DATE) AND MONTH(p2.payment_date) = MONTH(CURRENT_DATE))
                     OR DATEDIFF(CURRENT_DATE, p2.payment_date) <= 35
                 )
               ORDER BY p2.payment_date DESC 
               LIMIT 1
           ) AS recent_transaction_id,
           (
               SELECT p2.payment_method 
               FROM payments p2 
               WHERE p2.booking_id = bk.booking_id 
                 AND p2.status = 'paid'
                 AND (
                     (YEAR(p2.payment_date) = YEAR(CURRENT_DATE) AND MONTH(p2.payment_date) = MONTH(CURRENT_DATE))
                     OR DATEDIFF(CURRENT_DATE, p2.payment_date) <= 35
                 )
               ORDER BY p2.payment_date DESC 
               LIMIT 1
           ) AS recent_payment_method
    FROM bookings bk
    JOIN users u ON bk.tenant_id = u.user_id
    JOIN beds b ON bk.bed_id = b.bed_id
    JOIN rooms r ON b.room_id = r.room_id
    JOIN pg_properties p ON r.pg_id = p.pg_id
    WHERE p.manager_id = ? AND bk.status = 'approved'
    ORDER BY p.pg_name, r.room_number
");
$stmt->execute([$managerId]);
$tenants = $stmt->fetchAll();

$pageTitle = "My Tenants";
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <?php $activeNav = 'tenants'; require_once __DIR__ . '/../includes/sidebar-manager.php'; ?>

    <!-- Main Content -->
    <main class="dashboard-main">
        <div class="dash-header">
            <div>
                <h1>Current PG Tenants</h1>
                <p style="color: var(--slate-600); font-size: 0.95rem;">Directory of students and professionals currently residing in your properties.</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tenant Name</th>
                        <th>Contact Phone</th>
                        <th>Email</th>
                        <th>PG Property</th>
                        <th>Room & Bed</th>
                        <th>Check-in Date</th>
                        <th>Monthly Rent</th>
                        <th>Rent Payment Status</th>
                        <th>Quick Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($tenants)): ?>
                        <?php foreach ($tenants as $t): ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <img src="<?= e(getUserAvatarUrl($t['profile_photo'] ?? '', $t['name'], 'tenant', '../')) ?>" 
                                             alt="<?= e($t['name']) ?>" 
                                             onerror="this.onerror=null; this.src='<?= e(getInitialsAvatarDataUri($t['name'], 'tenant')) ?>';"
                                             style="width: 36px; height: 36px; border-radius: 50%; object-fit: cover; border: 1.5px solid var(--primary);">
                                        <div>
                                            <strong><?= e($t['name']) ?></strong>
                                            <div style="font-size: 0.72rem; color: #059669; font-weight: 600;">✓ Verified Booker</div>
                                        </div>
                                    </div>
                                </td>
                                <td><?= e($t['phone'] ?? '—') ?></td>
                                <td><?= e($t['email']) ?></td>
                                <td><?= e($t['pg_name']) ?></td>
                                <td>Room <?= e($t['room_number']) ?> (<?= e($t['bed_number']) ?>)</td>
                                <td><?= formatDate($t['check_in_date']) ?></td>
                                <td><strong><?= formatCurrency($t['rent_amount']) ?></strong></td>
                                <td>
                                    <?php if (!empty($t['recent_payment_id'])): ?>
                                        <div style="display: flex; flex-direction: column; gap: 2px;">
                                            <span class="badge badge-success" style="font-size: 0.72rem; display: inline-flex; align-items: center; gap: 4px; width: fit-content;">
                                                ✓ Rent Paid
                                            </span>
                                            <span style="font-size: 0.68rem; color: var(--slate-500); font-family: monospace;">
                                                <?= e(strtoupper($t['recent_payment_method'] ?? 'UPI')) ?> • <?= e(substr($t['recent_transaction_id'] ?? '', 0, 10)) ?>...
                                            </span>
                                            <a href="../tenant/payment-receipt.php?payment_id=<?= (int)$t['recent_payment_id'] ?>" target="_blank" style="font-size: 0.68rem; color: #b45309; font-weight: 700; text-decoration: underline;">
                                                📄 View Receipt
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <div style="display: flex; flex-direction: column; gap: 2px;">
                                            <span class="badge badge-warning" style="font-size: 0.72rem; width: fit-content; background: #fef3c7; color: #92400e; border: 1px solid #fde68a;">
                                                ⚠️ Rent Due
                                            </span>
                                            <span style="font-size: 0.68rem; color: #b45309;">
                                                Current month pending
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 6px; align-items: center;">
                                        <a href="../tenant/download-stay-summary.php?tenant_id=<?= (int)$t['user_id'] ?>" target="_blank" class="btn btn-outline-sm" style="font-size: 0.72rem; padding: 4px 8px;" title="Preview Tenant Stay Summary">📋 Stay</a>
                                        <a href="../profile.php?id=<?= (int)$t['user_id'] ?>" class="btn btn-outline-sm" style="font-size: 0.72rem; padding: 4px 8px;" title="View Tenant Profile">👤 Profile</a>
                                        <a href="payments.php?booking_id=<?= (int)$t['booking_id'] ?>" class="btn btn-primary-sm" style="font-size: 0.72rem; padding: 4px 8px;">+ Cash/UPI</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 40px; color: var(--slate-500);">
                                No approved tenants staying in your PGs at the moment.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
