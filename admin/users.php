<?php
/**
 * Ahmedabad PG Manager — Admin User Management
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin', '../login.php');

$action = $_GET['action'] ?? 'list';
$userId = (int)($_GET['id'] ?? 0);
$msgSuccess = '';
$msgError = '';

// Toggle Status (Activate / Deactivate)
if ($action === 'toggle_status' && $userId > 0) {
    if ($userId === (int)$_SESSION['user_id']) {
        $_SESSION['flash_error'] = "You cannot deactivate your own administrative account.";
    } else {
        $stmt = $pdo->prepare("SELECT status FROM users WHERE user_id = ?");
        $stmt->execute([$userId]);
        $curr = $stmt->fetch();
        if ($curr) {
            $newStatus = $curr['status'] === 'active' ? 'inactive' : 'active';
            $upd = $pdo->prepare("UPDATE users SET status = ? WHERE user_id = ?");
            $upd->execute([$newStatus, $userId]);
            $_SESSION['flash_success'] = "User #$userId status changed to '$newStatus'.";
        }
    }
    header("Location: users.php");
    exit;
}

// Handle Add / Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['form_action'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role = $_POST['role'] ?? 'tenant';
    $status = $_POST['status'] ?? 'active';
    $profilePhoto = trim($_POST['profile_photo'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($name) || empty($email)) {
        $msgError = "Name and email are mandatory.";
    } else {
        if ($postAction === 'create') {
            if (empty($password)) {
                $msgError = "Password is required for new accounts.";
            } else {
                $chk = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
                $chk->execute([$email]);
                if ($chk->fetch()) {
                    $msgError = "An account with this email already exists.";
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $ins = $pdo->prepare("INSERT INTO users (name, email, password, phone, role, status, profile_photo, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
                    $ins->execute([$name, $email, $hash, $phone, $role, $status, $profilePhoto]);
                    $_SESSION['flash_success'] = "User '$name' created successfully!";
                    header("Location: users.php");
                    exit;
                }
            }
        } elseif ($postAction === 'update') {
            $targetId = (int)($_POST['user_id'] ?? 0);
            if (!empty($password)) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $upd = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ?, role = ?, status = ?, profile_photo = ?, password = ? WHERE user_id = ?");
                $upd->execute([$name, $email, $phone, $role, $status, $profilePhoto, $hash, $targetId]);
            } else {
                $upd = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ?, role = ?, status = ?, profile_photo = ? WHERE user_id = ?");
                $upd->execute([$name, $email, $phone, $role, $status, $profilePhoto, $targetId]);
            }
            $_SESSION['flash_success'] = "User details updated successfully!";
            header("Location: users.php");
            exit;
        }
    }
}

// Fetch single user for edit
$editUser = null;
if ($action === 'edit' && $userId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([$userId]);
    $editUser = $stmt->fetch();
}

// Fetch all users
$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();

$pageTitle = "User Management";
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <?php $activeNav = 'users'; require_once __DIR__ . '/../includes/sidebar-admin.php'; ?>

    <!-- Main Content -->
    <main class="dashboard-main">
        <div class="dash-header">
            <div>
                <h1>User Accounts & Access Roles</h1>
                <p style="color: var(--slate-600); font-size: 0.95rem;">Manage administrators, PG property managers, and tenant records.</p>
            </div>
            <?php if ($action === 'list'): ?>
                <a href="users.php?action=new" class="btn btn-primary-sm">+ Add New User</a>
            <?php else: ?>
                <a href="users.php" class="btn btn-outline-sm">&larr; Back to Users</a>
            <?php endif; ?>
        </div>

        <?php if (!empty($msgError)): ?>
            <div class="flash-alert flash-error" style="border-radius: var(--radius-md); margin-bottom: 20px;">
                <?= e($msgError) ?>
            </div>
        <?php endif; ?>

        <?php if ($action === 'new' || $action === 'edit'): ?>
            <div style="background: var(--white); padding: 30px; border-radius: var(--radius-lg); border: 1px solid var(--slate-200); box-shadow: var(--shadow-sm); max-width: 700px; margin-bottom: 30px;">
                <h3 style="font-size: 1.3rem; font-weight: 800; color: var(--dark); margin-bottom: 20px;">
                    <?= $action === 'edit' ? 'Edit User Account' : 'Register New User' ?>
                </h3>

                <form method="POST" action="users.php">
                    <input type="hidden" name="form_action" value="<?= $action === 'edit' ? 'update' : 'create' ?>">
                    <?php if ($action === 'edit'): ?>
                        <input type="hidden" name="user_id" value="<?= (int)$editUser['user_id'] ?>">
                    <?php endif; ?>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                        <div class="form-group">
                            <label for="name">Full Name *</label>
                            <input type="text" name="name" id="name" required value="<?= e($editUser['name'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label for="email">Email Address *</label>
                            <input type="email" name="email" id="email" required value="<?= e($editUser['email'] ?? '') ?>">
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="text" name="phone" id="phone" value="<?= e($editUser['phone'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label for="role">System Role *</label>
                            <select name="role" id="role">
                                <option value="tenant" <?= (isset($editUser['role']) && $editUser['role'] === 'tenant') ? 'selected' : '' ?>>Tenant / Booker</option>
                                <option value="manager" <?= (isset($editUser['role']) && $editUser['role'] === 'manager') ? 'selected' : '' ?>>PG Manager</option>
                                <option value="admin" <?= (isset($editUser['role']) && $editUser['role'] === 'admin') ? 'selected' : '' ?>>Administrator</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="status">Account Status</label>
                            <select name="status" id="status">
                                <option value="active" <?= (isset($editUser['status']) && $editUser['status'] === 'active') ? 'selected' : '' ?>>Active</option>
                                <option value="inactive" <?= (isset($editUser['status']) && $editUser['status'] === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 24px;">
                        <label for="password">Password <?= $action === 'edit' ? '(Leave blank to retain current password)' : '*' ?></label>
                        <input type="password" name="password" id="password" <?= $action === 'new' ? 'required' : '' ?> placeholder="••••••••">
                    </div>

                    <button type="submit" class="btn btn-primary"><?= $action === 'edit' ? 'Update User' : 'Save User' ?></button>
                </form>
            </div>
        <?php endif; ?>

        <!-- Users Table -->
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Registered Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td>#<?= (int)$u['user_id'] ?></td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <img src="<?= e(getUserAvatarUrl($u['profile_photo'] ?? '', $u['name'], $u['role'], '../')) ?>" 
                                         alt="<?= e($u['name']) ?>" 
                                         onerror="this.onerror=null; this.src='<?= e(getInitialsAvatarDataUri($u['name'], $u['role'])) ?>';"
                                         style="width: 34px; height: 34px; border-radius: 50%; object-fit: cover; border: 1.5px solid var(--slate-300);">
                                    <strong><?= e($u['name']) ?></strong>
                                </div>
                            </td>
                            <td><?= e($u['email']) ?></td>
                            <td><?= e($u['phone'] ?? '—') ?></td>
                            <td>
                                <span class="badge" style="background: <?= $u['role'] === 'admin' ? '#f3e8ff' : ($u['role'] === 'manager' ? '#e0e7ff' : '#dbeafe') ?>; color: <?= $u['role'] === 'admin' ? '#7e22ce' : ($u['role'] === 'manager' ? '#4338ca' : '#1d4ed8') ?>;">
                                    <?= ucfirst(e($u['role'])) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-<?= $u['status'] === 'active' ? 'approved' : 'rejected' ?>">
                                    <?= ucfirst(e($u['status'])) ?>
                                </span>
                            </td>
                            <td><?= formatDate($u['created_at']) ?></td>
                            <td>
                                <div style="display: flex; gap: 6px; align-items: center;">
                                    <a href="../profile.php?id=<?= (int)$u['user_id'] ?>" class="btn btn-outline-sm" style="font-size: 0.72rem; padding: 4px 8px;" title="View User Profile (Admin Oversight)">👤 Profile</a>
                                    <a href="users.php?action=edit&id=<?= (int)$u['user_id'] ?>" class="btn btn-outline-sm" style="font-size: 0.72rem; padding: 4px 8px;">Edit</a>
                                    <a href="users.php?action=toggle_status&id=<?= (int)$u['user_id'] ?>" class="btn btn-outline-sm" style="font-size: 0.72rem; padding: 4px 8px;">
                                        <?= $u['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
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
