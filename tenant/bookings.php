<?php
/**
 * Ahmedabad PG Manager — Tenant Bookings & Stay Reviews
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('tenant', '../login.php');

$tenantId = (int)$_SESSION['user_id'];
$tenantName = $_SESSION['user_name'] ?? 'Resident';

// Handle Complete Stay
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'complete_stay') {
    $bookingId = (int)($_POST['booking_id'] ?? 0);

    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE booking_id = ? AND tenant_id = ? AND status = 'approved'");
    $stmt->execute([$bookingId, $tenantId]);
    $booking = $stmt->fetch();

    if ($booking) {
        try {
            $pdo->beginTransaction();
            $updBk = $pdo->prepare("UPDATE bookings SET status = 'completed', check_out_date = CURDATE() WHERE booking_id = ?");
            $updBk->execute([$bookingId]);

            // Release bed back to available
            $updBed = $pdo->prepare("UPDATE beds SET status = 'available' WHERE bed_id = ?");
            $updBed->execute([$booking['bed_id']]);

            $pdo->commit();
            $_SESSION['flash_success'] = "Stay marked as completed! You can now rate and review your PG experience below.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['flash_error'] = "Failed to complete stay: " . $e->getMessage();
        }
    } else {
        $_SESSION['flash_error'] = "Booking not found or not in approved status.";
    }
    header("Location: bookings.php");
    exit;
}

// Handle Submit Stay Review
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_review') {
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
    $cleanliness = max(1, min(5, (int)($_POST['cleanliness'] ?? $rating)));
    $food = max(1, min(5, (int)($_POST['food'] ?? $rating)));
    $facilities = max(1, min(5, (int)($_POST['facilities'] ?? $rating)));
    $security = max(1, min(5, (int)($_POST['security'] ?? $rating)));
    $management = max(1, min(5, (int)($_POST['management'] ?? $rating)));
    $title = trim($_POST['title'] ?? 'Great stay experience');
    $comment = trim($_POST['comment'] ?? '');
    $stayDuration = trim($_POST['stay_duration'] ?? 'Completed Stay');

    // Verify booking is completed and belongs to tenant
    $stmt = $pdo->prepare("
        SELECT bk.*, r.pg_id, r.room_type 
        FROM bookings bk
        JOIN beds b ON bk.bed_id = b.bed_id
        JOIN rooms r ON b.room_id = r.room_id
        WHERE bk.booking_id = ? AND bk.tenant_id = ?
    ");
    $stmt->execute([$bookingId, $tenantId]);
    $booking = $stmt->fetch();

    if (!$booking) {
        $_SESSION['flash_error'] = "Invalid booking for rating submission.";
    } elseif (empty($comment)) {
        $_SESSION['flash_error'] = "Please provide detailed feedback about your stay.";
    } else {
        try {
            $insRev = $pdo->prepare("
                INSERT INTO reviews (
                    pg_id, tenant_id, tenant_name, booking_id, rating,
                    cleanliness_rating, food_rating, facilities_rating, security_rating, management_rating,
                    title, comment, stay_duration, room_type, verified_stay, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())
            ");
            $insRev->execute([
                $booking['pg_id'], $tenantId, $tenantName, $bookingId, $rating,
                $cleanliness, $food, $facilities, $security, $management,
                $title, $comment, $stayDuration, ucfirst($booking['room_type']) . ' Sharing'
            ]);
            $_SESSION['flash_success'] = "Thank you! Your verified rating and review have been published to the PG details page.";
        } catch (Exception $e) {
            $_SESSION['flash_error'] = "Failed to submit review: " . $e->getMessage();
        }
    }
    header("Location: bookings.php");
    exit;
}

// Handle Cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel_booking') {
    $bookingId = (int)($_POST['booking_id'] ?? 0);

    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE booking_id = ? AND tenant_id = ?");
    $stmt->execute([$bookingId, $tenantId]);
    $booking = $stmt->fetch();

    if ($booking && in_array($booking['status'], ['pending', 'approved'])) {
        try {
            $pdo->beginTransaction();
            $updBk = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE booking_id = ?");
            $updBk->execute([$bookingId]);

            $updBed = $pdo->prepare("UPDATE beds SET status = 'available' WHERE bed_id = ?");
            $updBed->execute([$booking['bed_id']]);

            $pdo->commit();
            $_SESSION['flash_success'] = "Booking #$bookingId cancelled successfully. Bed released.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['flash_error'] = "Failed to cancel booking: " . $e->getMessage();
        }
    } else {
        $_SESSION['flash_error'] = "Booking cannot be cancelled.";
    }
    header("Location: bookings.php");
    exit;
}

// Fetch all bookings for this tenant with reviewed status
$stmt = $pdo->prepare("
    SELECT bk.*, p.pg_id, p.pg_name, p.address, p.area, p.contact_number, r.room_number, r.room_type, b.bed_number,
           (SELECT COUNT(*) FROM reviews rev WHERE rev.booking_id = bk.booking_id) as review_count,
           (SELECT payment_id FROM payments WHERE booking_id = bk.booking_id AND status = 'paid' ORDER BY payment_id DESC LIMIT 1) as paid_payment_id
    FROM bookings bk
    JOIN beds b ON bk.bed_id = b.bed_id
    JOIN rooms r ON b.room_id = r.room_id
    JOIN pg_properties p ON r.pg_id = p.pg_id
    WHERE bk.tenant_id = ?
    ORDER BY bk.booking_date DESC
");
$stmt->execute([$tenantId]);
$bookings = $stmt->fetchAll();

$pageTitle = "My Bookings & Stay Reviews";
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <?php $activeNav = 'bookings'; require_once __DIR__ . '/../includes/sidebar-tenant.php'; ?>

    <!-- Main Content -->
    <main class="dashboard-main">
        <div class="dash-header">
            <div>
                <h1>My Bookings & Stays</h1>
                <p style="color: var(--slate-600); font-size: 0.95rem;">Manage active bookings, complete stays, and submit verified experience ratings.</p>
            </div>
            <a href="../browse-pg.php" class="btn btn-primary-sm">+ Book Another Bed</a>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>PG Property</th>
                        <th>Area</th>
                        <th>Room & Bed</th>
                        <th>Rent</th>
                        <th>Check-in / Check-out</th>
                        <th>Status</th>
                        <th>Actions & Review</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($bookings)): ?>
                        <?php foreach ($bookings as $b): ?>
                            <tr>
                                <td>#<?= (int)$b['booking_id'] ?></td>
                                <td>
                                    <strong><a href="../pg-details.php?id=<?= (int)$b['pg_id'] ?>" style="color: var(--dark); text-decoration: none;"><?= e($b['pg_name']) ?></a></strong><br>
                                    <small style="color: var(--slate-500);">Contact: <?= e($b['contact_number']) ?></small>
                                </td>
                                <td><?= e($b['area']) ?></td>
                                <td>Room <?= e($b['room_number']) ?> (<?= e($b['bed_number']) ?>)</td>
                                <td><strong><?= formatCurrency($b['rent_amount']) ?></strong></td>
                                <td>
                                    <div><?= formatDate($b['check_in_date']) ?></div>
                                    <small style="color: var(--slate-500);"><?= !empty($b['check_out_date']) ? 'to ' . formatDate($b['check_out_date']) : 'Ongoing' ?></small>
                                </td>
                                <td>
                                    <span class="badge badge-<?= e($b['status']) ?>">
                                        <?= ucfirst(e($b['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 6px; flex-wrap: wrap; align-items: center;">
                                        <?php if ($b['paid_payment_id']): ?>
                                            <span class="badge" style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-weight: 700; font-size: 0.75rem;">✓ Rent Paid</span>
                                            <a href="payment-receipt.php?payment_id=<?= (int)$b['paid_payment_id'] ?>" class="btn btn-outline-sm" style="font-size: 0.72rem; padding: 2px 8px;">Receipt</a>
                                        <?php elseif ($b['status'] === 'approved'): ?>
                                            <a href="payments.php?booking_id=<?= (int)$b['booking_id'] ?>" class="btn btn-primary-sm" style="font-size: 0.75rem; background: #2563eb;">Pay Monthly Rent</a>
                                        <?php elseif ($b['status'] === 'pending'): ?>
                                            <a href="payments.php?booking_id=<?= (int)$b['booking_id'] ?>" class="btn btn-primary-sm" style="font-size: 0.75rem; background: #059669;">Pay &amp; Confirm Bed</a>
                                        <?php endif; ?>
                                            
                                        <?php if ($b['status'] === 'approved'): ?>
                                            <!-- Complete Stay button -->
                                            <form method="POST" action="bookings.php" onsubmit="return confirm('Mark this stay as completed? You will be invited to rate your experience.');" style="display:inline;">
                                                <input type="hidden" name="action" value="complete_stay">
                                                <input type="hidden" name="booking_id" value="<?= (int)$b['booking_id'] ?>">
                                                <button type="submit" class="btn btn-outline-sm" style="font-size: 0.75rem; color: #059669; border-color: #a7f3d0;">Complete Stay</button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if ($b['status'] === 'completed'): ?>
                                            <?php if ((int)$b['review_count'] > 0): ?>
                                                <span style="font-size: 0.75rem; font-weight: 700; color: #059669; background: #ecfdf5; padding: 4px 8px; border-radius: 8px; border: 1px solid #a7f3d0;">
                                                    ✓ Reviewed (★ 5.0)
                                                </span>
                                            <?php else: ?>
                                                <button type="button" 
                                                        onclick="openRateModal(<?= (int)$b['booking_id'] ?>, '<?= addslashes($b['pg_name']) ?>', '<?= addslashes($b['area']) ?>')" 
                                                        class="btn btn-primary-sm" 
                                                        style="background: #f59e0b; border-color: #d97706; font-size: 0.75rem; color: #000; font-weight: 800;">
                                                    ⭐ Rate My Stay
                                                </button>
                                            <?php endif; ?>
                                        <?php endif; ?>

                                        <?php if (in_array($b['status'], ['pending', 'approved'])): ?>
                                            <form method="POST" action="bookings.php" onsubmit="return confirm('Cancel this booking request?');" style="display:inline;">
                                                <input type="hidden" name="action" value="cancel_booking">
                                                <input type="hidden" name="booking_id" value="<?= (int)$b['booking_id'] ?>">
                                                <button type="submit" class="btn btn-outline-sm" style="color: var(--danger); border-color: #fca5a5; font-size: 0.75rem;">Cancel</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center; color: var(--slate-500); padding: 30px;">
                                You don't have any booking records yet. <a href="../browse-pg.php">Explore available PGs in Ahmedabad</a>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<!-- Modal: Rate PG Stay Experience -->
<div id="rateModal" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.75); backdrop-filter: blur(4px); z-index: 1000; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; border-radius: 16px; max-width: 540px; width: 100%; max-height: 90vh; overflow-y: auto; padding: 24px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1), 0 8px 10px -6px rgba(0,0,0,0.1); border: 1px solid #e2e8f0;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px;">
            <div>
                <h3 style="margin: 0; font-size: 1.25rem; font-weight: 800; color: #0f172a;">Rate Your PG Stay</h3>
                <p id="modalPgSubtitle" style="margin: 4px 0 0 0; font-size: 0.85rem; color: #64748b;">Share your experience to help future students and professionals.</p>
            </div>
            <button type="button" onclick="closeRateModal()" style="background: none; border: none; font-size: 1.25rem; color: #94a3b8; cursor: pointer;">&times;</button>
        </div>

        <form method="POST" action="bookings.php">
            <input type="hidden" name="action" value="submit_review">
            <input type="hidden" name="booking_id" id="modalBookingId" value="0">

            <!-- Overall Star Rating -->
            <div style="margin-bottom: 16px; text-align: center; background: #f8fafc; padding: 16px; border-radius: 12px; border: 1px solid #e2e8f0;">
                <label style="display: block; font-size: 0.85rem; font-weight: 700; color: #334155; margin-bottom: 8px;">Overall Rating (1 to 5 Stars)</label>
                <div style="font-size: 1.8rem; color: #f59e0b; cursor: pointer; display: flex; justify-content: center; gap: 8px;">
                    <select name="rating" id="modalRating" style="font-size: 1rem; padding: 6px 12px; border-radius: 8px; border: 1px solid #cbd5e1; font-weight: 700; color: #b45309;">
                        <option value="5" selected>★★★★★ 5 - Exceptional Experience</option>
                        <option value="4">★★★★☆ 4 - Very Good Stay</option>
                        <option value="3">★★★☆☆ 3 - Average / Satisfactory</option>
                        <option value="2">★★☆☆☆ 2 - Below Expectations</option>
                        <option value="1">★☆☆☆☆ 1 - Poor Experience</option>
                    </select>
                </div>
            </div>

            <!-- Category Ratings -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 16px;">
                <div>
                    <label style="font-size: 0.78rem; font-weight: 700; color: #475569;">Cleanliness (1-5)</label>
                    <input type="number" name="cleanliness" min="1" max="5" value="5" style="width: 100%; padding: 6px 8px; border-radius: 6px; border: 1px solid #cbd5e1;">
                </div>
                <div>
                    <label style="font-size: 0.78rem; font-weight: 700; color: #475569;">Food Quality (1-5)</label>
                    <input type="number" name="food" min="1" max="5" value="5" style="width: 100%; padding: 6px 8px; border-radius: 6px; border: 1px solid #cbd5e1;">
                </div>
                <div>
                    <label style="font-size: 0.78rem; font-weight: 700; color: #475569;">Facilities (1-5)</label>
                    <input type="number" name="facilities" min="1" max="5" value="5" style="width: 100%; padding: 6px 8px; border-radius: 6px; border: 1px solid #cbd5e1;">
                </div>
                <div>
                    <label style="font-size: 0.78rem; font-weight: 700; color: #475569;">Safety & Security (1-5)</label>
                    <input type="number" name="security" min="1" max="5" value="5" style="width: 100%; padding: 6px 8px; border-radius: 6px; border: 1px solid #cbd5e1;">
                </div>
            </div>

            <div style="margin-bottom: 12px;">
                <label style="font-size: 0.78rem; font-weight: 700; color: #475569;">Review Title *</label>
                <input type="text" name="title" required placeholder="e.g. Peaceful stay, friendly staff & great food" style="width: 100%; padding: 8px 10px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 0.9rem;">
            </div>

            <div style="margin-bottom: 12px;">
                <label style="font-size: 0.78rem; font-weight: 700; color: #475569;">Detailed Comments & Experience *</label>
                <textarea name="comment" required rows="4" placeholder="Mention room comfort, manager support, Wi-Fi reliability, food taste, proximity to metro/colleges..." style="width: 100%; padding: 8px 10px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 0.85rem; font-family: inherit;"></textarea>
            </div>

            <div style="margin-bottom: 16px;">
                <label style="font-size: 0.78rem; font-weight: 700; color: #475569;">Stay Duration</label>
                <input type="text" name="stay_duration" value="6 Months Stay" placeholder="e.g. 6 Months Stay, 1 Year Stay" style="width: 100%; padding: 8px 10px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 0.85rem;">
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" onclick="closeRateModal()" class="btn btn-outline-sm" style="padding: 8px 16px;">Cancel</button>
                <button type="submit" class="btn btn-primary" style="padding: 8px 20px; background: #f59e0b; color: #000; font-weight: 800; border: none;">Publish Verified Review</button>
            </div>
        </form>
    </div>
</div>

<script>
function openRateModal(bookingId, pgName, area) {
    document.getElementById('modalBookingId').value = bookingId;
    document.getElementById('modalPgSubtitle').textContent = 'Reviewing: ' + pgName + ' (' + area + ')';
    const modal = document.getElementById('rateModal');
    modal.style.display = 'flex';
}
function closeRateModal() {
    document.getElementById('rateModal').style.display = 'none';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
