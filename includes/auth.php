<?php
/**
 * Authentication and Session Helper for Ahmedabad PG Manager
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if a user is logged in
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get currently logged-in user
 */
function getLoggedInUser(): ?array {
    if (!isLoggedIn()) {
        return null;
    }
    return [
        'user_id' => $_SESSION['user_id'],
        'name'    => $_SESSION['user_name'] ?? 'User',
        'email'   => $_SESSION['user_email'] ?? '',
        'role'    => $_SESSION['user_role'] ?? '',
    ];
}

/**
 * Require user to be logged in, redirect if not
 */
function requireLogin(string $redirect = '../login.php') {
    if (!isLoggedIn()) {
        $_SESSION['flash_error'] = "Please log in to continue.";
        header("Location: " . $redirect);
        exit;
    }
}

/**
 * Require specific role (e.g. 'admin', 'manager', 'tenant')
 */
function requireRole(string $requiredRole, string $redirect = '../login.php') {
    requireLogin($redirect);
    if ($_SESSION['user_role'] !== $requiredRole) {
        $_SESSION['flash_error'] = "Access denied: Unauthorized role permission.";
        header("Location: " . $redirect);
        exit;
    }
}
