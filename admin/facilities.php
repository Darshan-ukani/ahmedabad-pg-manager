<?php
/**
 * Ahmedabad PG Manager — Admin Master Facilities Catalog
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin', '../login.php');

$msgSuccess = '';
$msgError = '';

// Handle Add / Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['facility_name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $fId = (int)($_POST['facility_id'] ?? 0);

    if (empty($name)) {
        $msgError = "Facility name is required.";
    } else {
        if ($fId > 0) {
            $upd = $pdo->prepare("UPDATE facilities SET facility_name = ?, description = ? WHERE facility_id = ?");
            $upd->execute([$name, $desc, $fId]);
            $_SESSION['flash_success'] = "Facility updated successfully.";
        } else {
            $ins = $pdo->prepare("INSERT INTO facilities (facility_name, description) VALUES (?, ?)");
            $ins->execute([$name, $desc]);
            $_SESSION['flash_success'] = "Facility '$name' added to master catalog.";
        }
        header("Location: facilities.php");
        exit;
    }
}

// Handle Delete
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $delId = (int)($_GET['id'] ?? 0);
    if ($delId > 0) {
        $del = $pdo->prepare("DELETE FROM facilities WHERE facility_id = ?");
        $del->execute([$delId]);
        $_SESSION['flash_success'] = "Facility deleted.";
        header("Location: facilities.php");
        exit;
    }
}

$facilities = $pdo->query("
    SELECT f.*, 
           (SELECT COUNT(*) FROM pg_facilities WHERE facility_id = f.facility_id) as assigned_pgs
    FROM facilities f 
    ORDER BY f.facility_id ASC
")->fetchAll();

$pageTitle = "Facilities Catalog";
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <?php $activeNav = 'facilities'; require_once __DIR__ . '/../includes/sidebar-admin.php'; ?>

    <!-- Main Content -->
    <main class="dashboard-main">
        <div class="dash-header">
            <div>
                <h1>Standard Facilities & Amenities Catalog</h1>
                <p style="color: var(--slate-600); font-size: 0.95rem;">Configure amenities selectable by PG managers (Meals, Wi-Fi, AC, Power Backup).</p>
            </div>
        </div>

        <?php if (!empty($msgError)): ?>
            <div class="flash-alert flash-error" style="border-radius: var(--radius-md); margin-bottom: 20px;">
                <?= e($msgError) ?>
            </div>
        <?php endif; ?>

        <!-- Add Facility Form -->
        <div style="background: var(--white); padding: 24px; border-radius: var(--radius-lg); border: 1px solid var(--slate-200); box-shadow: var(--shadow-sm); margin-bottom: 30px;">
            <h3 style="font-size: 1.2rem; font-weight: 800; color: var(--dark); margin-bottom: 16px;">Add New Amenity to Catalog</h3>
            <form method="POST" action="facilities.php" style="display: grid; grid-template-columns: 1fr 2fr 160px; gap: 14px; align-items: flex-end;">
                <div class="form-group">
                    <label for="facility_name">Facility Name *</label>
                    <input type="text" name="facility_name" id="facility_name" required placeholder="e.g. Gym & Fitness Area">
                </div>

                <div class="form-group">
                    <label for="description">Standard Coverage Description</label>
                    <input type="text" name="description" id="description" placeholder="e.g. Free access for in-house residents">
                </div>

                <div>
                    <button type="submit" class="btn btn-primary" style="width: 100%;">Add Amenity</button>
                </div>
            </form>
        </div>

        <!-- Facilities Table -->
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Amenity Name</th>
                        <th>Description</th>
                        <th>Assigned PGs</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($facilities as $f): ?>
                        <tr>
                            <td>#<?= (int)$f['facility_id'] ?></td>
                            <td><strong><?= e($f['facility_name']) ?></strong></td>
                            <td><?= e($f['description'] ?? '—') ?></td>
                            <td><span class="badge badge-approved"><?= (int)$f['assigned_pgs'] ?> Properties</span></td>
                            <td>
                                <a href="facilities.php?action=delete&id=<?= (int)$f['facility_id'] ?>" class="btn btn-outline-sm" style="font-size: 0.75rem; color: #ef4444; border-color: #fca5a5;" onclick="return confirm('Delete this facility?');">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
