<?php
/**
 * Ahmedabad PG Manager — Administrator Listing Flag Reports & Tenant Grievances
 * Enforcement portal for resident protection, fee transparency, and sanitation audits
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/icons.php';

requireRole('admin', '../login.php');

$msgSuccess = '';
$msgError = '';

// Handle Admin Action (Update Status / Action Taken / Admin Notes)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_report') {
    $reportId = (int)($_POST['report_id'] ?? 0);
    $status = trim($_POST['status'] ?? 'pending_review');
    $actionTaken = trim($_POST['action_taken'] ?? 'none');
    $adminNotes = trim($_POST['admin_notes'] ?? '');

    $validStatuses = ['pending_review', 'investigating', 'resolved', 'dismissed'];
    $validActions = ['none', 'warning_issued', 'verification_revoked', 'listing_suspended'];

    if (!in_array($status, $validStatuses)) $status = 'pending_review';
    if (!in_array($actionTaken, $validActions)) $actionTaken = 'none';

    if ($reportId > 0) {
        try {
            $stmt = $pdo->prepare("
                UPDATE reports 
                SET status = ?, action_taken = ?, admin_notes = ?, updated_at = NOW() 
                WHERE report_id = ?
            ");
            $stmt->execute([$status, $actionTaken, $adminNotes, $reportId]);

            // If action taken is listing_suspended, optionally update pg status to inactive
            if ($actionTaken === 'listing_suspended') {
                $pgFetch = $pdo->prepare("SELECT pg_id FROM reports WHERE report_id = ?");
                $pgFetch->execute([$reportId]);
                $targetPgId = $pgFetch->fetchColumn();
                if ($targetPgId) {
                    $pdo->prepare("UPDATE pg_properties SET status = 'inactive' WHERE pg_id = ?")->execute([$targetPgId]);
                }
            }

            $_SESSION['flash_success'] = "Report #{$reportId} updated successfully with status '{$status}' and action '{$actionTaken}'.";
            header("Location: flags.php" . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
            exit;
        } catch (Exception $e) {
            $msgError = "Failed to update report: " . $e->getMessage();
        }
    }
}

// Filters
$filterStatus = $_GET['status'] ?? 'all';
$filterPriority = $_GET['priority'] ?? 'all';
$searchTerm = trim($_GET['search'] ?? '');

// Counts
$totalCount = (int)$pdo->query("SELECT COUNT(*) FROM reports")->fetchColumn();
$pendingCount = (int)$pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'pending_review'")->fetchColumn();
$urgentCount = (int)$pdo->query("SELECT COUNT(*) FROM reports WHERE priority IN ('urgent', 'high')")->fetchColumn();
$resolvedCount = (int)$pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'resolved'")->fetchColumn();

// Build query
$sql = "
    SELECT r.*, 
           p.pg_name, p.area, p.city, p.rent_starting, p.status as pg_status,
           u.name as manager_name, u.email as manager_email, u.phone as manager_phone
    FROM reports r
    JOIN pg_properties p ON r.pg_id = p.pg_id
    JOIN users u ON p.manager_id = u.user_id
    WHERE 1=1
";
$params = [];

if ($filterStatus !== 'all') {
    $sql .= " AND r.status = ?";
    $params[] = $filterStatus;
}
if ($filterPriority !== 'all') {
    $sql .= " AND r.priority = ?";
    $params[] = $filterPriority;
}
if ($searchTerm !== '') {
    $sql .= " AND (p.pg_name LIKE ? OR r.reporter_name LIKE ? OR r.description LIKE ? OR r.reason_label LIKE ?)";
    $like = '%' . $searchTerm . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= " ORDER BY CASE WHEN r.priority = 'urgent' THEN 1 WHEN r.priority = 'high' THEN 2 WHEN r.priority = 'medium' THEN 3 ELSE 4 END, r.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reportsList = $stmt->fetchAll();

$pageTitle = "Listing Flag Reports & Grievances";
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <?php $activeNav = 'flags'; require_once __DIR__ . '/../includes/sidebar-admin.php'; ?>

    <!-- Main Content -->
    <main class="dashboard-main">
        <!-- Banner Header -->
        <div style="background: linear-gradient(135deg, #0f172a 0%, #4c0519 50%, #0f172a 100%); color: #ffffff; padding: 28px 32px; border-radius: var(--radius-xl); margin-bottom: 28px; box-shadow: var(--shadow-3d); border: 1px solid rgba(244,63,94,0.2);">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                <span style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 8px; background: #e11d48; color: #fff;">
                    <?= get_app_icon('flag', 18) ?>
                </span>
                <span style="font-size: 0.75rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #fda4af;">
                    Ahmedabad Coliving Safety & Quality Board
                </span>
                <span style="background: rgba(255,255,255,0.12); padding: 2px 10px; border-radius: 999px; font-size: 0.72rem; font-weight: 700; border: 1px solid rgba(255,255,255,0.2);">
                    🇮🇳 Ahmedabad Oversight Cell
                </span>
            </div>
            <h1 style="font-size: 2rem; font-weight: 900; color: #ffffff; margin-bottom: 6px; letter-spacing: -0.02em;">
                Listing Flag Reports & Tenant Grievances
            </h1>
            <p style="color: #cbd5e1; font-size: 0.95rem; max-width: 820px; line-height: 1.5;">
                Investigate alerts submitted by residents regarding pricing discrepancies, fake amenities, hygiene hazards, or caretaker misconduct. Take administrative action including issuing warnings, revoking verification, or suspending listings.
            </p>
        </div>

        <?php if (!empty($msgError)): ?>
            <div class="flash-alert flash-error" style="border-radius: var(--radius-md); margin-bottom: 20px;">
                ⚠️ <?= e($msgError) ?>
            </div>
        <?php endif; ?>

        <!-- 4 Metric Cards -->
        <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); margin-bottom: 28px;">
            <div class="stat-card" style="border-left: 4px solid #64748b;">
                <div class="stat-label">Total Reports Logged</div>
                <div class="stat-value"><?= $totalCount ?></div>
                <div style="font-size: 0.75rem; color: var(--slate-500); margin-top: 4px;">Across all Ahmedabad PGs</div>
            </div>
            <div class="stat-card" style="border-left: 4px solid #f59e0b;">
                <div class="stat-label">Pending Review</div>
                <div class="stat-value" style="color: #d97706;"><?= $pendingCount ?></div>
                <div style="font-size: 0.75rem; color: var(--slate-500); margin-top: 4px;">Requires admin assessment</div>
            </div>
            <div class="stat-card" style="border-left: 4px solid #ef4444;">
                <div class="stat-label">Urgent & High Priority</div>
                <div class="stat-value" style="color: #dc2626;"><?= $urgentCount ?></div>
                <div style="font-size: 0.75rem; color: var(--slate-500); margin-top: 4px;">Safety & financial disputes</div>
            </div>
            <div class="stat-card" style="border-left: 4px solid #10b981;">
                <div class="stat-label">Resolved & Actioned</div>
                <div class="stat-value" style="color: #059669;"><?= $resolvedCount ?></div>
                <div style="font-size: 0.75rem; color: var(--slate-500); margin-top: 4px;">Case closed with notes</div>
            </div>
        </div>

        <!-- Filter & Search Toolbar -->
        <div style="background: var(--white); padding: 18px 22px; border-radius: var(--radius-lg); border: 1px solid var(--slate-200); box-shadow: var(--shadow-sm); margin-bottom: 24px;">
            <form method="GET" action="flags.php" style="display: flex; gap: 14px; align-items: flex-end; flex-wrap: wrap;">
                <div style="flex: 2; min-width: 220px;" class="form-group">
                    <label for="search" style="font-size: 0.8rem; font-weight: 700; color: var(--slate-700);">Search Keyword</label>
                    <input type="text" name="search" id="search" value="<?= e($searchTerm) ?>" placeholder="Filter by PG name, reporter, or description..." style="padding: 8px 12px; font-size: 0.88rem;">
                </div>

                <div style="flex: 1; min-width: 150px;" class="form-group">
                    <label for="status" style="font-size: 0.8rem; font-weight: 700; color: var(--slate-700);">Status</label>
                    <select name="status" id="status" style="padding: 8px 12px; font-size: 0.88rem;">
                        <option value="all" <?= $filterStatus === 'all' ? 'selected' : '' ?>>All Statuses</option>
                        <option value="pending_review" <?= $filterStatus === 'pending_review' ? 'selected' : '' ?>>Pending Review</option>
                        <option value="investigating" <?= $filterStatus === 'investigating' ? 'selected' : '' ?>>Investigating</option>
                        <option value="resolved" <?= $filterStatus === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                        <option value="dismissed" <?= $filterStatus === 'dismissed' ? 'selected' : '' ?>>Dismissed</option>
                    </select>
                </div>

                <div style="flex: 1; min-width: 140px;" class="form-group">
                    <label for="priority" style="font-size: 0.8rem; font-weight: 700; color: var(--slate-700);">Priority</label>
                    <select name="priority" id="priority" style="padding: 8px 12px; font-size: 0.88rem;">
                        <option value="all" <?= $filterPriority === 'all' ? 'selected' : '' ?>>All Priorities</option>
                        <option value="urgent" <?= $filterPriority === 'urgent' ? 'selected' : '' ?>>Urgent</option>
                        <option value="high" <?= $filterPriority === 'high' ? 'selected' : '' ?>>High</option>
                        <option value="medium" <?= $filterPriority === 'medium' ? 'selected' : '' ?>>Medium</option>
                        <option value="low" <?= $filterPriority === 'low' ? 'selected' : '' ?>>Low</option>
                    </select>
                </div>

                <div style="display: flex; gap: 8px;">
                    <button type="submit" class="btn btn-primary" style="padding: 8px 18px; font-size: 0.88rem; font-weight: 700;">Filter</button>
                    <a href="flags.php" class="btn btn-outline" style="padding: 8px 14px; font-size: 0.88rem;">Reset</a>
                </div>
            </form>
        </div>

        <!-- Reports Table & Action Modals -->
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 70px;">Ref ID</th>
                        <th>Target PG Property</th>
                        <th>Reporter Info</th>
                        <th>Reason Category</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Action Taken</th>
                        <th>Logged At</th>
                        <th style="text-align: right; width: 140px;">Admin Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($reportsList)): ?>
                        <?php foreach ($reportsList as $r): ?>
                            <?php
                            $prioColor = '#64748b';
                            $prioBg = '#f1f5f9';
                            if ($r['priority'] === 'urgent') { $prioColor = '#b91c1c'; $prioBg = '#fee2e2'; }
                            elseif ($r['priority'] === 'high') { $prioColor = '#c2410c'; $prioBg = '#ffedd5'; }
                            elseif ($r['priority'] === 'medium') { $prioColor = '#b45309'; $prioBg = '#fef3c7'; }
                            elseif ($r['priority'] === 'low') { $prioColor = '#0369a1'; $prioBg = '#e0f2fe'; }

                            $statusBg = '#f1f5f9';
                            $statusColor = '#475569';
                            if ($r['status'] === 'pending_review') { $statusBg = '#fef3c7'; $statusColor = '#92400e'; }
                            elseif ($r['status'] === 'investigating') { $statusBg = '#dbeafe'; $statusColor = '#1e40af'; }
                            elseif ($r['status'] === 'resolved') { $statusBg = '#dcfce7'; $statusColor = '#166534'; }
                            elseif ($r['status'] === 'dismissed') { $statusBg = '#f1f5f9'; $statusColor = '#64748b'; }

                            $actionLabels = [
                                'none' => 'None',
                                'warning_issued' => '⚠️ Warning Issued',
                                'verification_revoked' => '🛡️ Badge Revoked',
                                'listing_suspended' => '🚫 Listing Suspended'
                            ];
                            ?>
                            <tr>
                                <td>
                                    <strong style="font-family: monospace; color: var(--dark);">#<?= (int)$r['report_id'] ?></strong>
                                </td>
                                <td>
                                    <div style="font-weight: 800; color: var(--dark);">
                                        <a href="../pg-details.php?id=<?= (int)$r['pg_id'] ?>" target="_blank" style="color: inherit; text-decoration: none;" title="Open PG listing">
                                            <?= e($r['pg_name']) ?> ↗
                                        </a>
                                    </div>
                                    <div style="font-size: 0.78rem; color: var(--slate-500);">
                                        📍 <?= e($r['area']) ?> &bull; Manager: <?= e($r['manager_name']) ?>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: var(--dark); font-size: 0.88rem;">
                                        <?= e($r['reporter_name']) ?>
                                    </div>
                                    <div style="font-size: 0.75rem; color: var(--slate-500);">
                                        <?= !empty($r['reporter_email']) ? e($r['reporter_email']) : 'No email' ?>
                                        <?= !empty($r['reporter_phone']) ? ' &bull; ' . e($r['reporter_phone']) : '' ?>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: var(--slate-800); font-size: 0.85rem;">
                                        <?= e($r['reason_label']) ?>
                                    </div>
                                    <div style="font-size: 0.75rem; color: var(--slate-600); max-width: 280px; margin-top: 3px; line-height: 1.35;">
                                        <?= e(mb_strimwidth($r['description'], 0, 90, '...')) ?>
                                    </div>
                                </td>
                                <td>
                                    <span style="display: inline-block; padding: 3px 8px; border-radius: 6px; font-size: 0.72rem; font-weight: 800; text-transform: uppercase; background: <?= $prioBg ?>; color: <?= $prioColor ?>;">
                                        <?= e($r['priority']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span style="display: inline-block; padding: 3px 8px; border-radius: 6px; font-size: 0.72rem; font-weight: 800; text-transform: uppercase; background: <?= $statusBg ?>; color: <?= $statusColor ?>;">
                                        <?= str_replace('_', ' ', e($r['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <span style="font-size: 0.8rem; font-weight: 700; color: <?= $r['action_taken'] === 'listing_suspended' ? '#dc2626' : ($r['action_taken'] === 'warning_issued' ? '#d97706' : 'var(--slate-600)') ?>;">
                                        <?= $actionLabels[$r['action_taken']] ?? e($r['action_taken']) ?>
                                    </span>
                                </td>
                                <td style="font-size: 0.78rem; color: var(--slate-500); white-space: nowrap;">
                                    <?= formatDate($r['created_at']) ?>
                                </td>
                                <td style="text-align: right;">
                                    <button type="button" class="btn btn-outline-sm" style="font-size: 0.75rem; font-weight: 700;" onclick="openReportModal(<?= htmlspecialchars(json_encode($r), ENT_QUOTES, 'UTF-8') ?>)">
                                        Review & Enforce
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 40px; color: var(--slate-500);">
                                No listing flag reports matched your current filter.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<!-- Modal for Viewing & Enforcing Report Details -->
<div id="reportActionModal" style="display: none; position: fixed; inset: 0; z-index: 999; background: rgba(15,23,42,0.7); backdrop-filter: blur(4px); align-items: center; justify-content: center; padding: 20px;">
    <div style="background: #ffffff; width: 100%; max-width: 640px; border-radius: 20px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.4); overflow: hidden; border: 1px solid var(--slate-300);">
        <div style="background: #0f172a; color: #ffffff; padding: 18px 24px; display: flex; justify-content: space-between; align-items: center;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <span style="color: #f43f5e;"><?= get_app_icon('flag', 18) ?></span>
                <h3 style="margin: 0; font-size: 1.15rem; font-weight: 800;" id="modalTitle">Review Flag Report</h3>
            </div>
            <button type="button" onclick="closeReportModal()" style="background: transparent; border: none; color: #94a3b8; font-size: 1.3rem; cursor: pointer;">&times;</button>
        </div>

        <form method="POST" action="flags.php" style="padding: 24px;">
            <input type="hidden" name="action" value="update_report">
            <input type="hidden" name="report_id" id="modalReportId" value="0">

            <div style="background: #f8fafc; border: 1px solid var(--slate-200); border-radius: 12px; padding: 14px; margin-bottom: 18px;">
                <div style="font-size: 0.75rem; font-weight: 700; color: var(--slate-500); text-transform: uppercase;">Listing & Reporter</div>
                <div style="font-size: 1.05rem; font-weight: 800; color: var(--dark); margin: 2px 0 6px;" id="modalPgName"></div>
                <div style="font-size: 0.85rem; color: var(--slate-700); margin-bottom: 4px;" id="modalReporter"></div>
                <div style="font-size: 0.82rem; color: #b91c1c; font-weight: 700; margin-top: 6px;" id="modalReasonLabel"></div>
                <div style="font-size: 0.88rem; color: var(--slate-800); margin-top: 6px; padding-top: 6px; border-top: 1px dashed var(--slate-200); line-height: 1.45;" id="modalDescription"></div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 16px;">
                <div class="form-group">
                    <label for="modalStatus" style="font-size: 0.85rem; font-weight: 700;">Resolution Status *</label>
                    <select name="status" id="modalStatus" required style="padding: 9px 12px; font-size: 0.9rem;">
                        <option value="pending_review">Pending Review</option>
                        <option value="investigating">Investigating</option>
                        <option value="resolved">Resolved</option>
                        <option value="dismissed">Dismissed (No Violation)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="modalActionTaken" style="font-size: 0.85rem; font-weight: 700;">Enforcement Action *</label>
                    <select name="action_taken" id="modalActionTaken" required style="padding: 9px 12px; font-size: 0.9rem;">
                        <option value="none">None (Notice Only)</option>
                        <option value="warning_issued">⚠️ Issue Official Warning to Manager</option>
                        <option value="verification_revoked">🛡️ Revoke Verified Badge</option>
                        <option value="listing_suspended">🚫 Suspend Listing on Portal</option>
                    </select>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 20px;">
                <label for="modalAdminNotes" style="font-size: 0.85rem; font-weight: 700;">Admin Internal Notes & Resolution Log</label>
                <textarea name="admin_notes" id="modalAdminNotes" rows="3" placeholder="Enter findings from inquiry with PG caretaker, refunded deposit amounts, or security steps taken..." style="font-size: 0.88rem; padding: 10px;"></textarea>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid var(--slate-200); padding-top: 16px;">
                <button type="button" onclick="closeReportModal()" class="btn btn-outline" style="padding: 9px 18px;">Cancel</button>
                <button type="submit" class="btn btn-primary" style="padding: 9px 24px; font-weight: 700;">Save & Apply Enforcement</button>
            </div>
        </form>
    </div>
</div>

<script>
function openReportModal(data) {
    document.getElementById('modalReportId').value = data.report_id;
    document.getElementById('modalTitle').textContent = 'Review Flag Report #' + data.report_id;
    document.getElementById('modalPgName').textContent = data.pg_name + ' (' + data.area + ')';
    document.getElementById('modalReporter').textContent = 'Reported by: ' + data.reporter_name + (data.reporter_phone ? ' • ' + data.reporter_phone : '');
    document.getElementById('modalReasonLabel').textContent = 'Concern: ' + data.reason_label + ' [' + data.priority.toUpperCase() + ' PRIORITY]';
    document.getElementById('modalDescription').textContent = data.description;
    document.getElementById('modalStatus').value = data.status;
    document.getElementById('modalActionTaken').value = data.action_taken || 'none';
    document.getElementById('modalAdminNotes').value = data.admin_notes || '';

    const modal = document.getElementById('reportActionModal');
    modal.style.display = 'flex';
}

function closeReportModal() {
    document.getElementById('reportActionModal').style.display = 'none';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
