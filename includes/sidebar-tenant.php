<?php
/**
 * Unified Tenant/Resident Portal Sidebar
 * Guarantees identical order, SVGs, and layout across all tenant pages.
 */
if (!isset($activeNav)) {
    $activeNav = 'dashboard';
}
?>
<aside class="dashboard-sidebar">
    <div class="sidebar-title">Resident Portal</div>
    <ul class="sidebar-nav">
        <li>
            <a href="dashboard.php" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>">
                <?= get_app_icon('dashboard', 18) ?>
                <span>Overview &amp; Stay</span>
            </a>
        </li>
        <li>
            <a href="profile.php" class="<?= $activeNav === 'profile' ? 'active' : '' ?>">
                <?= get_app_icon('users', 18) ?>
                <span>My Profile</span>
            </a>
        </li>
        <li>
            <a href="bookings.php" class="<?= $activeNav === 'bookings' ? 'active' : '' ?>">
                <?= get_app_icon('bookings', 18) ?>
                <span>My Bookings &amp; Reviews</span>
            </a>
        </li>
        <li>
            <a href="payments.php" class="<?= $activeNav === 'payments' ? 'active' : '' ?>">
                <?= get_app_icon('finance', 18) ?>
                <span>Payments &amp; Invoices</span>
            </a>
        </li>
        <li>
            <a href="complaints.php" class="<?= $activeNav === 'complaints' ? 'active' : '' ?>">
                <?= get_app_icon('complaints', 18) ?>
                <span>Grievances &amp; Helpdesk</span>
            </a>
        </li>
        <li>
            <a href="../browse-pg.php">
                <?= get_app_icon('search', 18) ?>
                <span>Browse PGs</span>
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
