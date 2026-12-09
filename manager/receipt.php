<?php
/**
 * Ahmedabad PG Manager — Manager Receipt Viewer Proxy
 * Routes managers to the official payment receipt preview.
 */
$paymentId = (int)($_GET['payment_id'] ?? 0);
if ($paymentId > 0) {
    header("Location: ../tenant/payment-receipt.php?payment_id=" . $paymentId);
    exit;
} else {
    header("Location: payments.php");
    exit;
}
