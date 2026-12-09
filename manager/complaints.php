<?php
/**
 * Ahmedabad PG Manager — Manager Grievance Resolution Desk
 * Resolves complaints submitted by tenants residing in manager's properties
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('manager', '../login.php');

$managerId = (int)$_SESSION['user_id'];
$msgSuccess = '';
$msgError = '';

// Handle Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $complaintId = (int)($_POST['complaint_id'] ?? 0);
    $newStatus = $_POST['status'] ?? 'Open';

    // Verify complaint belongs to manager's PG
    $stmt = $pdo->prepare("
        SELECT c.complaint_id 
        FROM complaints c
        JOIN pg_properties p ON c.pg_id = p.pg_id
        WHERE c.complaint_id = ? AND p.manager_id = ?
    ");
    $stmt->execute([$complaintId, $managerId]);
    if ($stmt->fetch()) {
        $resolvedAt = ($newStatus === 'Resolved' || $newStatus === 'Closed') ? date('Y-m-d H:i:s') : null;
        $upd = $pdo->prepare("UPDATE complaints SET status = ?, resolved_at = ? WHERE complaint_id = ?");
        $upd->execute([$newStatus, $resolvedAt, $complaintId]);
        $msgSuccess = "Ticket #$complaintId updated to '$newStatus'.";
    } else {
        $msgError = "Unauthorized complaint record.";
    }
}

// Fetch complaints
$stmt = $pdo->prepare("
    SELECT c.*, u.name as tenant_name, u.phone as tenant_phone, p.pg_name
    FROM complaints c
    JOIN users u ON c.tenant_id = u.user_id
    JOIN pg_properties p ON c.pg_id = p.pg_id
    WHERE p.manager_id = ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$managerId]);
$complaints = $stmt->fetchAll();

$pageTitle = "Grievance Desk";
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <?php $activeNav = 'complaints'; require_once __DIR__ . '/../includes/sidebar-manager.php'; ?>

    <!-- Main Content -->
    <main class="dashboard-main">
        <div class="dash-header">
            <div>
                <h1>Tenant Grievance Desk</h1>
                <p style="color: var(--slate-600); font-size: 0.95rem;">Track maintenance requests, room repairs, and food quality tickets.</p>
            </div>
        </div>

        <?php if (!empty($msgSuccess)): ?>
            <div class="flash-alert flash-success" style="border-radius: var(--radius-md); margin-bottom: 20px;">
                ✓ <?= e($msgSuccess) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($msgError)): ?>
            <div class="flash-alert flash-error" style="border-radius: var(--radius-md); margin-bottom: 20px;">
                ⚠️ <?= e($msgError) ?>
            </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Ticket ID</th>
                        <th>Tenant</th>
                        <th>PG Property</th>
                        <th>Subject & Issue</th>
                        <th>Date Lodged</th>
                        <th>Current Status</th>
                        <th>Update Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($complaints)): ?>
                        <?php foreach ($complaints as $c): ?>
                            <tr>
                                <td>#<?= (int)$c['complaint_id'] ?></td>
                                <td>
                                    <strong><?= e($c['tenant_name']) ?></strong><br>
                                    <small style="color: var(--slate-500);"><?= e($c['tenant_phone'] ?? '—') ?></small>
                                </td>
                                <td><?= e($c['pg_name']) ?></td>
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
                                    <form method="POST" action="complaints.php" style="display: flex; gap: 6px;">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="complaint_id" value="<?= (int)$c['complaint_id'] ?>">
                                        <select name="status" style="font-size: 0.8rem; padding: 4px 6px;">
                                            <option value="Open" <?= $c['status'] === 'Open' ? 'selected' : '' ?>>Open</option>
                                            <option value="In Progress" <?= $c['status'] === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                                            <option value="Resolved" <?= $c['status'] === 'Resolved' ? 'selected' : '' ?>>Resolved</option>
                                            <option value="Closed" <?= $c['status'] === 'Closed' ? 'selected' : '' ?>>Closed</option>
                                        </select>
                                        <button type="submit" class="btn btn-primary-sm" style="font-size: 0.75rem;">Save</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 40px; color: var(--slate-500);">
                                No complaints logged for your properties.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
