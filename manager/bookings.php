<?php
/**
 * Ahmedabad PG Manager — Booking Management for PG Managers
 * Approves, rejects, and tracks tenant reservations with strict ownership verification
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('manager', '../login.php');

$managerId = (int)$_SESSION['user_id'];
$action = $_GET['action'] ?? '';
$bookingId = (int)($_GET['id'] ?? 0);

// Handle Workflow Actions (Approve / Reject / Check-out)
if ($bookingId > 0 && in_array($action, ['approve', 'reject', 'complete'])) {
    // Strict ownership verification: booking belongs to manager's PG
    $stmt = $pdo->prepare("
        SELECT bk.*, b.bed_id 
        FROM bookings bk
        JOIN beds b ON bk.bed_id = b.bed_id
        JOIN rooms r ON b.room_id = r.room_id
        JOIN pg_properties p ON r.pg_id = p.pg_id
        WHERE bk.booking_id = ? AND p.manager_id = ?
    ");
    $stmt->execute([$bookingId, $managerId]);
    $booking = $stmt->fetch();

    if (!$booking) {
        $_SESSION['flash_error'] = "Unauthorized: You do not manage the PG associated with this booking.";
    } else {
        try {
            $pdo->beginTransaction();

            if ($action === 'approve') {
                // Ensure bed is not currently occupied by another active booking
                $chk = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE bed_id = ? AND status = 'approved' AND booking_id != ?");
                $chk->execute([$booking['bed_id'], $bookingId]);
                if ($chk->fetchColumn() > 0) {
                    throw new Exception("Conflict detected: This bed already has an approved tenant allocation.");
                }

                $updBk = $pdo->prepare("UPDATE bookings SET status = 'approved' WHERE booking_id = ?");
                $updBk->execute([$bookingId]);

                $updBed = $pdo->prepare("UPDATE beds SET status = 'reserved' WHERE bed_id = ?");
                $updBed->execute([$booking['bed_id']]);

                $_SESSION['flash_success'] = "Booking #$bookingId approved! Bed marked as reserved for tenant.";
            } elseif ($action === 'reject') {
                $updBk = $pdo->prepare("UPDATE bookings SET status = 'rejected' WHERE booking_id = ?");
                $updBk->execute([$bookingId]);

                // Check if any other approved booking exists on this bed; if none, release bed
                $chkAppr = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE bed_id = ? AND status = 'approved'");
                $chkAppr->execute([$booking['bed_id']]);
                if ($chkAppr->fetchColumn() == 0) {
                    $updBed = $pdo->prepare("UPDATE beds SET status = 'available' WHERE bed_id = ?");
                    $updBed->execute([$booking['bed_id']]);
                }

                $_SESSION['flash_success'] = "Booking #$bookingId rejected. Bed released back to inventory.";
            } elseif ($action === 'complete') {
                $updBk = $pdo->prepare("UPDATE bookings SET status = 'completed' WHERE booking_id = ?");
                $updBk->execute([$bookingId]);

                // Release bed to available
                $updBed = $pdo->prepare("UPDATE beds SET status = 'available' WHERE bed_id = ?");
                $updBed->execute([$booking['bed_id']]);

                $_SESSION['flash_success'] = "Stay completed / checked-out for Booking #$bookingId. Bed is now available.";
            }

            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['flash_error'] = "Action failed: " . $e->getMessage();
        }
    }
    header("Location: bookings.php");
    exit;
}

// Fetch all bookings for this manager's PGs
$stmt = $pdo->prepare("
    SELECT bk.*, u.name as tenant_name, u.email as tenant_email, u.phone as tenant_phone,
           p.pg_name, r.room_number, b.bed_number, b.status as bed_status,
           (SELECT payment_id FROM payments WHERE booking_id = bk.booking_id AND status = 'paid' ORDER BY payment_id DESC LIMIT 1) as paid_payment_id
    FROM bookings bk
    JOIN users u ON bk.tenant_id = u.user_id
    JOIN beds b ON bk.bed_id = b.bed_id
    JOIN rooms r ON b.room_id = r.room_id
    JOIN pg_properties p ON r.pg_id = p.pg_id
    WHERE p.manager_id = ?
    ORDER BY bk.booking_date DESC
");
$stmt->execute([$managerId]);
$bookings = $stmt->fetchAll();

$pageTitle = "Booking Requests";
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <?php $activeNav = 'bookings'; require_once __DIR__ . '/../includes/sidebar-manager.php'; ?>

    <!-- Main Content -->
    <main class="dashboard-main">
        <div class="dash-header">
            <div>
                <h1>Booking Requests & Approvals</h1>
                <p style="color: var(--slate-600); font-size: 0.95rem;">Review tenant requests, approve allocations, or complete check-outs.</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Tenant</th>
                        <th>Contact</th>
                        <th>PG Property</th>
                        <th>Room & Bed</th>
                        <th>Check-in</th>
                        <th>Rent / Mo</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($bookings)): ?>
                        <?php foreach ($bookings as $b): ?>
                            <tr>
                                <td>#<?= (int)$b['booking_id'] ?></td>
                                <td>
                                    <a href="../profile.php?id=<?= (int)$b['tenant_id'] ?>" style="color: var(--primary); text-decoration: none;" title="View Verified Booker Profile">
                                        <strong><?= e($b['tenant_name']) ?> ↗</strong>
                                    </a>
                                </td>
                                <td>
                                    <?= e($b['tenant_phone']) ?><br>
                                    <small style="color: var(--slate-500);"><?= e($b['tenant_email']) ?></small>
                                </td>
                                <td><?= e($b['pg_name']) ?></td>
                                <td>Room <?= e($b['room_number']) ?> - <?= e($b['bed_number']) ?></td>
                                <td><?= formatDate($b['check_in_date']) ?></td>
                                <td><strong><?= formatCurrency($b['rent_amount']) ?></strong></td>
                                <td>
                                    <span class="badge badge-<?= e($b['status']) ?>">
                                        <?= ucfirst(e($b['status'])) ?>
                                    </span>
                                    <?php if ($b['paid_payment_id']): ?>
                                        <div style="margin-top: 4px;">
                                            <span class="badge" style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-size: 0.7rem; font-weight: 700;">✓ Rent Paid</span>
                                        </div>
                                    <?php elseif ($b['status'] === 'approved'): ?>
                                        <div style="margin-top: 4px;">
                                            <span class="badge" style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a; font-size: 0.7rem;">Rent Due</span>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                        <?php if ($b['paid_payment_id']): ?>
                                            <a href="receipt.php?payment_id=<?= (int)$b['paid_payment_id'] ?>" class="btn btn-outline-sm" style="font-size: 0.75rem; color: #0284c7; border-color: #bae6fd;">Receipt</a>
                                        <?php endif; ?>
                                        <?php if ($b['status'] === 'pending'): ?>
                                            <a href="bookings.php?action=approve&id=<?= (int)$b['booking_id'] ?>" class="btn btn-primary-sm" style="font-size: 0.75rem; background: #10b981;">Approve</a>
                                            <a href="bookings.php?action=reject&id=<?= (int)$b['booking_id'] ?>" class="btn btn-outline-sm" style="font-size: 0.75rem; color: #ef4444; border-color: #fca5a5;" onclick="return confirm('Reject this booking request?');">Reject</a>
                                        <?php elseif ($b['status'] === 'approved'): ?>
                                            <a href="bookings.php?action=complete&id=<?= (int)$b['booking_id'] ?>" class="btn btn-outline-sm" style="font-size: 0.75rem;" onclick="return confirm('Mark as completed / check-out? Bed will be released.');">Check-Out</a>
                                        <?php else: ?>
                                            <span style="font-size: 0.8rem; color: var(--slate-400);">No action</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 40px; color: var(--slate-500);">
                                No booking requests recorded for your PG properties.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
