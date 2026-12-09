<?php
/**
 * Ahmedabad PG Manager — Manager Stay Summary Viewer Proxy
 * Routes managers to the official tenant stay summary preview.
 */
$tenantId = (int)($_GET['tenant_id'] ?? 0);
if ($tenantId > 0) {
    header("Location: ../tenant/download-stay-summary.php?tenant_id=" . $tenantId);
    exit;
} else {
    header("Location: tenants.php");
    exit;
}
