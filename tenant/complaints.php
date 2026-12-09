<?php
/**
 * Ahmedabad PG Manager — Tenant Complaints & Helpdesk
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('tenant', '../login.php');

$tenantId = (int)$_SESSION['user_id'];
$msgSuccess = '';
$msgError = '';

// Handle New Complaint Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'new_complaint') {
    $pgId = (int)($_POST['pg_id'] ?? 0);
    $subject = trim($_POST['subject'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (!$pgId || empty($subject) || empty($description)) {
        $msgError = "Please select the PG property and describe your grievance.";
    } else {
        try {
            $ins = $pdo->prepare("
                INSERT INTO complaints (tenant_id, pg_id, subject, description, status, created_at)
                VALUES (?, ?, ?, ?, 'Open', NOW())
            ");
            $ins->execute([$tenantId, $pgId, $subject, $description]);
            $msgSuccess = "Complaint ticket submitted successfully! The manager will be alerted.";
        } catch (Exception $e) {
            $msgError = "Failed to submit ticket: " . $e->getMessage();
        }
    }
}

// Fetch PGs where tenant has active or approved bookings
$pgStmt = $pdo->prepare("
    SELECT DISTINCT p.pg_id, p.pg_name
    FROM pg_properties p
    JOIN rooms r ON p.pg_id = r.pg_id
    JOIN beds b ON r.room_id = b.room_id
    JOIN bookings bk ON b.bed_id = bk.bed_id
    WHERE bk.tenant_id = ?
");
$pgStmt->execute([$tenantId]);
$tenantPGs = $pgStmt->fetchAll();

// If tenant doesn't have an approved booking, allow choosing from all active PGs so they can still inquire
if (empty($tenantPGs)) {
    $allPGsStmt = $pdo->query("SELECT pg_id, pg_name FROM pg_properties WHERE status = 'active'");
    $tenantPGs = $allPGsStmt->fetchAll();
}

// Fetch all complaints submitted by this tenant
$compStmt = $pdo->prepare("
    SELECT c.*, p.pg_name, p.contact_number
    FROM complaints c
    JOIN pg_properties p ON c.pg_id = p.pg_id
    WHERE c.tenant_id = ?
    ORDER BY c.created_at DESC
");
$compStmt->execute([$tenantId]);
$complaints = $compStmt->fetchAll();

$pageTitle = "Grievances & Helpdesk";
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <?php $activeNav = 'complaints'; require_once __DIR__ . '/../includes/sidebar-tenant.php'; ?>

    <!-- Main Content -->
    <main class="dashboard-main">
        <div class="dash-header">
            <div>
                <h1>Complaints & Maintenance Tickets</h1>
                <p style="color: var(--slate-600); font-size: 0.95rem;">Lodge issues regarding Wi-Fi, food quality, plumbing, air conditioning, or housekeeping.</p>
            </div>
        </div>

        <?php if (!empty($msgSuccess)): ?>
            <div class="flash-alert flash-success" style="border-radius: var(--radius-md); margin-bottom: 24px;">
                <?= e($msgSuccess) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($msgError)): ?>
            <div class="flash-alert flash-error" style="border-radius: var(--radius-md); margin-bottom: 24px;">
                <?= e($msgError) ?>
            </div>
        <?php endif; ?>

        <!-- Submit Grievance Form -->
        <div style="background: var(--white); padding: 28px; border-radius: var(--radius-lg); border: 1px solid var(--slate-200); box-shadow: var(--shadow-sm); margin-bottom: 30px;">
            <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--dark); margin-bottom: 16px;">Submit a New Maintenance Ticket</h3>

            <form method="POST" action="complaints.php">
                <input type="hidden" name="action" value="new_complaint">

                <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 16px; margin-bottom: 16px;">
                    <div class="form-group">
                        <label for="pg_id">PG Establishment *</label>
                        <select name="pg_id" id="pg_id" required>
                            <?php foreach ($tenantPGs as $tpg): ?>
                                <option value="<?= (int)$tpg['pg_id'] ?>"><?= e($tpg['pg_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="subject">Issue Subject *</label>
                        <input type="text" name="subject" id="subject" required placeholder="e.g. Wi-Fi speed, AC servicing, Food feedback">
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label for="description">Detailed Description *</label>
                    <textarea name="description" id="description" rows="3" required placeholder="Please provide specific details such as room number or timing..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Submit Grievance</button>
            </form>
        </div>

        <!-- Complaints History -->
        <div style="background: var(--white); padding: 24px; border-radius: var(--radius-lg); border: 1px solid var(--slate-200); box-shadow: var(--shadow-sm);">
            <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--dark); margin-bottom: 16px;">My Submitted Tickets</h3>

            <div class="table-responsive" style="margin-bottom: 0;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Ticket ID</th>
                            <th>PG Property</th>
                            <th>Subject</th>
                            <th>Description</th>
                            <th>Date Lodged</th>
                            <th>Status</th>
                            <th>Date Resolved</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($complaints)): ?>
                            <?php foreach ($complaints as $c): ?>
                                <tr>
                                    <td>#<?= (int)$c['complaint_id'] ?></td>
                                    <td><strong><?= e($c['pg_name']) ?></strong></td>
                                    <td><?= e($c['subject']) ?></td>
                                    <td><small><?= e($c['description']) ?></small></td>
                                    <td><?= formatDate($c['created_at']) ?></td>
                                    <td>
                                        <span class="badge" style="background: <?= $c['status'] === 'Resolved' ? '#dcfce7' : ($c['status'] === 'In Progress' ? '#fef3c7' : '#fee2e2') ?>; color: <?= $c['status'] === 'Resolved' ? '#15803d' : ($c['status'] === 'In Progress' ? '#b45309' : '#b91c1c') ?>;">
                                            <?= e($c['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= formatDate($c['resolved_at']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 40px; color: var(--slate-500);">
                                    No complaints recorded. Everything is smooth!
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
