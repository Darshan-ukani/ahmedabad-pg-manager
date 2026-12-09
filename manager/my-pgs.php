<?php
/**
 * Ahmedabad PG Manager — Manager My PGs
 * Strict ownership enforcement: manager_id must match logged-in user_id
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('manager', '../login.php');

$managerId = (int)$_SESSION['user_id'];
$action = $_GET['action'] ?? 'list';
$editId = (int)($_GET['id'] ?? 0);

$msgSuccess = '';
$msgError = '';

// Handle PG Creation / Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['form_action'] ?? '';
    $pgName = trim($_POST['pg_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? 'Ahmedabad');
    $area = trim($_POST['area'] ?? '');
    $rentStarting = (float)($_POST['rent_starting'] ?? 0);
    $contactNumber = trim($_POST['contact_number'] ?? '');
    $status = $_POST['status'] ?? 'active';

    if (empty($pgName) || empty($address) || empty($area) || $rentStarting <= 0 || empty($contactNumber)) {
        $msgError = "Please fill in all required fields with valid values.";
    } else {
        if ($postAction === 'create') {
            try {
                $ins = $pdo->prepare("
                    INSERT INTO pg_properties (manager_id, pg_name, description, address, city, area, rent_starting, contact_number, status, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                $ins->execute([$managerId, $pgName, $description, $address, $city, $area, $rentStarting, $contactNumber, $status]);
                $newPgId = (int)$pdo->lastInsertId();

                // Process Gallery Photos Upload
                if (!empty($_FILES['gallery_images']['name'][0])) {
                    $uploadDir = __DIR__ . '/../uploads/pg';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }
                    $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
                    $fileCount = count($_FILES['gallery_images']['name']);
                    for ($i = 0; $i < $fileCount; $i++) {
                        $fName = $_FILES['gallery_images']['name'][$i];
                        $tmpName = $_FILES['gallery_images']['tmp_name'][$i];
                        $err = $_FILES['gallery_images']['error'][$i];
                        $size = $_FILES['gallery_images']['size'][$i];
                        if ($err === UPLOAD_ERR_OK && $size > 0 && $size <= 5 * 1024 * 1024) {
                            $ext = strtolower(pathinfo($fName, PATHINFO_EXTENSION));
                            if (in_array($ext, $allowedExts)) {
                                $uniqueName = 'pg_' . $newPgId . '_' . time() . '_' . $i . '.' . $ext;
                                $targetFile = $uploadDir . '/' . $uniqueName;
                                if (move_uploaded_file($tmpName, $targetFile)) {
                                    $relPath = 'uploads/pg/' . $uniqueName;
                                    $insImg = $pdo->prepare("INSERT INTO pg_images (pg_id, image_path, created_at) VALUES (?, ?, NOW())");
                                    $insImg->execute([$newPgId, $relPath]);
                                }
                            }
                        }
                    }
                }

                $_SESSION['flash_success'] = "PG property '$pgName' created successfully with photo gallery!";
                header("Location: my-pgs.php");
                exit;
            } catch (Exception $e) {
                $msgError = "Failed to create PG: " . $e->getMessage();
            }
        } elseif ($postAction === 'update') {
            $pgId = (int)($_POST['pg_id'] ?? 0);
            // Strict ownership verification
            $verify = $pdo->prepare("SELECT pg_id FROM pg_properties WHERE pg_id = ? AND manager_id = ?");
            $verify->execute([$pgId, $managerId]);
            if (!$verify->fetch()) {
                $_SESSION['flash_error'] = "Unauthorized: You do not own this PG property.";
                header("Location: my-pgs.php");
                exit;
            }

            try {
                $upd = $pdo->prepare("
                    UPDATE pg_properties 
                    SET pg_name = ?, description = ?, address = ?, city = ?, area = ?, rent_starting = ?, contact_number = ?, status = ?
                    WHERE pg_id = ? AND manager_id = ?
                ");
                $upd->execute([$pgName, $description, $address, $city, $area, $rentStarting, $contactNumber, $status, $pgId, $managerId]);

                // Process Additional Gallery Photos Upload
                if (!empty($_FILES['gallery_images']['name'][0])) {
                    $uploadDir = __DIR__ . '/../uploads/pg';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }
                    $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
                    $fileCount = count($_FILES['gallery_images']['name']);
                    for ($i = 0; $i < $fileCount; $i++) {
                        $fName = $_FILES['gallery_images']['name'][$i];
                        $tmpName = $_FILES['gallery_images']['tmp_name'][$i];
                        $err = $_FILES['gallery_images']['error'][$i];
                        $size = $_FILES['gallery_images']['size'][$i];
                        if ($err === UPLOAD_ERR_OK && $size > 0 && $size <= 5 * 1024 * 1024) {
                            $ext = strtolower(pathinfo($fName, PATHINFO_EXTENSION));
                            if (in_array($ext, $allowedExts)) {
                                $uniqueName = 'pg_' . $pgId . '_' . time() . '_' . $i . '.' . $ext;
                                $targetFile = $uploadDir . '/' . $uniqueName;
                                if (move_uploaded_file($tmpName, $targetFile)) {
                                    $relPath = 'uploads/pg/' . $uniqueName;
                                    $insImg = $pdo->prepare("INSERT INTO pg_images (pg_id, image_path, created_at) VALUES (?, ?, NOW())");
                                    $insImg->execute([$pgId, $relPath]);
                                }
                            }
                        }
                    }
                }

                $_SESSION['flash_success'] = "PG property '$pgName' updated successfully!";
                header("Location: my-pgs.php");
                exit;
            } catch (Exception $e) {
                $msgError = "Failed to update PG: " . $e->getMessage();
            }
        }
    }
}

// Handle Gallery Photo Delete (with strict ownership)
if ($action === 'delete_photo') {
    $photoId = (int)($_GET['photo_id'] ?? 0);
    $pgId = (int)($_GET['pg_id'] ?? 0);
    if ($photoId > 0 && $pgId > 0) {
        $chk = $pdo->prepare("
            SELECT img.image_id, img.image_path 
            FROM pg_images img
            JOIN pg_properties p ON img.pg_id = p.pg_id
            WHERE img.image_id = ? AND p.pg_id = ? AND p.manager_id = ?
        ");
        $chk->execute([$photoId, $pgId, $managerId]);
        $photo = $chk->fetch();
        if ($photo) {
            $pdo->prepare("DELETE FROM pg_images WHERE image_id = ?")->execute([$photoId]);
            if (strpos($photo['image_path'], 'uploads/pg/') === 0) {
                $filePath = __DIR__ . '/../' . $photo['image_path'];
                if (file_exists($filePath)) {
                    @unlink($filePath);
                }
            }
            $_SESSION['flash_success'] = "Photo removed from gallery.";
        } else {
            $_SESSION['flash_error'] = "Unauthorized photo action.";
        }
    }
    header("Location: my-pgs.php?action=edit&id=" . $pgId);
    exit;
}

// Handle Delete (with strict ownership)
if ($action === 'delete' && $editId > 0) {
    $verify = $pdo->prepare("SELECT pg_id FROM pg_properties WHERE pg_id = ? AND manager_id = ?");
    $verify->execute([$editId, $managerId]);
    if ($verify->fetch()) {
        try {
            $del = $pdo->prepare("DELETE FROM pg_properties WHERE pg_id = ? AND manager_id = ?");
            $del->execute([$editId, $managerId]);
            $_SESSION['flash_success'] = "PG property and related rooms removed.";
        } catch (Exception $e) {
            $_SESSION['flash_error'] = "Cannot delete PG with active tenant bookings.";
        }
    } else {
        $_SESSION['flash_error'] = "Unauthorized action.";
    }
    header("Location: my-pgs.php");
    exit;
}

// Fetch single PG for edit if requested
$editPG = null;
$existingPhotos = [];
if ($action === 'edit' && $editId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM pg_properties WHERE pg_id = ? AND manager_id = ?");
    $stmt->execute([$editId, $managerId]);
    $editPG = $stmt->fetch();
    if (!$editPG) {
        $_SESSION['flash_error'] = "PG not found or access denied.";
        header("Location: my-pgs.php");
        exit;
    }
    // Fetch existing gallery photos for this PG
    $pStmt = $pdo->prepare("SELECT * FROM pg_images WHERE pg_id = ? ORDER BY image_id ASC");
    $pStmt->execute([$editId]);
    $existingPhotos = $pStmt->fetchAll();
}

// Fetch all PGs owned by this manager
$stmt = $pdo->prepare("
    SELECT p.*,
           (SELECT COUNT(*) FROM rooms r WHERE r.pg_id = p.pg_id) as total_rooms,
           (SELECT COUNT(*) FROM beds b JOIN rooms r ON b.room_id = r.room_id WHERE r.pg_id = p.pg_id) as total_beds,
           (SELECT COUNT(*) FROM beds b JOIN rooms r ON b.room_id = r.room_id WHERE r.pg_id = p.pg_id AND b.status = 'available') as free_beds
    FROM pg_properties p
    WHERE p.manager_id = ?
    ORDER BY p.created_at DESC
");
$stmt->execute([$managerId]);
$myPGs = $stmt->fetchAll();

$pageTitle = "Manage My PGs";
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <?php $activeNav = 'my-pgs'; require_once __DIR__ . '/../includes/sidebar-manager.php'; ?>

    <!-- Main Content -->
    <main class="dashboard-main">
        <div class="dash-header">
            <div>
                <h1>My PG Properties</h1>
                <p style="color: var(--slate-600); font-size: 0.95rem;">Configure your accommodation branches, starting rents, and contact info.</p>
            </div>
            <?php if ($action === 'list'): ?>
                <a href="my-pgs.php?action=new" class="btn btn-primary-sm">+ Add New PG Property</a>
            <?php else: ?>
                <a href="my-pgs.php" class="btn btn-outline-sm">&larr; Back to Listings</a>
            <?php endif; ?>
        </div>

        <?php if (!empty($msgError)): ?>
            <div class="flash-alert flash-error" style="border-radius: var(--radius-md); margin-bottom: 20px;">
                <?= e($msgError) ?>
            </div>
        <?php endif; ?>

        <?php if ($action === 'new' || $action === 'edit'): ?>
            <!-- Add / Edit Form -->
            <div style="background: var(--white); padding: 30px; border-radius: var(--radius-lg); border: 1px solid var(--slate-200); box-shadow: var(--shadow-sm); max-width: 800px; margin-bottom: 30px;">
                <h3 style="font-size: 1.3rem; font-weight: 800; color: var(--dark); margin-bottom: 20px;">
                    <?= $action === 'edit' ? 'Edit PG Property' : 'Register New PG Property' ?>
                </h3>

                <form method="POST" action="my-pgs.php" enctype="multipart/form-data">
                    <input type="hidden" name="form_action" value="<?= $action === 'edit' ? 'update' : 'create' ?>">
                    <?php if ($action === 'edit'): ?>
                        <input type="hidden" name="pg_id" value="<?= (int)$editPG['pg_id'] ?>">
                    <?php endif; ?>

                    <div class="form-row-2" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                        <div class="form-group">
                            <label for="pg_name">PG Name *</label>
                            <input type="text" name="pg_name" id="pg_name" required placeholder="e.g. Swastik Boys PG" value="<?= e($editPG['pg_name'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label for="area">Ahmedabad Area / Locality *</label>
                            <select name="area" id="area" required>
                                <?php
                                $areas = ['Navrangpura', 'Satellite', 'Vastrapur', 'Bopal', 'Maninagar', 'Prahlad Nagar', 'Chandkheda'];
                                foreach ($areas as $a): ?>
                                    <option value="<?= e($a) ?>" <?= (isset($editPG['area']) && $editPG['area'] === $a) ? 'selected' : '' ?>><?= e($a) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 16px;">
                        <label for="address">Full Street Address *</label>
                        <input type="text" name="address" id="address" required placeholder="Plot, Street, Landmark" value="<?= e($editPG['address'] ?? '') ?>">
                    </div>

                    <div class="form-row-3" style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                        <div class="form-group">
                            <label for="rent_starting">Starting Monthly Rent (₹) *</label>
                            <input type="number" step="100" name="rent_starting" id="rent_starting" required value="<?= (float)($editPG['rent_starting'] ?? 7500) ?>">
                        </div>

                        <div class="form-group">
                            <label for="contact_number">Manager Phone / Helpline *</label>
                            <input type="text" name="contact_number" id="contact_number" required placeholder="+91 98790 00000" value="<?= e($editPG['contact_number'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label for="status">Listing Status</label>
                            <select name="status" id="status">
                                <option value="active" <?= (isset($editPG['status']) && $editPG['status'] === 'active') ? 'selected' : '' ?>>Active (Visible)</option>
                                <option value="inactive" <?= (isset($editPG['status']) && $editPG['status'] === 'inactive') ? 'selected' : '' ?>>Inactive (Hidden)</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 20px;">
                        <label for="description">Property Description & Highlights</label>
                        <textarea name="description" id="description" rows="4" placeholder="Detail meals, Wi-Fi speed, distance to colleges, curfew rules..."><?= e($editPG['description'] ?? '') ?></textarea>
                    </div>

                    <!-- Photo Gallery Upload -->
                    <div class="form-group" style="margin-bottom: 24px;">
                        <label for="gallery_images"><strong>Property Photo Gallery (Upload Photos)</strong></label>
                        <p style="font-size: 0.85rem; color: var(--slate-600); margin-bottom: 8px;">Upload room, bedroom, lounge, exterior, or study photos (JPG, PNG, WEBP - Max 5MB each)</p>
                        <input type="file" name="gallery_images[]" id="gallery_images" multiple accept="image/jpeg,image/png,image/webp" style="padding: 10px; background: var(--slate-50); border: 2px dashed var(--slate-300); border-radius: 8px; width: 100%; cursor: pointer;">
                    </div>

                    <?php if ($action === 'edit' && !empty($existingPhotos)): ?>
                        <div class="form-group" style="margin-bottom: 24px;">
                            <label><strong>Current Photo Gallery (<?= count($existingPhotos) ?> photos)</strong></label>
                            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 12px; margin-top: 8px;">
                                <?php foreach ($existingPhotos as $img): ?>
                                    <div style="position: relative; border-radius: 8px; overflow: hidden; border: 1px solid var(--slate-200); box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                                        <img src="../<?= e($img['image_path']) ?>" alt="Gallery Image" style="width: 100%; height: 80px; object-fit: cover; display: block;" onerror="this.src='../assets/images/pg-swastik-cover.jpg'">
                                        <a href="my-pgs.php?action=delete_photo&photo_id=<?= (int)$img['image_id'] ?>&pg_id=<?= (int)$editPG['pg_id'] ?>" 
                                           onclick="return confirm('Remove this photo from gallery?');" 
                                           style="position: absolute; top: 4px; right: 4px; background: rgba(239, 68, 68, 0.9); color: #fff; width: 22px; height: 22px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 13px; text-decoration: none; font-weight: bold;" title="Delete Photo">&times;</a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary"><?= $action === 'edit' ? 'Update PG Details' : 'Save & Publish PG' ?></button>
                </form>
            </div>
        <?php endif; ?>

        <!-- PG Table -->
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>PG ID</th>
                        <th>PG Name</th>
                        <th>Area</th>
                        <th>Rooms</th>
                        <th>Total Beds</th>
                        <th>Free Beds</th>
                        <th>Starting Rent</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($myPGs)): ?>
                        <?php foreach ($myPGs as $p): ?>
                            <tr>
                                <td>#<?= (int)$p['pg_id'] ?></td>
                                <td>
                                    <strong><?= e($p['pg_name']) ?></strong><br>
                                    <small style="color: var(--slate-500);"><?= e($p['contact_number']) ?></small>
                                </td>
                                <td><?= e($p['area']) ?></td>
                                <td><?= (int)$p['total_rooms'] ?></td>
                                <td><?= (int)$p['total_beds'] ?></td>
                                <td><strong style="color: #0284c7;"><?= (int)$p['free_beds'] ?></strong></td>
                                <td><?= formatCurrency($p['rent_starting']) ?></td>
                                <td>
                                    <span class="badge badge-<?= $p['status'] === 'active' ? 'approved' : 'rejected' ?>">
                                        <?= ucfirst(e($p['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 6px;">
                                        <a href="rooms-beds.php?pg_id=<?= (int)$p['pg_id'] ?>" class="btn btn-outline-sm" style="font-size: 0.75rem;">Rooms/Beds</a>
                                        <a href="my-pgs.php?action=edit&id=<?= (int)$p['pg_id'] ?>" class="btn btn-outline-sm" style="font-size: 0.75rem;">Edit</a>
                                        <a href="my-pgs.php?action=delete&id=<?= (int)$p['pg_id'] ?>" class="btn btn-outline-sm" style="font-size: 0.75rem; color: #ef4444; border-color: #fca5a5;" onclick="return confirm('Delete this PG and all its rooms?');">Delete</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 40px; color: var(--slate-500);">
                                You haven't added any PG properties yet. Click "+ Add New PG Property" above.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
