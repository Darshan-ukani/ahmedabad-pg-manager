<?php
/**
 * Unified Manager Portal Sidebar
 * Guarantees identical order, SVGs, and layout across all manager console pages.
 */
if (!isset($activeNav)) {
    $activeNav = 'dashboard';
}

// Fetch pending booking requests count if not already available
if (!isset($pendingBookingsCount) && isset($pdo) && isset($_SESSION['user_id'])) {
    try {
        $bkStmt = $pdo->prepare("
            SELECT COUNT(*) FROM bookings b
            JOIN beds bd ON b.bed_id = bd.bed_id
            JOIN rooms r ON bd.room_id = r.room_id
            JOIN pg_properties p ON r.pg_id = p.pg_id
            WHERE p.manager_id = ? AND b.status = 'pending'
        ");
        $bkStmt->execute([$_SESSION['user_id']]);
        $pendingBookingsCount = (int)$bkStmt->fetchColumn();
    } catch (Exception $e) {
        $pendingBookingsCount = 0;
    }
}
$pendingBookingsCount = $pendingBookingsCount ?? 0;
?>
<aside class="dashboard-sidebar">
    <div class="sidebar-title">Manager Console</div>
    <ul class="sidebar-nav">
        <li>
            <a href="dashboard.php" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>">
                <?= get_app_icon('dashboard', 18) ?>
                <span>Overview</span>
            </a>
        </li>
        <li>
            <a href="my-pgs.php" class="<?= $activeNav === 'my-pgs' ? 'active' : '' ?>">
                <?= get_app_icon('properties', 18) ?>
                <span>My PG Properties</span>
            </a>
        </li>
        <li>
            <a href="rooms-beds.php" class="<?= $activeNav === 'rooms-beds' ? 'active' : '' ?>">
                <?= get_app_icon('kpi_beds', 18) ?>
                <span>Rooms &amp; Beds</span>
            </a>
        </li>
        <li>
            <a href="bookings.php" class="<?= $activeNav === 'bookings' ? 'active' : '' ?>">
                <?= get_app_icon('bookings', 18) ?>
                <span>Booking Requests</span>
                <?php if ($pendingBookingsCount > 0): ?>
                    <span class="nav-pill-badge"><?= $pendingBookingsCount ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li>
            <a href="tenants.php" class="<?= $activeNav === 'tenants' ? 'active' : '' ?>">
                <?= get_app_icon('users', 18) ?>
                <span>My Tenants</span>
            </a>
        </li>
        <li>
            <a href="payments.php" class="<?= $activeNav === 'payments' ? 'active' : '' ?>">
                <?= get_app_icon('finance', 18) ?>
                <span>Payments &amp; Cash</span>
            </a>
        </li>
        <li>
            <a href="complaints.php" class="<?= $activeNav === 'complaints' ? 'active' : '' ?>">
                <?= get_app_icon('complaints', 18) ?>
                <span>Grievance Desk</span>
            </a>
        </li>
        <li>
            <a href="reports.php" class="<?= $activeNav === 'reports' ? 'active' : '' ?>">
                <?= get_app_icon('reports', 18) ?>
                <span>Reports &amp; Analytics</span>
            </a>
        </li>
        <li>
            <a href="../logout.php">
                <?= get_app_icon('logout', 18) ?>
                <span>Logout</span>
            </a>
        </li>
    </ul>
</aside>
