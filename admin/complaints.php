<?php
/**
 * Ahmedabad PG Manager — Admin Complaints Escalation Desk
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin', '../login.php');

$msgSuccess = '';

// Update Status Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $cId = (int)($_POST['complaint_id'] ?? 0);
    $status = $_POST['status'] ?? 'Open';
    $resolvedAt = ($status === 'Resolved' || $status === 'Closed') ? date('Y-m-d H:i:s') : null;

    $upd = $pdo->prepare("UPDATE complaints SET status = ?, resolved_at = ? WHERE complaint_id = ?");
    $upd->execute([$status, $resolvedAt, $cId]);
    $msgSuccess = "Ticket #$cId updated to '$status'.";
}

$complaints = $pdo->query("
    SELECT c.*, u.name as tenant_name, u.phone as tenant_phone,
           p.pg_name, mgr.name as manager_name
    FROM complaints c
    JOIN users u ON c.tenant_id = u.user_id
    JOIN pg_properties p ON c.pg_id = p.pg_id
    JOIN users mgr ON p.manager_id = mgr.user_id
    ORDER BY c.created_at DESC
")->fetchAll();

$pageTitle = "Grievance Escalations";
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <?php $activeNav = 'complaints'; require_once __DIR__ . '/../includes/sidebar-admin.php'; ?>

    <!-- Main Content -->
    <main class="dashboard-main">
        <div class="dash-header">
            <div>
                <h1>System-Wide Tenant Grievances</h1>
                <p style="color: var(--slate-600); font-size: 0.95rem;">Monitor unresolved maintenance requests and oversee manager resolution times.</p>
            </div>
        </div>

        <?php if (!empty($msgSuccess)): ?>
            <div class="flash-alert flash-success" style="border-radius: var(--radius-md); margin-bottom: 20px;">
                ✓ <?= e($msgSuccess) ?>
            </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Ticket ID</th>
                        <th>Tenant</th>
                        <th>PG Property</th>
                        <th>Responsible Manager</th>
                        <th>Subject & Issue</th>
                        <th>Date Lodged</th>
                        <th>Status</th>
                        <th>Admin Override</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($complaints as $c): ?>
                        <tr>
                            <td>#<?= (int)$c['complaint_id'] ?></td>
                            <td>
                                <strong><?= e($c['tenant_name']) ?></strong><br>
                                <small style="color: var(--slate-500);"><?= e($c['tenant_phone']) ?></small>
                            </td>
                            <td><?= e($c['pg_name']) ?></td>
                            <td><?= e($c['manager_name']) ?></td>
                            <td>
                                <strong><?= e($c['subject']) ?></strong><br>
                                <small style="color: var(--slate-600);"><?= e($c['description']) ?></small>
                            </td>
                            <td><?= formatDate($c['created_at']) ?></td>
                            <td>
                                <span class="badge" style="background: <?= $c['status'] === 'Resolved' ? '#dcfce7' : ($c['status'] === 'In Progress' ? '#fef3c7' : '#fee2e2') ?>; color: <?= $c['status'] === 'Resolved' ? '#15803d' : ($c['status'] === 'In Progress' ? '#b45309' : '#b91c1c') ?>;">
                                    <?= e($c['status']) ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" action="complaints.php" style="display: flex; gap: 4px;">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="complaint_id" value="<?= (int)$c['complaint_id'] ?>">
                                    <select name="status" style="font-size: 0.78rem; padding: 4px;">
                                        <option value="Open" <?= $c['status'] === 'Open' ? 'selected' : '' ?>>Open</option>
                                        <option value="In Progress" <?= $c['status'] === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                                        <option value="Resolved" <?= $c['status'] === 'Resolved' ? 'selected' : '' ?>>Resolved</option>
                                        <option value="Closed" <?= $c['status'] === 'Closed' ? 'selected' : '' ?>>Closed</option>
                                    </select>
                                    <button type="submit" class="btn btn-primary-sm" style="font-size: 0.75rem;">Set</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
