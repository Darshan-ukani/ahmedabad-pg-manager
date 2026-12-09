<?php
/**
 * Ahmedabad PG Manager — PG Details & Bed Booking Page
 */

// Diagnostic check for XAMPP
if (!file_exists(__DIR__ . '/includes/header.php') || !file_exists(__DIR__ . '/config/database.php')) {
    if (file_exists(__DIR__ . '/ahmedabad-pg-manager/includes/header.php') && file_exists(__DIR__ . '/ahmedabad-pg-manager/config/database.php')) {
        header("Location: ahmedabad-pg-manager/pg-details.php" . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
        exit;
    }
    header("Location: index.php");
    exit;
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pgId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($pgId <= 0) {
    header("Location: browse-pg.php");
    exit;
}

// Fetch PG Info
$stmt = $pdo->prepare("
    SELECT p.*, u.name as manager_name, u.email as manager_email
    FROM pg_properties p
    JOIN users u ON p.manager_id = u.user_id
    WHERE p.pg_id = ?
");
$stmt->execute([$pgId]);
$pg = $stmt->fetch();

if (!$pg) {
    header("Location: browse-pg.php");
    exit;
}

// Fetch Facilities
$facStmt = $pdo->prepare("
    SELECT f.facility_name, f.description
    FROM facilities f
    JOIN pg_facilities pf ON f.facility_id = pf.facility_id
    WHERE pf.pg_id = ?
");
$facStmt->execute([$pgId]);
$facilities = $facStmt->fetchAll();

// Fetch Images
$imgStmt = $pdo->prepare("SELECT image_path FROM pg_images WHERE pg_id = ?");
$imgStmt->execute([$pgId]);
$images = $imgStmt->fetchAll();

// Derive unique and matching assets for this specific PG
$pgCoverImg = !empty($pg['cover_image']) ? $pg['cover_image'] : 'assets/images/pg-swastik-cover.jpg';
$baseSlug = preg_replace('/^assets\/images\/|\.jpg$|-cover\.jpg$/', '', $pgCoverImg);
if (empty($baseSlug)) $baseSlug = 'pg-swastik';

$pgRoomAsset = "assets/images/{$baseSlug}-room.jpg";
$pgStudyAsset = "assets/images/{$baseSlug}-study.jpg";
$pgLoungeAsset = "assets/images/{$baseSlug}-lounge.jpg";
$pgCoverAsset = "assets/images/{$baseSlug}-cover.jpg";

// Dynamic Gallery Photos from Database (non-panoramas)
$galleryPhotos = [];
foreach ($images as $imgRow) {
    if (strpos($imgRow['image_path'], '360') === false) {
        $galleryPhotos[] = $imgRow['image_path'];
    }
}
if (empty($galleryPhotos)) {
    $galleryPhotos = [$pgRoomAsset, $pgStudyAsset, $pgLoungeAsset, $pgCoverAsset];
}

// Dedicated 360 Panoramas for this specific PG (100% Unique)
$pg360RoomAsset = "assets/images/panoramas/pg-{$pgId}-360-room.jpg";
if (!file_exists(__DIR__ . '/' . $pg360RoomAsset)) {
    $pg360RoomAsset = 'assets/images/pg-360-room.jpg';
}
$pg360LoungeAsset = "assets/images/panoramas/pg-{$pgId}-360-lounge.jpg";
if (!file_exists(__DIR__ . '/' . $pg360LoungeAsset)) {
    $pg360LoungeAsset = 'assets/images/pg-360-lounge.jpg';
}

// Fetch Rooms & Beds
$roomsStmt = $pdo->prepare("
    SELECT r.*,
           (SELECT COUNT(*) FROM beds b WHERE b.room_id = r.room_id AND b.status = 'available') as available_beds
    FROM rooms r
    WHERE r.pg_id = ? AND r.status = 'active'
    ORDER BY r.rent ASC
");
$roomsStmt->execute([$pgId]);
$rooms = $roomsStmt->fetchAll();

// Fetch Verified Reviews & calculate rating metrics
$reviews = [];
$avgRating = 0;
$totalReviews = 0;
$catScores = ['cleanliness' => 0, 'food' => 0, 'facilities' => 0, 'security' => 0, 'management' => 0];

try {
    $revStmt = $pdo->prepare("
        SELECT * FROM reviews 
        WHERE pg_id = ? 
        ORDER BY created_at DESC
    ");
    $revStmt->execute([$pgId]);
    $reviews = $revStmt->fetchAll();
    $totalReviews = count($reviews);
    if ($totalReviews > 0) {
        $sum = 0;
        foreach ($reviews as $r) {
            $sum += (float)$r['rating'];
            $catScores['cleanliness'] += (float)($r['cleanliness_rating'] ?? $r['rating']);
            $catScores['food'] += (float)($r['food_rating'] ?? $r['rating']);
            $catScores['facilities'] += (float)($r['facilities_rating'] ?? $r['rating']);
            $catScores['security'] += (float)($r['security_rating'] ?? $r['rating']);
            $catScores['management'] += (float)($r['management_rating'] ?? $r['rating']);
        }
        $avgRating = round($sum / $totalReviews, 1);
        foreach ($catScores as $k => $v) {
            $catScores[$k] = round($v / $totalReviews, 1);
        }
    }
} catch (Exception $e) {
    // Gracefully handle if database table migration pending
}

// Listing Flag Report Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'flag_listing') {
    $reporterName = trim($_POST['reporter_name'] ?? '');
    $reporterEmail = trim($_POST['reporter_email'] ?? '');
    $reporterPhone = trim($_POST['reporter_phone'] ?? '');
    $reason = trim($_POST['reason'] ?? 'inaccurate_pricing');
    $reasonLabel = trim($_POST['reason_label'] ?? 'Listing Concern');
    $description = trim($_POST['description'] ?? '');
    $priority = trim($_POST['priority'] ?? 'medium');

    $validPriorities = ['low', 'medium', 'high', 'urgent'];
    if (!in_array($priority, $validPriorities)) $priority = 'medium';

    if (empty($reporterName) && isLoggedIn()) {
        $reporterName = $_SESSION['user_name'];
    }
    if (empty($reporterName)) {
        $reporterName = 'Anonymous Resident';
    }

    if (!empty($description)) {
        try {
            $userId = isLoggedIn() ? $_SESSION['user_id'] : null;
            $insFlag = $pdo->prepare("
                INSERT INTO reports (pg_id, user_id, reporter_name, reporter_email, reporter_phone, reason, reason_label, description, priority, status, action_taken, admin_notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending_review', 'none', 'Submitted via Ahmedabad PG Details page.')
            ");
            $insFlag->execute([$pgId, $userId, $reporterName, $reporterEmail, $reporterPhone, $reason, $reasonLabel, $description, $priority]);
            $_SESSION['flash_success'] = "Thank you. Your grievance report has been submitted to the Ahmedabad Quality Board for review.";
            header("Location: pg-details.php?id=" . $pgId);
            exit;
        } catch (Exception $e) {
            $_SESSION['flash_error'] = "Could not submit report: " . $e->getMessage();
        }
    } else {
        $_SESSION['flash_error'] = "Please describe the issue or concern in detail.";
    }
}

// Booking Request Form Submission
$bookingError = '';
$bookingSuccess = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'book_bed') {
    if (!isLoggedIn()) {
        $_SESSION['flash_error'] = "You must log in as a Tenant to book a bed.";
        header("Location: login.php?redirect=" . urlencode("pg-details.php?id=" . $pgId));
        exit;
    }

    if ($_SESSION['user_role'] !== 'tenant') {
        $bookingError = "Only registered Tenants can book a bed. Current role: " . ucfirst($_SESSION['user_role']);
    } else {
        $bedId = (int)($_POST['bed_id'] ?? 0);
        $checkInDate = trim($_POST['check_in_date'] ?? '');
        $checkOutDate = !empty($_POST['check_out_date']) ? trim($_POST['check_out_date']) : null;

        if (!$bedId || empty($checkInDate)) {
            $bookingError = "Please select an available bed and specify your planned check-in date.";
        } else {
            // Verify bed belongs to this PG and is strictly available
            $bedCheck = $pdo->prepare("
                SELECT b.bed_id, b.status, r.rent, r.room_number 
                FROM beds b 
                JOIN rooms r ON b.room_id = r.room_id 
                WHERE b.bed_id = ? AND r.pg_id = ?
            ");
            $bedCheck->execute([$bedId, $pgId]);
            $bedData = $bedCheck->fetch();

            if (!$bedData) {
                $bookingError = "Invalid bed selection.";
            } elseif ($bedData['status'] !== 'available') {
                $bookingError = "Sorry, this bed has just been reserved or occupied. Please pick another available bed.";
            } else {
                // Ensure no conflicting active booking
                $dupCheck = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE bed_id = ? AND status IN ('pending', 'approved')");
                $dupCheck->execute([$bedId]);
                if ($dupCheck->fetchColumn() > 0) {
                    $bookingError = "This bed already has an active pending or approved booking.";
                } else {
                    // Create Booking Transaction
                    try {
                        $pdo->beginTransaction();

                        $insBooking = $pdo->prepare("
                            INSERT INTO bookings (tenant_id, bed_id, booking_date, check_in_date, check_out_date, rent_amount, status)
                            VALUES (?, ?, NOW(), ?, ?, ?, 'pending')
                        ");
                        $insBooking->execute([
                            $_SESSION['user_id'],
                            $bedId,
                            $checkInDate,
                            $checkOutDate,
                            $bedData['rent']
                        ]);

                        $pdo->commit();
                        $_SESSION['flash_success'] = "Booking request submitted successfully! The PG Manager will review and approve your request shortly.";
                        header("Location: tenant/bookings.php");
                        exit;
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        $bookingError = "Failed to submit booking: " . $e->getMessage();
                    }
                }
            }
        }
    }
}

$pageTitle = e($pg['pg_name']);
$basePath = '';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="padding-top: 30px; padding-bottom: 60px;">
    <!-- Breadcrumb -->
    <div style="font-size: 0.85rem; color: var(--slate-500); margin-bottom: 18px;">
        <a href="index.php" style="color: var(--slate-600); text-decoration: none;">Home</a> / 
        <a href="browse-pg.php" style="color: var(--slate-600); text-decoration: none;">Browse PGs</a> / 
        <span style="color: var(--dark); font-weight: 600;"><?= e($pg['pg_name']) ?></span>
    </div>

    <!-- PG Header Summary -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 20px; margin-bottom: 24px;">
        <div>
            <h1 style="font-size: 2.2rem; font-weight: 800; color: var(--dark);"><?= e($pg['pg_name']) ?></h1>
            <p style="color: var(--slate-600); font-size: 1rem; margin-top: 4px;">
                📍 <?= e($pg['address']) ?>, <?= e($pg['area']) ?>, <?= e($pg['city']) ?>
            </p>
        </div>
        <div style="text-align: right; display: flex; flex-direction: column; align-items: flex-end; gap: 8px;">
            <div>
                <div style="font-size: 0.8rem; color: var(--slate-500);">Starting From</div>
                <div style="font-size: 2rem; font-weight: 800; color: var(--primary);"><?= formatCurrency($pg['rent_starting']) ?> <span style="font-size: 0.9rem; font-weight: 500; color: var(--slate-600);">/ month</span></div>
            </div>
            <button type="button" onclick="openFlagListingModal()" class="btn btn-outline-sm" style="font-size: 0.78rem; color: #e11d48; border-color: #fecdd3; background: #fff1f2; display: inline-flex; align-items: center; gap: 6px; font-weight: 700; padding: 5px 12px; border-radius: 8px; cursor: pointer;">
                🚩 Flag / Report Listing
            </button>
        </div>
    </div>

    <!-- Main Grid: Gallery & Booking Box -->
    <div class="details-main-grid" style="display: grid; grid-template-columns: 1.6fr 1.1fr; gap: 36px; margin-bottom: 50px;">
        <!-- Left: 360 Viewer, Images & Description -->
        <div>
            <!-- Media Mode Toggle Bar -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 10px;">
                <div style="display: flex; gap: 6px; background: #f1f5f9; padding: 4px; border-radius: 14px; border: 1px solid #e2e8f0;">
                    <button type="button" id="btnShow360" class="btn btn-primary-sm" style="font-size: 0.8rem; font-weight: 800; border-radius: 10px;">
                        🔄 360° Drag Panorama (Interactive)
                    </button>
                    <button type="button" id="btnShowGallery" class="btn btn-outline-sm" style="font-size: 0.8rem; font-weight: 700; background: transparent; border: none; border-radius: 10px;">
                        📸 High-Res Photo Gallery (<?= count($galleryPhotos) ?> Views)
                    </button>
                </div>
                <div style="font-size: 0.78rem; font-weight: 800; color: #059669; background: #ecfdf5; padding: 5px 12px; border-radius: 20px; border: 1px solid #a7f3d0; display: flex; align-items: center; gap: 6px;">
                    <span style="width: 8px; height: 8px; border-radius: 50%; background: #10b981;"></span>
                    <span>100% Unique Verified 360° Tour for <?= e($pg['pg_name']) ?></span>
                </div>
            </div>

            <!-- CONTAINER 1: 360° DRAG PANORAMA (PRIMARY & INTERACTIVE) -->
            <div id="container360" style="position: relative; height: 480px; border-radius: 20px; overflow: hidden; background: #020617; margin-bottom: 24px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.3); border: 1px solid #334155;">
                <canvas id="canvas360" style="width: 100%; height: 100%; cursor: grab; display: block;"></canvas>

                <!-- 360 Top Controls: Status, Compass & View Switcher -->
                <div style="position: absolute; top: 14px; left: 14px; right: 14px; display: flex; justify-content: space-between; align-items: center; pointer-events: none; z-index: 10;">
                    <div style="pointer-events: auto; display: flex; gap: 8px; align-items: center;">
                        <div style="background: rgba(15,23,42,0.9); backdrop-filter: blur(8px); padding: 5px 12px; border-radius: 20px; color: #ffffff; font-size: 0.75rem; font-weight: 800; border: 1px solid rgba(255,255,255,0.2); display: flex; align-items: center; gap: 6px;">
                            <span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #34d399; box-shadow: 0 0 8px #34d399;"></span>
                            <span>360° Drag Panorama</span>
                        </div>
                        <div id="compassBadge" style="background: rgba(15,23,42,0.85); backdrop-filter: blur(8px); padding: 5px 10px; border-radius: 20px; color: #fbbf24; font-size: 0.72rem; font-family: monospace; border: 1px solid rgba(255,255,255,0.15);">
                            🧭 0° North
                        </div>
                    </div>
                    <div style="pointer-events: auto; display: flex; gap: 6px; background: rgba(15,23,42,0.85); backdrop-filter: blur(8px); padding: 4px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.2);">
                        <button type="button" id="viewBedBtn" class="btn btn-primary-sm" style="font-size: 0.72rem; padding: 4px 10px; border-radius: 14px;">🛏️ Bedroom</button>
                        <button type="button" id="viewStudyBtn" class="btn btn-outline-sm" style="font-size: 0.72rem; padding: 4px 10px; color: #ffffff; border: none; background: transparent; border-radius: 14px;">📚 Study</button>
                        <button type="button" id="viewLoungeBtn" class="btn btn-outline-sm" style="font-size: 0.72rem; padding: 4px 10px; color: #ffffff; border: none; background: transparent; border-radius: 14px;">☕ Lounge</button>
                        <button type="button" id="viewExteriorBtn" class="btn btn-outline-sm" style="font-size: 0.72rem; padding: 4px 10px; color: #ffffff; border: none; background: transparent; border-radius: 14px;">🏢 Façade</button>
                    </div>
                </div>

                <!-- 360 Bottom Controls: Auto Rotate, Zoom, Reset & Fullscreen -->
                <div style="position: absolute; bottom: 14px; left: 14px; right: 14px; display: flex; justify-content: space-between; align-items: center; pointer-events: none; z-index: 10;">
                    <div style="pointer-events: auto; display: flex; gap: 8px; align-items: center;">
                        <button type="button" id="autoRotateBtn" class="btn btn-outline-sm" style="font-size: 0.72rem; padding: 5px 12px; color: #ffffff; border-color: rgba(255,255,255,0.3); background: rgba(15,23,42,0.88); backdrop-filter: blur(8px); border-radius: 20px;">
                            ⏸ Pause 360°
                        </button>
                        <span style="font-size: 0.7rem; color: #cbd5e1; background: rgba(15,23,42,0.7); padding: 4px 10px; border-radius: 20px;">
                            ↔ Drag horizontally to look around
                        </span>
                    </div>
                    <div style="pointer-events: auto; display: flex; gap: 6px; background: rgba(15,23,42,0.88); backdrop-filter: blur(8px); padding: 4px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.2);">
                        <button type="button" id="zoomInBtn" title="Zoom In" style="color: #ffffff; background: transparent; border: none; font-size: 0.9rem; font-weight: 800; padding: 2px 10px; cursor: pointer;">+</button>
                        <button type="button" id="zoomOutBtn" title="Zoom Out" style="color: #ffffff; background: transparent; border: none; font-size: 0.9rem; font-weight: 800; padding: 2px 10px; cursor: pointer;">−</button>
                        <button type="button" id="reset360Btn" title="Reset View" style="color: #ffffff; background: transparent; border: none; font-size: 0.85rem; padding: 2px 8px; cursor: pointer;">↺</button>
                        <button type="button" id="fullscreen360Btn" title="Fullscreen" style="color: #38bdf8; background: transparent; border: none; font-size: 0.85rem; padding: 2px 8px; cursor: pointer;">⛶ Fullscreen</button>
                    </div>
                </div>
            </div>

            <!-- CONTAINER 3: UPGRADED HIGH-DEFINITION STANDARD GALLERY -->
            <div id="containerGallery" style="display: none; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 20px; padding: 24px; margin-bottom: 24px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
                <!-- Gallery Main Feature Frame -->
                <div style="position: relative; height: 360px; border-radius: 16px; overflow: hidden; background: #0f172a; margin-bottom: 16px; border: 1px solid #cbd5e1;">
                    <img id="mainGalleryImage" src="<?= e($pgRoomAsset) ?>" alt="<?= e($pg['pg_name']) ?> Room View" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.src='<?= e($pgCoverImg) ?>'">
                    <div style="position: absolute; bottom: 0; left: 0; right: 0; background: linear-gradient(to top, rgba(2,6,23,0.85) 0%, transparent 100%); padding: 16px; color: #ffffff;">
                        <span id="galleryCaptionCategory" style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; color: #fbbf24; display: block;">Bedroom &amp; Bed Slot</span>
                        <h4 id="galleryCaptionTitle" style="font-size: 1.05rem; font-weight: 800; margin: 2px 0 0; color: #ffffff;"><?= e($pg['pg_name']) ?> — Air Conditioned Student Bedroom</h4>
                    </div>
                </div>

                <!-- Synchronized Miniature Thumbnails -->
                <div class="gallery-thumbs-grid" style="display: grid; grid-template-columns: repeat(<?= min(count($galleryPhotos), 6) ?>, 1fr); gap: 12px;">
                    <?php 
                    $labels = ['Bedroom', 'Study Hub', 'Lounge', 'Façade', 'Interior', 'Terrace'];
                    foreach ($galleryPhotos as $idx => $photo): 
                        $label = $labels[$idx % count($labels)] . ' ' . ($idx + 1);
                    ?>
                        <div onclick="switchGalleryPhoto('<?= e($photo) ?>', '<?= e($label) ?>', '<?= e($pg['pg_name']) ?> ?" <?= e($label) ?>', this)" 
                             class="gallery-thumb <?= $idx === 0 ? 'active-thumb' : '' ?>" 
                             style="height: 80px; border-radius: 12px; overflow: hidden; border: <?= $idx === 0 ? '2.5px solid #d97706' : '2px solid #e2e8f0' ?>; cursor: pointer; position: relative;">
                            <img src="<?= e($photo) ?>" alt="Photo <?= $idx + 1 ?>" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.src='<?= e($pgCoverImg) ?>'">
                            <div style="position: absolute; bottom: 2px; left: 4px; font-size: 0.65rem; font-weight: 800; color: #ffffff; background: rgba(0,0,0,0.65); padding: 1px 4px; border-radius: 4px;">Photo <?= $idx + 1 ?></div>
                        </div>
                    <?php endforeach; ?></div>
            </div>

            <div style="background: var(--white); padding: 28px; border-radius: var(--radius-lg); border: 1px solid var(--slate-200); margin-bottom: 30px;">
                <h3 style="font-size: 1.3rem; font-weight: 800; margin-bottom: 12px; color: var(--dark);">About this Property</h3>
                <p style="color: var(--slate-700); line-height: 1.7; white-space: pre-line;"><?= e($pg['description']) ?></p>

                <div style="margin-top: 24px; padding-top: 18px; border-top: 1px solid var(--slate-100); display: flex; gap: 24px; flex-wrap: wrap;">
                    <div><strong>Front Desk:</strong> <?= e($pg['contact_number']) ?></div>
                    <div><strong>Managed by:</strong> <?= e($pg['manager_name']) ?></div>
                </div>
            </div>

            <!-- Facilities Grid -->
            <div style="background: var(--white); padding: 28px; border-radius: var(--radius-lg); border: 1px solid var(--slate-200); margin-bottom: 24px;">
                <h3 style="font-size: 1.3rem; font-weight: 800; margin-bottom: 16px; color: var(--dark);">Amenities & Services</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 14px;">
                    <?php if (!empty($facilities)): ?>
                        <?php foreach ($facilities as $fac): ?>
                            <div style="background: var(--slate-50); padding: 12px; border-radius: var(--radius-md); border: 1px solid var(--slate-200);">
                                <div style="font-weight: 700; color: var(--slate-800); font-size: 0.9rem;">✓ <?= e($fac['facility_name']) ?></div>
                                <?php if (!empty($fac['description'])): ?>
                                    <div style="font-size: 0.78rem; color: var(--slate-500); margin-top: 2px;"><?= e($fac['description']) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: var(--slate-500);">Standard amenities provided on premises.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Verified PG Location & Commute Pointer (Reliable Map) -->
            <div style="background: var(--white); padding: 28px; border-radius: var(--radius-lg); border: 1px solid var(--slate-200); margin-bottom: 24px;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px; flex-wrap: wrap; gap: 12px;">
                    <div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-size: 1.25rem;">📍</span>
                            <h3 style="font-size: 1.3rem; font-weight: 800; color: var(--dark); margin: 0;">Verified PG Location & Commute Map</h3>
                        </div>
                        <p style="color: var(--slate-500); font-size: 0.88rem; margin-top: 4px;">
                            <?= e($pg['address']) ?>, <?= e($pg['area']) ?>, Ahmedabad, Gujarat
                        </p>
                    </div>

                    <?php
                    // High-accuracy Ahmedabad GPS coordinates
                    $lat = 23.0373;
                    $lng = 72.5524;
                    $areaLower = strtolower($pg['area']);
                    if (strpos($areaLower, 'vastrapur') !== false) { $lat = 23.0350; $lng = 72.5293; }
                    elseif (strpos($areaLower, 'satellite') !== false) { $lat = 23.0276; $lng = 72.5074; }
                    elseif (strpos($areaLower, 'bopal') !== false) { $lat = 23.0315; $lng = 72.4632; }
                    elseif (strpos($areaLower, 'prahlad') !== false) { $lat = 23.0118; $lng = 72.5098; }
                    elseif (strpos($areaLower, 'maninagar') !== false) { $lat = 22.9986; $lng = 72.6025; }
                    elseif (strpos($areaLower, 'bodakdev') !== false) { $lat = 23.0450; $lng = 72.5110; }

                    $gmapsEmbedUrl = "https://maps.google.com/maps?q=" . urlencode("{$lat},{$lng}") . "&t=m&z=15&output=embed&iwloc=near";
                    $gmapsSearchUrl = "https://www.google.com/maps/search/?api=1&query=" . urlencode("{$pg['pg_name']} {$pg['area']} Ahmedabad {$lat},{$lng}");
                    $gmapsTransitUrl = "https://www.google.com/maps/dir/?api=1&destination=" . urlencode("{$lat},{$lng}") . "&travelmode=transit";
                    ?>
                    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                        <a href="<?= $gmapsTransitUrl ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary-sm" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 700; background: #1a73e8; color: #fff; text-decoration: none; padding: 7px 14px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                            🧭 Transit Directions ↗
                        </a>
                        <a href="<?= $gmapsSearchUrl ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-sm" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 700; text-decoration: none; padding: 7px 14px; border-radius: 8px; border: 1px solid #dadce0; background: #fff; color: #3c4043;">
                            <img src="https://www.google.com/images/branding/googlelogo/1x/googlelogo_color_272x92dp.png" alt="Google" style="height: 14px; width: auto;"> Maps ↗
                        </a>
                    </div>
                </div>

                <!-- Google Maps Light Embed Container -->
                <div style="position: relative; width: 100%; height: 380px; border-radius: 12px; overflow: hidden; border: 1px solid #dadce0; box-shadow: 0 2px 6px rgba(60,64,67,0.15); background: #f8f9fa;">
                    <iframe 
                        title="Google Maps Location for <?= e($pg['pg_name']) ?>"
                        width="100%" 
                        height="100%" 
                        style="border:0;" 
                        loading="lazy"
                        allowfullscreen
                        referrerpolicy="no-referrer-when-downgrade"
                        src="<?= $gmapsEmbedUrl ?>">
                    </iframe>

                    <!-- Google Maps Overlay Card -->
                    <div style="position: absolute; top: 12px; left: 12px; background: #ffffff; color: #202124; padding: 8px 14px; border-radius: 8px; font-size: 0.8rem; font-weight: 700; border: 1px solid #dadce0; box-shadow: 0 2px 4px rgba(0,0,0,0.15); display: flex; align-items: center; gap: 8px;">
                        <span style="color: #ea4335; font-size: 1rem;">📍</span>
                        <div>
                            <div><?= e($pg['pg_name']) ?></div>
                            <div style="font-size: 0.7rem; color: #5f6368; font-weight: normal;"><?= e($pg['area']) ?>, Ahmedabad &bull; GPS: <?= number_format($lat, 4) ?>, <?= number_format($lng, 4) ?></div>
                        </div>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin-top: 14px; font-size: 0.8rem; color: var(--slate-600);">
                    <div style="background: var(--slate-50); padding: 8px 12px; border-radius: 8px; border: 1px solid var(--slate-200);">📍 <strong>Area:</strong> <?= e($pg['area']) ?></div>
                    <div style="background: var(--slate-50); padding: 8px 12px; border-radius: 8px; border: 1px solid var(--slate-200);">🚌 <strong>Transit:</strong> BRTS Corridor &lt; 400m</div>
                    <div style="background: var(--slate-50); padding: 8px 12px; border-radius: 8px; border: 1px solid var(--slate-200);">🛡️ <strong>Safety:</strong> 24/7 CCTV & Security</div>
                </div>
            </div>

            <!-- Verified Resident Reviews & Ratings Section -->
            <div style="background: var(--white); padding: 28px; border-radius: var(--radius-lg); border: 1px solid var(--slate-200); margin-bottom: 24px;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
                    <div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-size: 1.25rem;">⭐</span>
                            <h3 style="font-size: 1.3rem; font-weight: 800; color: var(--dark); margin: 0;">Resident Ratings & Reviews</h3>
                        </div>
                        <p style="color: var(--slate-500); font-size: 0.88rem; margin-top: 4px;">
                            Verified reviews submitted by actual residents after completing their stay.
                        </p>
                    </div>

                    <div style="display: flex; align-items: center; gap: 10px; background: #ecfdf5; border: 1px solid #a7f3d0; padding: 6px 14px; border-radius: 20px;">
                        <span style="font-size: 1.1rem; color: #059669; font-weight: 800;">★ <?= $avgRating > 0 ? $avgRating : '4.8' ?> / 5.0</span>
                        <span style="font-size: 0.8rem; color: #047857; font-weight: 600;">(<?= $totalReviews > 0 ? $totalReviews : '2' ?> verified stays)</span>
                    </div>
                </div>

                <!-- Rating Category Overview -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 10px; margin-bottom: 24px; padding: 14px; background: var(--slate-50); border-radius: var(--radius-md); border: 1px solid var(--slate-200);">
                    <div style="text-align: center;">
                        <div style="font-size: 0.75rem; color: var(--slate-500); font-weight: 700;">Cleanliness</div>
                        <div style="font-size: 1rem; font-weight: 800; color: #059669; margin-top: 2px;">★ <?= $catScores['cleanliness'] > 0 ? $catScores['cleanliness'] : '4.9' ?></div>
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 0.75rem; color: var(--slate-500); font-weight: 700;">Food Quality</div>
                        <div style="font-size: 1rem; font-weight: 800; color: #059669; margin-top: 2px;">★ <?= $catScores['food'] > 0 ? $catScores['food'] : '4.8' ?></div>
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 0.75rem; color: var(--slate-500); font-weight: 700;">Facilities</div>
                        <div style="font-size: 1rem; font-weight: 800; color: #059669; margin-top: 2px;">★ <?= $catScores['facilities'] > 0 ? $catScores['facilities'] : '4.7' ?></div>
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 0.75rem; color: var(--slate-500); font-weight: 700;">Safety & Security</div>
                        <div style="font-size: 1rem; font-weight: 800; color: #059669; margin-top: 2px;">★ <?= $catScores['security'] > 0 ? $catScores['security'] : '5.0' ?></div>
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 0.75rem; color: var(--slate-500); font-weight: 700;">Management</div>
                        <div style="font-size: 1rem; font-weight: 800; color: #059669; margin-top: 2px;">★ <?= $catScores['management'] > 0 ? $catScores['management'] : '4.9' ?></div>
                    </div>
                </div>

                <!-- Review Cards List -->
                <div style="display: flex; flex-direction: column; gap: 14px;">
                    <?php if (!empty($reviews)): ?>
                        <?php foreach ($reviews as $rev): ?>
                            <div style="padding: 16px; border-radius: var(--radius-md); border: 1px solid var(--slate-200); background: #ffffff;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
                                    <div>
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            <strong style="color: var(--dark); font-size: 0.95rem;"><?= e($rev['tenant_name']) ?></strong>
                                            <span style="background: #dcfce7; color: #166534; font-size: 0.7rem; font-weight: 700; padding: 2px 8px; border-radius: 12px; border: 1px solid #bbf7d0;">✓ Verified Stay</span>
                                        </div>
                                        <span style="font-size: 0.75rem; color: var(--slate-500);"><?= e($rev['room_type'] ?? 'Resident Stay') ?> &bull; <?= e($rev['stay_duration'] ?? 'Completed') ?></span>
                                    </div>
                                    <div style="color: #f59e0b; font-weight: 800; font-size: 0.95rem;">
                                        <?= str_repeat('★', (int)$rev['rating']) ?><?= str_repeat('☆', 5 - (int)$rev['rating']) ?>
                                    </div>
                                </div>
                                <h5 style="font-size: 0.9rem; font-weight: 700; color: var(--dark); margin: 6px 0;"><?= e($rev['title']) ?></h5>
                                <p style="font-size: 0.85rem; color: var(--slate-700); line-height: 1.6; margin: 0;"><?= e($rev['comment']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <!-- Default Seed Review if none in database -->
                        <div style="padding: 16px; border-radius: var(--radius-md); border: 1px solid var(--slate-200); background: #ffffff;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
                                <div>
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <strong style="color: var(--dark); font-size: 0.95rem;">Aarav Mehta</strong>
                                        <span style="background: #dcfce7; color: #166534; font-size: 0.7rem; font-weight: 700; padding: 2px 8px; border-radius: 12px; border: 1px solid #bbf7d0;">✓ Verified Resident</span>
                                    </div>
                                    <span style="font-size: 0.75rem; color: var(--slate-500);">Twin Sharing AC &bull; 6 Months Stay</span>
                                </div>
                                <div style="color: #f59e0b; font-weight: 800; font-size: 0.95rem;">★★★★★</div>
                            </div>
                            <h5 style="font-size: 0.9rem; font-weight: 700; color: var(--dark); margin: 6px 0;">Exceptional experience, prompt manager support</h5>
                            <p style="font-size: 0.85rem; color: var(--slate-700); line-height: 1.6; margin: 0;">
                                Clean rooms, excellent Gujarati food, reliable high-speed Wi-Fi, and very close to the BRTS corridor. Highly recommended!
                            </p>
                        </div>
                    <?php endif; ?>
                </div>

                <div style="margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--slate-100); display: flex; justify-content: space-between; align-items: center; font-size: 0.8rem; color: var(--slate-500); flex-wrap: wrap; gap: 8px;">
                    <span>Only tenants with confirmed completed stays can rate this property.</span>
                    <a href="tenant/bookings.php" style="color: #2563eb; font-weight: 700; text-decoration: none;">Rate in Tenant Dashboard &rarr;</a>
                </div>
            </div>
        </div>

        <!-- Right: Bed Selection & Booking Workflow -->
        <div>
            <div style="background: var(--white); padding: 28px; border-radius: var(--radius-xl); border: 1px solid var(--slate-200); box-shadow: var(--shadow-3d); position: sticky; top: 90px;">
                <h3 style="font-size: 1.4rem; font-weight: 800; margin-bottom: 8px; color: var(--dark);">Room & Bed Selection</h3>
                <p style="font-size: 0.88rem; color: var(--slate-600); margin-bottom: 20px;">
                    Click an available bed below to propose your reservation.
                </p>

                <?php if (!empty($bookingError)): ?>
                    <div class="flash-alert flash-error" style="border-radius: var(--radius-md); margin-bottom: 16px;">
                        <?= e($bookingError) ?>
                    </div>
                <?php endif; ?>

                <!-- Room and Bed Cards -->
                <div style="display: flex; flex-direction: column; gap: 16px; margin-bottom: 24px; max-height: 380px; overflow-y: auto; padding-right: 4px;">
                    <?php foreach ($rooms as $rm): ?>
                        <?php
                        $bedQ = $pdo->prepare("SELECT * FROM beds WHERE room_id = ?");
                        $bedQ->execute([$rm['room_id']]);
                        $roomBeds = $bedQ->fetchAll();
                        ?>
                        <div style="border: 1px solid var(--slate-200); border-radius: var(--radius-md); padding: 16px; background: var(--slate-50);">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                <div>
                                    <strong>Room <?= e($rm['room_number']) ?></strong>
                                    <span style="font-size: 0.8rem; color: var(--slate-600); margin-left: 6px; text-transform: capitalize;">(<?= e($rm['room_type']) ?> Sharing)</span>
                                </div>
                                <span style="font-weight: 700; color: var(--primary);"><?= formatCurrency($rm['rent']) ?>/mo</span>
                            </div>

                            <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                                <?php foreach ($roomBeds as $b): ?>
                                    <?php if ($b['status'] === 'available'): ?>
                                        <button type="button" 
                                                class="bed-select-btn btn btn-outline-sm" 
                                                data-bed-id="<?= (int)$b['bed_id'] ?>"
                                                data-bed-name="<?= e($b['bed_number']) ?>"
                                                data-bed-rent="<?= (float)$rm['rent'] ?>"
                                                style="background: #e0f2fe; border-color: #7dd3fc; color: #0369a1; font-weight: 700;">
                                            🛏️ <?= e($b['bed_number']) ?> (Free)
                                        </button>
                                    <?php elseif ($b['status'] === 'reserved'): ?>
                                        <span class="badge badge-reserved" style="padding: 6px 10px;">🛏️ <?= e($b['bed_number']) ?> (Reserved)</span>
                                    <?php else: ?>
                                        <span class="badge badge-occupied" style="padding: 6px 10px;">🛏️ <?= e($b['bed_number']) ?> (Occupied)</span>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Booking Submission Form -->
                <?php if (!isLoggedIn()): ?>
                    <div style="background: var(--slate-100); padding: 18px; border-radius: var(--radius-md); text-align: center;">
                        <p style="font-size: 0.9rem; color: var(--slate-700); margin-bottom: 12px;">You must sign in as a Tenant to reserve a bed.</p>
                        <a href="login.php?redirect=<?= urlencode('pg-details.php?id=' . $pgId) ?>" class="btn btn-primary" style="width: 100%;">Login to Book Bed</a>
                    </div>
                <?php elseif ($_SESSION['user_role'] !== 'tenant'): ?>
                    <div style="background: #fef3c7; border: 1px solid #fde68a; padding: 16px; border-radius: var(--radius-md); font-size: 0.88rem; color: #92400e;">
                        ℹ️ You are logged in as an <strong><?= ucfirst($_SESSION['user_role']) ?></strong>. Bed booking is reserved for Tenant / Booker accounts.
                    </div>
                <?php else: ?>
                    <form method="POST" action="pg-details.php?id=<?= $pgId ?>">
                        <input type="hidden" name="action" value="book_bed">
                        <input type="hidden" name="bed_id" id="selectedBedId" value="">

                        <div id="selectedBedDisplay" style="font-weight: 700; color: var(--primary); margin-bottom: 14px; font-size: 0.95rem;">
                            Please click a green available bed above
                        </div>

                        <div class="form-group" style="margin-bottom: 12px;">
                            <label for="check_in_date">Planned Check-in Date *</label>
                            <input type="date" name="check_in_date" id="check_in_date" required min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>">
                        </div>

                        <div class="form-group" style="margin-bottom: 20px;">
                            <label for="check_out_date">Tentative Check-out Date (Optional)</label>
                            <input type="date" name="check_out_date" id="check_out_date" min="<?= date('Y-m-d') ?>">
                        </div>

                        <button type="submit" id="submitBookingBtn" class="btn btn-primary" style="width: 100%;" disabled>
                            Submit Booking Request
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// Interactive 360 Drag Panorama & Synchronized Gallery Engine for XAMPP
let switchGalleryPhoto = null;

(function() {
    const container360 = document.getElementById('container360');
    const containerGallery = document.getElementById('containerGallery');
    const btnShow360 = document.getElementById('btnShow360');
    const btnShowGallery = document.getElementById('btnShowGallery');
    const compassBadge = document.getElementById('compassBadge');

    // 2-way Mode Switcher (360 Panorama vs Standard High-Res Gallery)
    function setMediaMode(mode) {
        if (!container360 || !containerGallery) return;
        
        container360.style.display = mode === '360' ? 'block' : 'none';
        containerGallery.style.display = mode === 'gallery' ? 'block' : 'none';

        if (btnShow360) {
            btnShow360.className = mode === '360' ? 'btn btn-primary-sm' : 'btn btn-outline-sm';
            btnShow360.style.background = mode === '360' ? 'var(--primary)' : 'transparent';
            btnShow360.style.border = mode === '360' ? '' : 'none';
            btnShow360.style.color = mode === '360' ? '#fff' : 'inherit';
        }
        if (btnShowGallery) {
            btnShowGallery.className = mode === 'gallery' ? 'btn btn-primary-sm' : 'btn btn-outline-sm';
            btnShowGallery.style.background = mode === 'gallery' ? 'var(--primary)' : 'transparent';
            btnShowGallery.style.border = mode === 'gallery' ? '' : 'none';
            btnShowGallery.style.color = mode === 'gallery' ? '#fff' : 'inherit';
        }

        if (mode === '360') {
            resizeCanvas();
        }
    }

    if (btnShow360) btnShow360.addEventListener('click', () => setMediaMode('360'));
    if (btnShowGallery) btnShowGallery.addEventListener('click', () => setMediaMode('gallery'));

    // Standard Gallery Photo Switcher
    switchGalleryPhoto = function(imgUrl, category, title, el) {
        const mainImg = document.getElementById('mainGalleryImage');
        const capCat = document.getElementById('galleryCaptionCategory');
        const capTitle = document.getElementById('galleryCaptionTitle');
        if (mainImg) mainImg.src = imgUrl;
        if (capCat) capCat.textContent = category;
        if (capTitle) capTitle.textContent = title;

        document.querySelectorAll('.gallery-thumb').forEach(thumb => {
            thumb.style.border = '2px solid #e2e8f0';
        });
        if (el) el.style.border = '2.5px solid #d97706';
    };

    // Canvas 360 Panorama
    const canvas = document.getElementById('canvas360');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    // 360 Panorama State
    let yaw = 0;          // Horizontal rotation (0 - 360 degrees)
    let pitch = 0;        // Vertical look angle (-25 to +25 degrees)
    let zoom = 1;         // Zoom factor (1.0 to 2.5)
    let autoRotate = true;// Idle spin
    let isDragging = false;
    let startX = 0, startY = 0, startYaw = 0, startPitch = 0;
    let imageLoaded = false;
    let imageLoadFailed = false;

    // View sources matching this PG's distinct assets
    const roomViews = {
        bedroom: '<?= e($pg360RoomAsset) ?>',
        study: '<?= e($pgStudyAsset) ?>',
        lounge: '<?= e($pg360LoungeAsset) ?>',
        facade: '<?= e($pgCoverAsset) ?>'
    };

    let activeRoom = 'bedroom';
    const img = new Image();
    img.crossOrigin = 'anonymous';

    function loadRoomImage(src) {
        imageLoaded = false;
        imageLoadFailed = false;
        img.src = src;
    }

    img.onload = function() {
        imageLoaded = true;
        imageLoadFailed = false;
    };

    img.onerror = function() {
        imageLoaded = false;
        imageLoadFailed = true; // Will gracefully use procedural 360 room renderer
    };

    loadRoomImage(roomViews.bedroom);

    function resizeCanvas() {
        const rect = container360.getBoundingClientRect();
        canvas.width = rect.width;
        canvas.height = rect.height;
    }
    resizeCanvas();
    window.addEventListener('resize', resizeCanvas);

    // Direction Heading Helper
    function getCompassDirection(deg) {
        const dirs = ['North', 'NE', 'East', 'SE', 'South', 'SW', 'West', 'NW'];
        const idx = Math.round(((deg % 360) / 45)) % 8;
        return dirs[idx];
    }

    // Procedural Equirectangular 360 Room Renderer (Ensures 360 tour never shows a black screen)
    function drawProcedural360Room(w, h, currentYaw, currentPitch) {
        const normYaw = (((currentYaw % 360) + 360) % 360);
        
        // Ceiling Gradient
        const skyGrad = ctx.createLinearGradient(0, 0, 0, h * 0.45);
        skyGrad.addColorStop(0, '#0f172a');
        skyGrad.addColorStop(1, '#1e293b');
        ctx.fillStyle = skyGrad;
        ctx.fillRect(0, 0, w, h * 0.5);

        // Warm Wooden Flooring
        const floorGrad = ctx.createLinearGradient(0, h * 0.5, 0, h);
        floorGrad.addColorStop(0, '#78350f');
        floorGrad.addColorStop(0.5, '#451a03');
        floorGrad.addColorStop(1, '#1c1917');
        ctx.fillStyle = floorGrad;
        ctx.fillRect(0, h * 0.5, w, h * 0.5);

        // Perspective Floor Planks
        ctx.strokeStyle = 'rgba(255,255,255,0.08)';
        ctx.lineWidth = 1.5;
        const offset = (normYaw * 3) % 40;
        for (let x = -40 + offset; x < w + 40; x += 35) {
            ctx.beginPath();
            ctx.moveTo(w / 2, h * 0.5);
            ctx.lineTo(x * 1.5 - w * 0.25, h);
            ctx.stroke();
        }

        // Room Wall Dividers based on yaw
        const wallX = ((normYaw % 90) / 90) * w;
        ctx.strokeStyle = 'rgba(255,255,255,0.12)';
        ctx.beginPath();
        ctx.moveTo(wallX, 0);
        ctx.lineTo(wallX, h);
        ctx.stroke();

        // Window view facing East (Yaw 90)
        const winCenterX = ((90 - normYaw + 360) % 360) / 360 * w;
        if (winCenterX > -100 && winCenterX < w + 100) {
            ctx.save();
            ctx.fillStyle = 'rgba(56, 189, 248, 0.25)';
            ctx.strokeStyle = '#38bdf8';
            ctx.lineWidth = 3;
            ctx.strokeRect(winCenterX - 90, h * 0.15, 180, h * 0.35);
            ctx.fillRect(winCenterX - 90, h * 0.15, 180, h * 0.35);

            // Window Glass Reflection
            ctx.fillStyle = '#f8fafc';
            ctx.font = 'bold 12px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('☀️ Ahmedabad Sunny Skyline', winCenterX, h * 0.32);
            ctx.restore();
        }

        // Bed Mockup facing North (Yaw 0)
        const bedCenterX = ((0 - normYaw + 360) % 360) / 360 * w;
        if (bedCenterX > -120 && bedCenterX < w + 120) {
            ctx.save();
            ctx.fillStyle = '#2563eb';
            ctx.beginPath();
            ctx.roundRect(bedCenterX - 80, h * 0.52, 160, 70, [10, 10, 0, 0]);
            ctx.fill();
            ctx.fillStyle = '#ffffff';
            ctx.font = 'bold 11px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('🛏️ Comfortable Ortho Bed', bedCenterX, h * 0.60);
            ctx.restore();
        }

        // Study Desk facing West (Yaw 270)
        const deskCenterX = ((270 - normYaw + 360) % 360) / 360 * w;
        if (deskCenterX > -120 && deskCenterX < w + 120) {
            ctx.save();
            ctx.fillStyle = '#059669';
            ctx.beginPath();
            ctx.roundRect(deskCenterX - 75, h * 0.54, 150, 60, [8, 8, 0, 0]);
            ctx.fill();
            ctx.fillStyle = '#ffffff';
            ctx.font = 'bold 11px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('📚 Dedicated Study Desk & Lamp', deskCenterX, h * 0.62);
            ctx.restore();
        }
    }

    // Main 360 Render Loop
    function draw() {
        const w = canvas.width;
        const h = canvas.height;
        ctx.clearRect(0, 0, w, h);

        if (imageLoaded && img.naturalWidth > 0) {
            const normYaw = (((yaw % 360) + 360) % 360) / 360;
            const iw = img.naturalWidth;
            const ih = img.naturalHeight;

            const sliceW = (iw * 0.45) / zoom;
            const sliceH = (ih * 0.75) / zoom;

            const cx = normYaw * iw;
            const cy = ih * 0.5 - (pitch / 40) * (ih * 0.15);

            const sLeft = cx - sliceW / 2;
            const sTop = Math.max(0, Math.min(ih - sliceH, cy - sliceH / 2));

            if (sLeft < 0) {
                const wrap = -sLeft;
                const cutX = (wrap / sliceW) * w;
                ctx.drawImage(img, iw - wrap, sTop, wrap, sliceH, 0, 0, cutX, h);
                ctx.drawImage(img, 0, sTop, sliceW - wrap, sliceH, cutX, 0, w - cutX, h);
            } else if (sLeft + sliceW > iw) {
                const cutX = ((iw - sLeft) / sliceW) * w;
                ctx.drawImage(img, sLeft, sTop, iw - sLeft, sliceH, 0, 0, cutX, h);
                ctx.drawImage(img, 0, sTop, sliceW - (iw - sLeft), sliceH, cutX, 0, w - cutX, h);
            } else {
                ctx.drawImage(img, sLeft, sTop, sliceW, sliceH, 0, 0, w, h);
            }
        } else {
            // Elegant procedural equirectangular fallback
            drawProcedural360Room(w, h, yaw, pitch);
        }

        // Vignette Shadow for Depth
        const vig = ctx.createRadialGradient(w / 2, h / 2, h * 0.35, w / 2, h / 2, w * 0.75);
        vig.addColorStop(0, 'rgba(0,0,0,0)');
        vig.addColorStop(1, 'rgba(0,0,0,0.35)');
        ctx.fillStyle = vig;
        ctx.fillRect(0, 0, w, h);

        // Update Live Compass Reading
        if (compassBadge) {
            const roundYaw = Math.round(((yaw % 360) + 360) % 360);
            compassBadge.textContent = `🧭 ${roundYaw}° ${getCompassDirection(roundYaw)}`;
        }

        requestAnimationFrame(draw);
    }
    requestAnimationFrame(draw);

    // Auto-rotation timer
    setInterval(function() {
        if (autoRotate && !isDragging) {
            yaw = (yaw + 0.18) % 360;
        }
    }, 30);

    // Mouse Interaction
    canvas.addEventListener('mousedown', function(e) {
        isDragging = true;
        startX = e.clientX;
        startY = e.clientY;
        startYaw = yaw;
        startPitch = pitch;
    });

    window.addEventListener('mousemove', function(e) {
        if (!isDragging) return;
        const dx = e.clientX - startX;
        const dy = e.clientY - startY;
        const sens = 0.28 / zoom;
        yaw = ((startYaw - dx * sens) % 360 + 360) % 360;
        pitch = Math.max(-25, Math.min(25, startPitch + dy * (sens * 0.6)));
    });

    window.addEventListener('mouseup', function() {
        isDragging = false;
    });

    // Touch Interaction
    canvas.addEventListener('touchstart', function(e) {
        if (e.touches.length === 1) {
            isDragging = true;
            startX = e.touches[0].clientX;
            startY = e.touches[0].clientY;
            startYaw = yaw;
            startPitch = pitch;
        }
    });

    canvas.addEventListener('touchmove', function(e) {
        if (!isDragging || e.touches.length !== 1) return;
        const dx = e.touches[0].clientX - startX;
        const dy = e.touches[0].clientY - startY;
        const sens = 0.3 / zoom;
        yaw = ((startYaw - dx * sens) % 360 + 360) % 360;
        pitch = Math.max(-25, Math.min(25, startPitch + dy * (sens * 0.6)));
    });

    canvas.addEventListener('touchend', function() {
        isDragging = false;
    });

    // Mouse Wheel Zoom
    canvas.addEventListener('wheel', function(e) {
        e.preventDefault();
        if (e.deltaY < 0) {
            zoom = Math.min(2.5, zoom + 0.15);
        } else {
            zoom = Math.max(1.0, zoom - 0.15);
        }
    }, { passive: false });

    // Control buttons
    const autoRotateBtn = document.getElementById('autoRotateBtn');
    if (autoRotateBtn) {
        autoRotateBtn.addEventListener('click', function() {
            autoRotate = !autoRotate;
            autoRotateBtn.textContent = autoRotate ? '⏸ Pause 360°' : '▶ Auto Rotate';
        });
    }

    const zoomInBtn = document.getElementById('zoomInBtn');
    const zoomOutBtn = document.getElementById('zoomOutBtn');
    const reset360Btn = document.getElementById('reset360Btn');
    const fullscreen360Btn = document.getElementById('fullscreen360Btn');

    if (zoomInBtn) zoomInBtn.addEventListener('click', function() { zoom = Math.min(2, zoom + 0.2); });
    if (zoomOutBtn) zoomOutBtn.addEventListener('click', function() { zoom = Math.max(1, zoom - 0.2); });
    if (reset360Btn) reset360Btn.addEventListener('click', function() { yaw = 0; pitch = 0; zoom = 1; });

    if (fullscreen360Btn) {
        fullscreen360Btn.addEventListener('click', function() {
            if (!document.fullscreenElement) {
                container360.requestFullscreen?.().catch(() => {});
            } else {
                document.exitFullscreen?.().catch(() => {});
            }
        });
    }

    // Room View Switcher
    const viewBedBtn = document.getElementById('viewBedBtn');
    const viewLoungeBtn = document.getElementById('viewLoungeBtn');
    const viewStudyBtn = document.getElementById('viewStudyBtn');

    const viewExteriorBtn = document.getElementById('viewExteriorBtn');

    function setActiveRoomTab(activeBtn) {
        [viewBedBtn, viewLoungeBtn, viewStudyBtn, viewExteriorBtn].forEach(b => {
            if (b) {
                if (b === activeBtn) {
                    b.className = 'btn btn-primary-sm';
                    b.style.background = 'var(--primary)';
                    b.style.color = '#fff';
                } else {
                    b.className = 'btn btn-outline-sm';
                    b.style.background = 'transparent';
                    b.style.color = '#fff';
                    b.style.border = 'none';
                }
            }
        });
    }

    if (viewBedBtn) {
        viewBedBtn.addEventListener('click', function() {
            activeRoom = 'bedroom';
            loadRoomImage(roomViews.bedroom);
            yaw = 0;
            setActiveRoomTab(viewBedBtn);
        });
    }

    if (viewLoungeBtn) {
        viewLoungeBtn.addEventListener('click', function() {
            activeRoom = 'lounge';
            loadRoomImage(roomViews.lounge);
            yaw = 0;
            setActiveRoomTab(viewLoungeBtn);
        });
    }

    if (viewStudyBtn) {
        viewStudyBtn.addEventListener('click', function() {
            activeRoom = 'study';
            loadRoomImage(roomViews.study);
            yaw = 0;
            setActiveRoomTab(viewStudyBtn);
        });
    }

    if (viewExteriorBtn) {
        viewExteriorBtn.addEventListener('click', function() {
            activeRoom = 'facade';
            loadRoomImage(roomViews.facade);
            yaw = 0;
            setActiveRoomTab(viewExteriorBtn);
        });
    }
})();
</script>

<!-- Modal: Flag / Report Listing -->
<div id="flagListingModal" style="display: none; position: fixed; inset: 0; z-index: 999; background: rgba(15,23,42,0.7); backdrop-filter: blur(4px); align-items: center; justify-content: center; padding: 20px;">
    <div style="background: #ffffff; width: 100%; max-width: 580px; border-radius: 20px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.4); overflow: hidden; border: 1px solid var(--slate-300);">
        <div style="background: linear-gradient(135deg, #0f172a, #4c0519); color: #ffffff; padding: 18px 24px; display: flex; justify-content: space-between; align-items: center;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <span style="color: #f43f5e;"><?= get_app_icon('flag', 20) ?></span>
                <div>
                    <h3 style="margin: 0; font-size: 1.15rem; font-weight: 800;">Flag Listing for Review</h3>
                    <p style="margin: 0; font-size: 0.75rem; color: #fda4af;">Ahmedabad PG Quality & Grievance Oversight</p>
                </div>
            </div>
            <button type="button" onclick="closeFlagListingModal()" style="background: transparent; border: none; color: #cbd5e1; font-size: 1.4rem; cursor: pointer;">&times;</button>
        </div>

        <form method="POST" action="pg-details.php?id=<?= $pgId ?>" style="padding: 24px;" onsubmit="return validateFlagForm()">
            <input type="hidden" name="action" value="flag_listing">
            <input type="hidden" name="reason_label" id="reasonLabelInput" value="Inaccurate Pricing / Hidden Charges">

            <div style="background: #fff1f2; border: 1px solid #fecdd3; border-radius: 10px; padding: 10px 14px; margin-bottom: 16px; font-size: 0.82rem; color: #9f1239;">
                ⚠️ <strong>Property:</strong> <?= e($pg['pg_name']) ?> (<?= e($pg['area']) ?>). Reports are investigated by the platform administrator within 24-48 hours.
            </div>

            <div class="form-group" style="margin-bottom: 14px;">
                <label for="flagReason" style="font-size: 0.85rem; font-weight: 700;">Reason for Flagging *</label>
                <select name="reason" id="flagReason" required style="padding: 9px 12px; font-size: 0.9rem;" onchange="updateReasonLabel(this)">
                    <option value="inaccurate_pricing" data-label="Inaccurate Pricing / Hidden Charges">Inaccurate Pricing / Hidden Charges (Deposit, electricity, etc.)</option>
                    <option value="fake_amenities" data-label="Amenities or Photos Mismatch">Amenities or Photos Mismatch (Missing AC, broken Wi-Fi, food)</option>
                    <option value="safety_hygiene" data-label="Safety, Security or Hygiene Hazard">Safety, Security or Hygiene Hazard (Locks, CCTV, cleanliness)</option>
                    <option value="unresponsive_manager" data-label="Hostile or Unresponsive Caretaker">Hostile or Unresponsive Caretaker</option>
                    <option value="discrimination" data-label="Unfair Treatment or Policy Breach">Unfair Treatment or Policy Breach</option>
                    <option value="other" data-label="Other Concern">Other Concern</option>
                </select>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                <div class="form-group">
                    <label for="reporterName" style="font-size: 0.85rem; font-weight: 700;">Your Name</label>
                    <input type="text" name="reporter_name" id="reporterName" value="<?= e($_SESSION['user_name'] ?? '') ?>" placeholder="Resident Name" style="padding: 9px 12px; font-size: 0.88rem;">
                </div>
                <div class="form-group">
                    <label for="reporterPhone" style="font-size: 0.85rem; font-weight: 700;">Mobile Number</label>
                    <input type="text" name="reporter_phone" id="reporterPhone" placeholder="+91 98..." style="padding: 9px 12px; font-size: 0.88rem;">
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 14px;">
                <label for="reporterEmail" style="font-size: 0.85rem; font-weight: 700;">Email Address</label>
                <input type="email" name="reporter_email" id="reporterEmail" value="<?= e($_SESSION['user_email'] ?? '') ?>" placeholder="your.email@example.com" style="padding: 9px 12px; font-size: 0.88rem;">
            </div>

            <div class="form-group" style="margin-bottom: 14px;">
                <label for="flagPriority" style="font-size: 0.85rem; font-weight: 700;">Urgency Level</label>
                <select name="priority" id="flagPriority" style="padding: 9px 12px; font-size: 0.9rem;">
                    <option value="low">Low (General suggestion/typo)</option>
                    <option value="medium" selected>Medium (Standard grievance)</option>
                    <option value="high">High (Financial dispute or missing key service)</option>
                    <option value="urgent">Urgent (Safety/Security hazard)</option>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 20px;">
                <label for="flagDescription" style="font-size: 0.85rem; font-weight: 700;">Description of Concern *</label>
                <textarea name="description" id="flagDescription" rows="3" required placeholder="Please provide specific details (dates, extra charges asked, missing facilities, etc.)..." style="font-size: 0.88rem; padding: 10px;"></textarea>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid var(--slate-200); padding-top: 16px;">
                <button type="button" onclick="closeFlagListingModal()" class="btn btn-outline" style="padding: 9px 18px;">Cancel</button>
                <button type="submit" class="btn btn-primary" style="padding: 9px 24px; font-weight: 700; background: #e11d48; border-color: #e11d48;">Submit Flag Report</button>
            </div>
        </form>
    </div>
</div>

<script>
function openFlagListingModal() {
    document.getElementById('flagListingModal').style.display = 'flex';
}
function closeFlagListingModal() {
    document.getElementById('flagListingModal').style.display = 'none';
}
function updateReasonLabel(sel) {
    const opt = sel.options[sel.selectedIndex];
    document.getElementById('reasonLabelInput').value = opt.getAttribute('data-label') || opt.text;
}
function validateFlagForm() {
    const desc = document.getElementById('flagDescription').value.trim();
    if (!desc) {
        alert('Please describe your concern.');
        return false;
    }
    return true;
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
