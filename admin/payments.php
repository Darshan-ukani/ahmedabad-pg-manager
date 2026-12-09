<?php
/**
 * Ahmedabad PG Manager — Admin Financial Audit
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin', '../login.php');

$payments = $pdo->query("
    SELECT pm.*, u.name as tenant_name, p.pg_name, p.area, mgr.name as manager_name,
           r.room_number, b.bed_number
    FROM payments pm
    JOIN bookings bk ON pm.booking_id = bk.booking_id
    JOIN users u ON pm.tenant_id = u.user_id
    JOIN beds b ON bk.bed_id = b.bed_id
    JOIN rooms r ON b.room_id = r.room_id
    JOIN pg_properties p ON r.pg_id = p.pg_id
    JOIN users mgr ON p.manager_id = mgr.user_id
    ORDER BY pm.payment_date DESC
")->fetchAll();

$totalCollections = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments")->fetchColumn();

$pageTitle = "Financial Audit & Payments";
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <?php $activeNav = 'payments'; require_once __DIR__ . '/../includes/sidebar-admin.php'; ?>

    <!-- Main Content -->
    <main class="dashboard-main">
        <div class="dash-header">
            <div>
                <h1>Global Rent Financial Audit</h1>
                <p style="color: var(--slate-600); font-size: 0.95rem;">All digital gateway transactions and manual manager cash records.</p>
            </div>
            <div style="font-size: 1.3rem; font-weight: 800; color: var(--primary);">
                Total: <?= formatCurrency($totalCollections) ?>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Receipt ID</th>
                        <th>Tenant</th>
                        <th>PG Property</th>
                        <th>Manager</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Transaction ID</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $p): ?>
                        <tr>
                            <td>#<?= (int)$p['payment_id'] ?></td>
                            <td><strong><?= e($p['tenant_name']) ?></strong></td>
                            <td><?= e($p['pg_name']) ?></td>
                            <td><?= e($p['manager_name']) ?></td>
                            <td><strong><?= formatCurrency($p['amount']) ?></strong></td>
                            <td><span style="text-transform: capitalize;"><?= str_replace('_', ' ', e($p['payment_method'])) ?></span></td>
                            <td><code><?= e($p['transaction_id'] ?? 'OFFLINE') ?></code></td>
                            <td><?= formatDate($p['payment_date']) ?></td>
                            <td><span class="badge badge-approved"><?= ucfirst(e($p['status'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
