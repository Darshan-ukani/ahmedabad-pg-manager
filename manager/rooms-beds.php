<?php
/**
 * Ahmedabad PG Manager — Room & Bed Management
 * Allows managers to configure rooms and individual beds for their properties
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('manager', '../login.php');

$managerId = (int)$_SESSION['user_id'];
$pgIdFilter = (int)($_GET['pg_id'] ?? 0);

$msgSuccess = '';
$msgError = '';

// Handle Room Addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_room') {
    $pgId = (int)($_POST['pg_id'] ?? 0);
    $roomNumber = trim($_POST['room_number'] ?? '');
    $roomType = $_POST['room_type'] ?? 'double';
    $capacity = (int)($_POST['capacity'] ?? 2);
    $rent = (float)($_POST['rent'] ?? 0);

    // Verify manager ownership
    $v = $pdo->prepare("SELECT pg_id FROM pg_properties WHERE pg_id = ? AND manager_id = ?");
    $v->execute([$pgId, $managerId]);
    if (!$v->fetch()) {
        $msgError = "Unauthorized PG property.";
    } elseif (empty($roomNumber) || $rent <= 0 || $capacity <= 0) {
        $msgError = "Please specify valid room details and rent.";
    } else {
        try {
            $pdo->beginTransaction();

            $ins = $pdo->prepare("INSERT INTO rooms (pg_id, room_number, room_type, capacity, rent, status) VALUES (?, ?, ?, ?, ?, 'active')");
            $ins->execute([$pgId, $roomNumber, $roomType, $capacity, $rent]);
            $newRoomId = $pdo->lastInsertId();

            // Automatically generate beds for this room
            $letters = ['A', 'B', 'C', 'D'];
            for ($i = 0; $i < $capacity; $i++) {
                $bedLabel = "Bed " . $roomNumber . "-" . ($letters[$i] ?? ($i + 1));
                $insBed = $pdo->prepare("INSERT INTO beds (room_id, bed_number, status) VALUES (?, ?, 'available')");
                $insBed->execute([$newRoomId, $bedLabel]);
            }

            $pdo->commit();
            $msgSuccess = "Room $roomNumber added with $capacity individual beds automatically generated!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $msgError = "Failed to add room: " . $e->getMessage();
        }
    }
}

// Handle Bed Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_bed_status') {
    $bedId = (int)($_POST['bed_id'] ?? 0);
    $newStatus = $_POST['bed_status'] ?? 'available';

    // Verify ownership
    $v = $pdo->prepare("
        SELECT b.bed_id 
        FROM beds b 
        JOIN rooms r ON b.room_id = r.room_id 
        JOIN pg_properties p ON r.pg_id = p.pg_id 
        WHERE b.bed_id = ? AND p.manager_id = ?
    ");
    $v->execute([$bedId, $managerId]);
    if ($v->fetch()) {
        $upd = $pdo->prepare("UPDATE beds SET status = ? WHERE bed_id = ?");
        $upd->execute([$newStatus, $bedId]);
        $msgSuccess = "Bed status updated to '$newStatus'.";
    } else {
        $msgError = "Unauthorized bed operation.";
    }
}

// Fetch Manager's PGs
$pgsStmt = $pdo->prepare("SELECT pg_id, pg_name FROM pg_properties WHERE manager_id = ? ORDER BY pg_name");
$pgsStmt->execute([$managerId]);
$myPGs = $pgsStmt->fetchAll();

// Fetch Rooms
$sql = "
    SELECT r.*, p.pg_name,
           (SELECT COUNT(*) FROM beds WHERE room_id = r.room_id) as total_beds,
           (SELECT COUNT(*) FROM beds WHERE room_id = r.room_id AND status = 'available') as available_beds
    FROM rooms r
    JOIN pg_properties p ON r.pg_id = p.pg_id
    WHERE p.manager_id = :mid
";
$params = [':mid' => $managerId];
if ($pgIdFilter > 0) {
    $sql .= " AND r.pg_id = :pgid";
    $params[':pgid'] = $pgIdFilter;
}
$sql .= " ORDER BY p.pg_name, r.room_number";
$roomsStmt = $pdo->prepare($sql);
$roomsStmt->execute($params);
$rooms = $roomsStmt->fetchAll();

$pageTitle = "Manage Rooms & Beds";
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <?php $activeNav = 'rooms-beds'; require_once __DIR__ . '/../includes/sidebar-manager.php'; ?>

    <!-- Main Content -->
    <main class="dashboard-main">
        <div class="dash-header">
            <div>
                <h1>Rooms & Individual Bed Management</h1>
                <p style="color: var(--slate-600); font-size: 0.95rem;">Configure room sharing capacity, monthly bed rent, and status tracking.</p>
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

        <!-- Add Room Form -->
        <?php if (!empty($myPGs)): ?>
            <div style="background: var(--white); padding: 24px; border-radius: var(--radius-lg); border: 1px solid var(--slate-200); box-shadow: var(--shadow-sm); margin-bottom: 30px;">
                <h3 style="font-size: 1.2rem; font-weight: 800; color: var(--dark); margin-bottom: 16px;">Add New Room & Auto-Generate Beds</h3>

                <form method="POST" action="rooms-beds.php" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)) 160px; gap: 14px; align-items: flex-end;">
                    <input type="hidden" name="action" value="add_room">

                    <div class="form-group">
                        <label for="pg_id">PG Property *</label>
                        <select name="pg_id" id="pg_id" required>
                            <?php foreach ($myPGs as $p): ?>
                                <option value="<?= (int)$p['pg_id'] ?>"><?= e($p['pg_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="room_number">Room Number *</label>
                        <input type="text" name="room_number" id="room_number" required placeholder="e.g. 101, 204">
                    </div>

                    <div class="form-group">
                        <label for="room_type">Sharing Layout *</label>
                        <select name="room_type" id="room_type" onchange="document.getElementById('capacity').value = this.value === 'single' ? 1 : (this.value === 'double' ? 2 : (this.value === 'triple' ? 3 : 4));">
                            <option value="single">Single Room</option>
                            <option value="double" selected>Double Sharing</option>
                            <option value="triple">Triple Sharing</option>
                            <option value="four_sharing">Four Sharing</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="capacity">Bed Capacity</label>
                        <input type="number" name="capacity" id="capacity" required min="1" max="6" value="2">
                    </div>

                    <div class="form-group">
                        <label for="rent">Monthly Rent / Bed (₹) *</label>
                        <input type="number" step="100" name="rent" id="rent" required placeholder="e.g. 8500">
                    </div>

                    <div>
                        <button type="submit" class="btn btn-primary" style="width: 100%;">Create Room</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <!-- Rooms and Beds Listing -->
        <div style="display: flex; flex-direction: column; gap: 20px;">
            <?php if (!empty($rooms)): ?>
                <?php foreach ($rooms as $r): ?>
                    <?php
                    $bedQuery = $pdo->prepare("SELECT * FROM beds WHERE room_id = ?");
                    $bedQuery->execute([$r['room_id']]);
                    $beds = $bedQuery->fetchAll();
                    ?>
                    <div style="background: var(--white); border-radius: var(--radius-lg); border: 1px solid var(--slate-200); padding: 20px; box-shadow: var(--shadow-sm);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; flex-wrap: wrap; gap: 10px;">
                            <div>
                                <h3 style="font-size: 1.15rem; font-weight: 800; color: var(--dark);">
                                    Room <?= e($r['room_number']) ?> 
                                    <span style="font-size: 0.85rem; font-weight: 600; color: var(--slate-500); margin-left: 8px;">(<?= e($r['pg_name']) ?>)</span>
                                </h3>
                                <div style="font-size: 0.85rem; color: var(--slate-600); margin-top: 2px;">
                                    Type: <strong style="text-transform: capitalize;"><?= e($r['room_type']) ?></strong> · Capacity: <strong><?= (int)$r['capacity'] ?> Beds</strong> · Rent: <strong style="color: var(--primary);"><?= formatCurrency($r['rent']) ?>/mo</strong>
                                </div>
                            </div>
                            <div>
                                <span class="badge badge-approved"><?= (int)$r['available_beds'] ?> Available</span>
                            </div>
                        </div>

                        <!-- 2D Visual Bed Layout Map for this Room -->
                        <div style="margin-top: 14px; padding: 16px; background: #f8fafc; border-radius: var(--radius-md); border: 1px dashed #cbd5e1;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                                <div style="display: flex; align-items: center; gap: 6px; font-size: 0.82rem; font-weight: 700; color: #334155;">
                                    <span>🗺️ 2D Room Bed Layout Map (Floorplan View)</span>
                                </div>
                                <div style="display: flex; gap: 8px; font-size: 0.72rem; font-weight: 700;">
                                    <span style="color: #059669;">● Available</span>
                                    <span style="color: #e11d48;">● Occupied</span>
                                    <span style="color: #d97706;">● Reserved</span>
                                </div>
                            </div>

                            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 12px;">
                                <?php foreach ($beds as $b): ?>
                                    <?php
                                    $statusColor = $b['status'] === 'available' ? '#10b981' : ($b['status'] === 'occupied' ? '#f43f5e' : '#f59e0b');
                                    $bgColor = $b['status'] === 'available' ? '#ecfdf5' : ($b['status'] === 'occupied' ? '#fff1f2' : '#fffbeb');
                                    $borderColor = $b['status'] === 'available' ? '#a7f3d0' : ($b['status'] === 'occupied' ? '#fecdd3' : '#fde68a');
                                    ?>
                                    <div style="background: <?= $bgColor ?>; border: 2px solid <?= $borderColor ?>; border-radius: 12px; padding: 12px; display: flex; flex-direction: column; justify-content: space-between; gap: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                                        <div style="display: flex; justify-content: space-between; align-items: center;">
                                            <span style="font-weight: 800; font-size: 0.88rem; color: #0f172a;">🛏️ <?= e($b['bed_number']) ?></span>
                                            <span style="font-size: 0.7rem; font-family: monospace; color: #64748b;">ID: #<?= (int)$b['bed_id'] ?></span>
                                        </div>

                                        <!-- 2D Bed Visual Graphic -->
                                        <div style="background: #ffffff; border-radius: 8px; padding: 8px; border: 1px solid <?= $borderColor ?>; text-align: center;">
                                            <div style="display: inline-block; width: 36px; height: 10px; background: <?= $statusColor ?>; border-radius: 4px; margin-bottom: 4px;"></div>
                                            <div style="font-size: 0.75rem; font-weight: 800; text-transform: uppercase; color: <?= $statusColor ?>;">
                                                <?= ucfirst(e($b['status'])) ?>
                                            </div>
                                        </div>

                                        <form method="POST" action="rooms-beds.php" style="margin: 0;">
                                            <input type="hidden" name="action" value="update_bed_status">
                                            <input type="hidden" name="bed_id" value="<?= (int)$b['bed_id'] ?>">
                                            <select name="bed_status" onchange="this.form.submit()" style="width: 100%; padding: 4px 6px; font-size: 0.75rem; font-weight: 600; border-radius: 6px; border: 1px solid #cbd5e1; background: #ffffff;">
                                                <option value="available" <?= $b['status'] === 'available' ? 'selected' : '' ?>>Mark Available</option>
                                                <option value="occupied" <?= $b['status'] === 'occupied' ? 'selected' : '' ?>>Mark Occupied</option>
                                                <option value="reserved" <?= $b['status'] === 'reserved' ? 'selected' : '' ?>>Mark Reserved</option>
                                            </select>
                                        </form>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="background: var(--white); padding: 40px; text-align: center; border-radius: var(--radius-lg); border: 1px solid var(--slate-200); color: var(--slate-500);">
                    No rooms registered yet. Use the form above to add your first room!
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
