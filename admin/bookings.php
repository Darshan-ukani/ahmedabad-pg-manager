<?php
/**
 * Ahmedabad PG Manager — Admin All Bookings
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin', '../login.php');

$bookings = $pdo->query("
    SELECT bk.*, u.name as tenant_name, u.email as tenant_email, u.phone as tenant_phone,
           p.pg_name, p.area, mgr.name as manager_name,
           r.room_number, b.bed_number
    FROM bookings bk
    JOIN users u ON bk.tenant_id = u.user_id
    JOIN beds b ON bk.bed_id = b.bed_id
    JOIN rooms r ON b.room_id = r.room_id
    JOIN pg_properties p ON r.pg_id = p.pg_id
    JOIN users mgr ON p.manager_id = mgr.user_id
    ORDER BY bk.booking_date DESC
")->fetchAll();

$pageTitle = "System Bookings Audit";
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <?php $activeNav = 'bookings'; require_once __DIR__ . '/../includes/sidebar-admin.php'; ?>

    <!-- Main Content -->
    <main class="dashboard-main">
        <div class="dash-header">
            <div>
                <h1>All System Bookings & Allocations</h1>
                <p style="color: var(--slate-600); font-size: 0.95rem;">Cross-property audit of all bed reservations across Ahmedabad.</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Tenant</th>
                        <th>PG Establishment</th>
                        <th>Manager</th>
                        <th>Room & Bed</th>
                        <th>Monthly Rent</th>
                        <th>Check-in</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $b): ?>
                        <tr>
                            <td>#<?= (int)$b['booking_id'] ?></td>
                            <td>
                                <strong><?= e($b['tenant_name']) ?></strong><br>
                                <small style="color: var(--slate-500);"><?= e($b['tenant_phone']) ?></small>
                            </td>
                            <td><?= e($b['pg_name']) ?> (<?= e($b['area']) ?>)</td>
                            <td><?= e($b['manager_name']) ?></td>
                            <td>Room <?= e($b['room_number']) ?> - <?= e($b['bed_number']) ?></td>
                            <td><?= formatCurrency($b['rent_amount']) ?></td>
                            <td><?= formatDate($b['check_in_date']) ?></td>
                            <td>
                                <span class="badge badge-<?= e($b['status']) ?>">
                                    <?= ucfirst(e($b['status'])) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
