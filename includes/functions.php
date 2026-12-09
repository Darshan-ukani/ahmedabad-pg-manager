<?php
/**
 * Common Helper Functions for Ahmedabad PG Manager
 */

/**
 * Sanitize and escape string for HTML output
 */
function e(?string $string): string {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Format Indian Rupee currency (INR)
 */
function formatCurrency($amount): string {
    return '₹' . number_format((float)$amount, 2);
}

/**
 * Format Date to readable Indian standard format (d M Y)
 */
function formatDate(?string $date): string {
    if (!$date) return '—';
    return date('d M Y', strtotime($date));
}

/**
 * Generate CSRF token
 */
function getCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF token
 */
function validateCsrfToken(?string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token ?? '');
}

/**
 * Get guaranteed reliable avatar URL with dynamic SVG fallback
 */
function getUserAvatarUrl(?string $photo, string $name = 'User', string $role = 'tenant', string $basePath = ''): string {
    $photo = trim($photo ?? '');
    
    // 1. External HTTPS URL
    if (str_starts_with($photo, 'http://') || str_starts_with($photo, 'https://')) {
        return $photo;
    }
    
    // 2. Relative file on disk
    if (!empty($photo)) {
        $cleanPath = ltrim($photo, '/');
        // Check relative to current directory or document root
        if (file_exists(__DIR__ . '/../' . $cleanPath)) {
            return $basePath . $cleanPath;
        }
    }
    
    // 3. Fallback to dynamic inline SVG data URI with user initials & role gradient
    return getInitialsAvatarDataUri($name, $role);
}

/**
 * Generate a standalone crisp SVG Data URI avatar with user initials
 */
function getInitialsAvatarDataUri(string $name, string $role = 'tenant'): string {
    $words = preg_split('/\s+/', trim($name));
    $initials = '';
    if (!empty($words[0])) {
        $initials .= mb_strtoupper(mb_substr($words[0], 0, 1));
    }
    if (count($words) > 1 && !empty($words[count($words) - 1])) {
        $initials .= mb_strtoupper(mb_substr($words[count($words) - 1], 0, 1));
    }
    if (empty($initials)) {
        $initials = 'PG';
    }

    // Role-specific gradient colors
    $roleColors = [
        'admin'   => ['#6366f1', '#4338ca'],
        'manager' => ['#2563eb', '#1d4ed8'],
        'tenant'  => ['#059669', '#047857']
    ];
    $c = $roleColors[strtolower($role)] ?? ['#475569', '#1e293b'];

    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" width="100" height="100">'
         . '<defs>'
         . '<linearGradient id="g" x1="0%" y1="0%" x2="100%" y2="100%">'
         . '<stop offset="0%" stop-color="' . $c[0] . '"/>'
         . '<stop offset="100%" stop-color="' . $c[1] . '"/>'
         . '</linearGradient>'
         . '</defs>'
         . '<circle cx="50" cy="50" r="48" fill="url(#g)" stroke="#ffffff" stroke-width="3"/>'
         . '<circle cx="50" cy="50" r="46" fill="none" stroke="rgba(255,255,255,0.3)" stroke-width="1"/>'
         . '<text x="50" y="58" font-family="-apple-system, BlinkMacSystemFont, sans-serif" font-size="34" font-weight="800" fill="#ffffff" text-anchor="middle" letter-spacing="-1">'
         . htmlspecialchars($initials)
         . '</text>'
         . '</svg>';

    return 'data:image/svg+xml;utf8,' . rawurlencode($svg);
}

/**
 * Check if bed is available without conflicts
 */
function isBedAvailable(PDO $pdo, int $bedId): bool {
    $stmt = $pdo->prepare("SELECT status FROM beds WHERE bed_id = ?");
    $stmt->execute([$bedId]);
    $bed = $stmt->fetch();
    if (!$bed || $bed['status'] !== 'available') {
        return false;
    }

    $chk = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE bed_id = ? AND status IN ('pending', 'approved')");
    $chk->execute([$bedId]);
    return $chk->fetchColumn() == 0;
}
