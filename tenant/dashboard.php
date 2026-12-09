<?php
/**
 * Ahmedabad PG Manager — Tenant Dashboard
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('tenant', '../login.php');

$tenantId = (int)$_SESSION['user_id'];

// Fetch Tenant Summary
$stmt = $pdo->prepare("
    SELECT 
        (SELECT COUNT(*) FROM bookings WHERE tenant_id = ?) as total_bookings,
        (SELECT COUNT(*) FROM bookings WHERE tenant_id = ? AND status = 'approved') as active_stays,
        (SELECT COUNT(*) FROM complaints WHERE tenant_id = ? AND status != 'Resolved') as open_complaints,
        (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE tenant_id = ?) as total_paid
");
$stmt->execute([$tenantId, $tenantId, $tenantId, $tenantId]);
$stats = $stmt->fetch();

// Fetch Recent Verified Rent Payments for this Tenant
$payStmt = $pdo->prepare("
    SELECT pm.*, p.pg_name, r.room_number, b.bed_number
    FROM payments pm
    JOIN bookings bk ON pm.booking_id = bk.booking_id
    JOIN beds b ON bk.bed_id = b.bed_id
    JOIN rooms r ON b.room_id = r.room_id
    JOIN pg_properties p ON r.pg_id = p.pg_id
    WHERE pm.tenant_id = ?
    ORDER BY pm.payment_date DESC
    LIMIT 5
");
$payStmt->execute([$tenantId]);
$recentPayments = $payStmt->fetchAll();

// Fetch Recent Bookings with payment status
$bookStmt = $pdo->prepare("
    SELECT bk.*, p.pg_name, p.area, r.room_number, r.room_type, b.bed_number,
           (SELECT payment_id FROM payments WHERE booking_id = bk.booking_id AND status = 'paid' ORDER BY payment_id DESC LIMIT 1) as paid_payment_id
    FROM bookings bk
    JOIN beds b ON bk.bed_id = b.bed_id
    JOIN rooms r ON b.room_id = r.room_id
    JOIN pg_properties p ON r.pg_id = p.pg_id
    WHERE bk.tenant_id = ?
    ORDER BY bk.booking_date DESC
    LIMIT 5
");
$bookStmt->execute([$tenantId]);
$recentBookings = $bookStmt->fetchAll();

$pageTitle = "Tenant Dashboard";
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <?php $activeNav = 'dashboard'; require_once __DIR__ . '/../includes/sidebar-tenant.php'; ?>

    <!-- Main Content -->
    <main class="dashboard-main">
        <div class="dash-header">
            <div>
                <h1>Welcome, <?= e($_SESSION['user_name']) ?>!</h1>
                <p style="color: var(--slate-600); font-size: 0.95rem;">Manage your accommodation requests, rent records, and maintenance tickets.</p>
            </div>
            <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                <a href="profile.php" class="btn btn-outline-sm">👤 My Profile</a>
                <a href="download-stay-summary.php" target="_blank" class="btn btn-primary-sm" style="background: #059669; border-color: #059669;">
                    📄 Download PDF Stay Summary
                </a>
                <a href="../browse-pg.php" class="btn btn-outline-sm">Browse PGs</a>
            </div>
        </div>

        <!-- KPI Statistic Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Bookings</div>
                <div class="stat-value"><?= (int)$stats['total_bookings'] ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Active / Approved Stays</div>
                <div class="stat-value" style="color: #10b981;"><?= (int)$stats['active_stays'] ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Open Complaints</div>
                <div class="stat-value" style="color: #f59e0b;"><?= (int)$stats['open_complaints'] ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Total Rent Paid</div>
                <div class="stat-value" style="color: var(--primary);"><?= formatCurrency($stats['total_paid']) ?></div>
            </div>
        </div>

        <!-- Recent Verified Rent Payments & Receipts -->
        <div style="background: var(--white); padding: 24px; border-radius: var(--radius-lg); border: 1px solid var(--slate-200); box-shadow: var(--shadow-sm); margin-bottom: 30px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 8px;">
                <div>
                    <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--dark); margin: 0; display: flex; align-items: center; gap: 8px;">
                        <span>💳 Recent Rent Payments & Receipts</span>
                        <span style="font-size: 0.72rem; padding: 2px 8px; border-radius: 999px; background: #ecfdf5; color: #047857; font-weight: 700; border: 1px solid #a7f3d0;">Verified Records</span>
                    </h3>
                    <p style="font-size: 0.85rem; color: var(--slate-600); margin: 4px 0 0 0;">Synchronized database payments with official printable tax receipts.</p>
                </div>
                <a href="payments.php" class="btn btn-primary-sm" style="font-size: 0.8rem; background: #059669; border-color: #059669;">
                    + Pay Rent Online
                </a>
            </div>

            <?php if (!empty($recentPayments)): ?>
                <div class="table-responsive" style="margin-bottom: 0;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Receipt #</th>
                                <th>PG Property</th>
                                <th>Room & Bed</th>
                                <th>Rent Details / Notes</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentPayments as $pm): ?>
                                <tr>
                                    <td><strong>#<?= (int)$pm['payment_id'] ?></strong></td>
                                    <td><strong><?= e($pm['pg_name']) ?></strong></td>
                                    <td>Room <?= e($pm['room_number']) ?> (<?= e($pm['bed_number']) ?>)</td>
                                    <td><small style="color: var(--slate-600);"><?= e($pm['notes'] ?? 'Monthly rent settled') ?></small></td>
                                    <td><strong style="color: #059669;"><?= formatCurrency($pm['amount']) ?></strong></td>
                                    <td><span style="text-transform: uppercase; font-size: 0.75rem; font-weight: 700; background: #f1f5f9; padding: 2px 6px; border-radius: 4px;"><?= e($pm['payment_method']) ?></span></td>
                                    <td><?= formatDate($pm['payment_date']) ?></td>
                                    <td><span class="badge badge-approved"><?= ucfirst(e($pm['status'])) ?></span></td>
                                    <td style="text-align: right;">
                                        <a href="payment-receipt.php?payment_id=<?= (int)$pm['payment_id'] ?>" target="_blank" class="btn btn-outline-sm" style="font-size: 0.72rem; padding: 3px 8px; border-color: #2563eb; color: #2563eb;">
                                            📄 Receipt ↗
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="color: var(--slate-500); text-align: center; padding: 20px;">No payment records found yet. Once you make a rent payment, your verified receipts will appear here.</p>
            <?php endif; ?>
        </div>

        <!-- Recent Bookings Table -->
        <div style="background: var(--white); padding: 24px; border-radius: var(--radius-lg); border: 1px solid var(--slate-200); box-shadow: var(--shadow-sm); margin-bottom: 30px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--dark);">My Recent Bookings</h3>
                <a href="bookings.php" style="color: var(--primary); font-weight: 600; font-size: 0.85rem; text-decoration: none;">View All &rarr;</a>
            </div>

            <?php if (!empty($recentBookings)): ?>
                <div class="table-responsive" style="margin-bottom: 0;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Booking ID</th>
                                <th>PG Property</th>
                                <th>Area</th>
                                <th>Room & Bed</th>
                                <th>Rent / Mo</th>
                                <th>Check-in</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentBookings as $b): ?>
                                <tr>
                                    <td>#<?= (int)$b['booking_id'] ?></td>
                                    <td><strong><?= e($b['pg_name']) ?></strong></td>
                                    <td><?= e($b['area']) ?></td>
                                    <td>Room <?= e($b['room_number']) ?> (<?= e($b['bed_number']) ?>)</td>
                                    <td><?= formatCurrency($b['rent_amount']) ?></td>
                                    <td><?= formatDate($b['check_in_date']) ?></td>
                                    <td>
                                        <span class="badge badge-<?= e($b['status']) ?>">
                                            <?= ucfirst(e($b['status'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($b['paid_payment_id']): ?>
                                            <div style="display: flex; gap: 4px; align-items: center;">
                                                <span class="badge" style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-weight: 700; font-size: 0.72rem;">✓ Paid</span>
                                                <a href="payment-receipt.php?payment_id=<?= (int)$b['paid_payment_id'] ?>" target="_blank" class="btn btn-outline-sm" style="font-size: 0.72rem; padding: 2px 6px;">Receipt</a>
                                            </div>
                                        <?php elseif ($b['status'] === 'approved'): ?>
                                            <a href="payments.php?booking_id=<?= (int)$b['booking_id'] ?>" class="btn btn-primary-sm" style="font-size: 0.75rem;">Pay Online</a>
                                        <?php else: ?>
                                            <a href="bookings.php" class="btn btn-outline-sm" style="font-size: 0.75rem;">Details</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="color: var(--slate-600); text-align: center; padding: 24px;">You haven't requested any bed bookings yet.</p>
                <div style="text-align: center;">
                    <a href="../browse-pg.php" class="btn btn-primary">Find a PG Now</a>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
