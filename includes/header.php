<?php
/**
 * Ahmedabad PG Manager — Header Layout Template
 * High-Performance, Accessible Modern Navigation with Role Awareness
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$isUserLoggedIn = isset($_SESSION['user_id']);
$userRole = $_SESSION['user_role'] ?? '';
$userName = $_SESSION['user_name'] ?? '';
$basePath = $basePath ?? '';

require_once __DIR__ . '/icons.php';

// Pending flag count for admin badge
$pendingFlagsCount = 0;
if ($isUserLoggedIn && $userRole === 'admin' && isset($pdo)) {
    try {
        $flagStmt = $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'pending_review'");
        $pendingFlagsCount = (int)$flagStmt->fetchColumn();
    } catch (Exception $e) {
        $pendingFlagsCount = 0;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | Ahmedabad PG Manager' : 'Ahmedabad PG Manager | Student & Coliving Stays' ?></title>
    <link rel="stylesheet" href="<?= $basePath ?>assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
</head>
<body>

<header class="site-header">
    <div class="nav-container">
        <!-- Prominent Brand Logo with User Provided Heritage Logo -->
        <a href="<?= $basePath ?>index.php" class="brand-logo" title="Ahmedabad PG Manager">
            <img src="<?= $basePath ?>assets/images/ahmedabad_pg_logo.png" alt="Ahmedabad PG Manager Logo" class="brand-logo-img" onerror="this.onerror=null; this.src='<?= $basePath ?>assets/images/ahmedabad_pg_logo.svg';">
            <div class="brand-text-block">
                <span class="brand-title">Ahmedabad <strong>PG Manager</strong></span>
                <span class="brand-subtitle">Verified Student &amp; Coliving Stays</span>
            </div>
        </a>

        <!-- Mobile Navigation Toggle -->
        <button class="mobile-toggle" id="mobileToggle" aria-label="Toggle navigation">
            <span></span><span></span><span></span>
        </button>

        <!-- Main Navigation Links -->
        <nav class="main-nav" id="mainNav">
            <ul class="nav-links">
                <li><a href="<?= $basePath ?>index.php">Home</a></li>
                <li><a href="<?= $basePath ?>browse-pg.php">Browse PGs</a></li>
                <li><a href="<?= $basePath ?>index.php#about">Localities</a></li>

                <?php if ($isUserLoggedIn): ?>
                    <?php if ($userRole === 'admin'): ?>
                        <li><a href="<?= $basePath ?>admin/dashboard.php" class="nav-highlight">Executive Analytics</a></li>
                        <li><a href="<?= $basePath ?>admin/users.php">Users &amp; Profiles</a></li>
                        <li>
                            <a href="<?= $basePath ?>admin/flags.php" class="nav-flag-link">
                                <span>Flags</span>
                                <?php if ($pendingFlagsCount > 0): ?>
                                    <span class="nav-pill-badge"><?= $pendingFlagsCount ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php elseif ($userRole === 'manager'): ?>
                        <li><a href="<?= $basePath ?>manager/dashboard.php" class="nav-highlight">Manager Portal</a></li>
                        <li><a href="<?= $basePath ?>manager/tenants.php">My Tenants</a></li>
                    <?php elseif ($userRole === 'tenant'): ?>
                        <li><a href="<?= $basePath ?>tenant/dashboard.php" class="nav-highlight">Resident Portal</a></li>
                        <li><a href="<?= $basePath ?>profile.php">My Profile</a></li>
                    <?php endif; ?>

                    <li class="user-chip">
                        <a href="<?= $basePath ?>profile.php" class="user-chip-name" style="text-decoration: none; color: inherit;" title="Role-Based Profile">
                            <?= htmlspecialchars($userName) ?> (<?= htmlspecialchars($userRole) ?>)
                        </a>
                        <a href="<?= $basePath ?>logout.php" class="btn btn-outline-sm">Logout</a>
                    </li>
                <?php else: ?>
                    <li><a href="<?= $basePath ?>login.php" class="nav-login">Sign In</a></li>
                    <li><a href="<?= $basePath ?>register.php" class="btn btn-primary-sm">Register</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>

<?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="flash-alert flash-success">
        <div class="container"><?= htmlspecialchars($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?></div>
    </div>
<?php endif; ?>

<?php if (!empty($_SESSION['flash_error'])): ?>
    <div class="flash-alert flash-error">
        <div class="container"><?= htmlspecialchars($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?></div>
    </div>
<?php endif; ?>

<main class="page-body">
