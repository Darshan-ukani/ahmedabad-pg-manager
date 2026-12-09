<?php
/**
 * Ahmedabad PG Manager — Admin All PGs
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin', '../login.php');

$action = $_GET['action'] ?? '';
$pgId = (int)($_GET['id'] ?? 0);

if ($action === 'toggle' && $pgId > 0) {
    $stmt = $pdo->prepare("SELECT status FROM pg_properties WHERE pg_id = ?");
    $stmt->execute([$pgId]);
    $curr = $stmt->fetch();
    if ($curr) {
        $newStatus = $curr['status'] === 'active' ? 'inactive' : 'active';
        $upd = $pdo->prepare("UPDATE pg_properties SET status = ? WHERE pg_id = ?");
        $upd->execute([$newStatus, $pgId]);
        $_SESSION['flash_success'] = "PG #$pgId status toggled to '$newStatus'.";
    }
    header("Location: pgs.php");
    exit;
}

// Fetch all PGs with manager info
$pgs = $pdo->query("
    SELECT p.*, u.name as manager_name, u.email as manager_email,
           (SELECT COUNT(*) FROM rooms WHERE pg_id = p.pg_id) as room_count,
           (SELECT COUNT(*) FROM beds b JOIN rooms r ON b.room_id = r.room_id WHERE r.pg_id = p.pg_id) as bed_count,
           (SELECT COUNT(*) FROM beds b JOIN rooms r ON b.room_id = r.room_id WHERE r.pg_id = p.pg_id AND b.status = 'available') as available_beds
    FROM pg_properties p
    JOIN users u ON p.manager_id = u.user_id
    ORDER BY p.created_at DESC
")->fetchAll();

$pageTitle = "All Ahmedabad PGs";
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <?php $activeNav = 'pgs'; require_once __DIR__ . '/../includes/sidebar-admin.php'; ?>

    <!-- Main Content -->
    <main class="dashboard-main">
        <div class="dash-header">
            <div>
                <h1>Ahmedabad PG Property Registry</h1>
                <p style="color: var(--slate-600); font-size: 0.95rem;">System-wide audit of all registered paying guest establishments and managers.</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>PG ID</th>
                        <th>PG Name</th>
                        <th>Locality / Area</th>
                        <th>Assigned Manager</th>
                        <th>Rooms</th>
                        <th>Total Beds</th>
                        <th>Free Beds</th>
                        <th>Starting Rent</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pgs as $p): ?>
                        <tr>
                            <td>#<?= (int)$p['pg_id'] ?></td>
                            <td><strong><?= e($p['pg_name']) ?></strong></td>
                            <td><?= e($p['area']) ?></td>
                            <td>
                                <?= e($p['manager_name']) ?><br>
                                <small style="color: var(--slate-500);"><?= e($p['manager_email']) ?></small>
                            </td>
                            <td><?= (int)$p['room_count'] ?></td>
                            <td><?= (int)$p['bed_count'] ?></td>
                            <td><strong style="color: #0284c7;"><?= (int)$p['available_beds'] ?></strong></td>
                            <td><?= formatCurrency($p['rent_starting']) ?></td>
                            <td>
                                <span class="badge badge-<?= $p['status'] === 'active' ? 'approved' : 'rejected' ?>">
                                    <?= ucfirst(e($p['status'])) ?>
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 6px;">
                                    <a href="../pg-details.php?id=<?= (int)$p['pg_id'] ?>" target="_blank" class="btn btn-outline-sm" style="font-size: 0.75rem;">View</a>
                                    <a href="pgs.php?action=toggle&id=<?= (int)$p['pg_id'] ?>" class="btn btn-outline-sm" style="font-size: 0.75rem;">
                                        <?= $p['status'] === 'active' ? 'Disable' : 'Enable' ?>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
