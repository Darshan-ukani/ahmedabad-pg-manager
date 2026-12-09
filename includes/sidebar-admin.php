<?php
/**
 * Unified Admin Portal Sidebar
 * Guarantees identical order, SVGs, and layout across all administrative pages.
 */
if (!isset($activeNav)) {
    $activeNav = 'dashboard';
}

// Fetch pending flags count if not already available
if (!isset($pendingFlagsCount) && isset($pdo)) {
    try {
        $flagStmt = $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'pending_review'");
        $pendingFlagsCount = (int)$flagStmt->fetchColumn();
    } catch (Exception $e) {
        $pendingFlagsCount = 0;
    }
}
$pendingFlagsCount = $pendingFlagsCount ?? 0;
?>
<aside class="dashboard-sidebar">
    <div class="sidebar-title">Admin Master Portal</div>
    <ul class="sidebar-nav">
        <li>
            <a href="dashboard.php" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>">
                <?= get_app_icon('dashboard', 18) ?>
                <span>Executive Overview</span>
            </a>
        </li>
        <li>
            <a href="users.php" class="<?= $activeNav === 'users' ? 'active' : '' ?>">
                <?= get_app_icon('users', 18) ?>
                <span>User Management</span>
            </a>
        </li>
        <li>
            <a href="pgs.php" class="<?= $activeNav === 'pgs' ? 'active' : '' ?>">
                <?= get_app_icon('properties', 18) ?>
                <span>All Ahmedabad PGs</span>
            </a>
        </li>
        <li>
            <a href="bookings.php" class="<?= $activeNav === 'bookings' ? 'active' : '' ?>">
                <?= get_app_icon('bookings', 18) ?>
                <span>All Bookings</span>
            </a>
        </li>
        <li>
            <a href="payments.php" class="<?= $activeNav === 'payments' ? 'active' : '' ?>">
                <?= get_app_icon('finance', 18) ?>
                <span>Financial Audit</span>
            </a>
        </li>
        <li>
            <a href="complaints.php" class="<?= $activeNav === 'complaints' ? 'active' : '' ?>">
                <?= get_app_icon('complaints', 18) ?>
                <span>Grievance Escalations</span>
            </a>
        </li>
        <li>
            <a href="flags.php" class="<?= $activeNav === 'flags' ? 'active' : '' ?>">
                <?= get_app_icon('flag', 18) ?>
                <span>Flags &amp; Reports</span>
                <?php if ($pendingFlagsCount > 0): ?>
                    <span class="nav-pill-badge"><?= $pendingFlagsCount ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li>
            <a href="facilities.php" class="<?= $activeNav === 'facilities' ? 'active' : '' ?>">
                <?= get_app_icon('facilities', 18) ?>
                <span>Facilities Catalog</span>
            </a>
        </li>
        <li>
            <a href="reports.php" class="<?= $activeNav === 'reports' ? 'active' : '' ?>">
                <?= get_app_icon('reports', 18) ?>
                <span>Master Reports</span>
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
