<?php
/**
 * Ahmedabad PG Manager — Tenant Profile
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('tenant', '../login.php');

$tenantId = (int)$_SESSION['user_id'];
$msgSuccess = '';
$msgError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $profilePhoto = trim($_POST['profile_photo'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';

    // Handle local storage image file upload
    if (isset($_FILES['profile_photo_file']) && $_FILES['profile_photo_file']['error'] === UPLOAD_ERR_OK) {
        $fileTmp = $_FILES['profile_photo_file']['tmp_name'];
        $fileName = $_FILES['profile_photo_file']['name'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'svg'];
        if (in_array($ext, $allowed)) {
            $uploadDir = __DIR__ . '/../uploads/profiles/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $newFileName = 'avatar_' . $tenantId . '_' . time() . '.' . $ext;
            if (move_uploaded_file($fileTmp, $uploadDir . $newFileName)) {
                $profilePhoto = 'uploads/profiles/' . $newFileName;
            }
        }
    }

    if (empty($name)) {
        $msgError = "Full name cannot be blank.";
    } else {
        try {
            if (!empty($newPassword)) {
                if (strlen($newPassword) < 6) {
                    throw new Exception("New password must be at least 6 characters.");
                }
                $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
                $upd = $pdo->prepare("UPDATE users SET name = ?, phone = ?, profile_photo = ?, password = ? WHERE user_id = ?");
                $upd->execute([$name, $phone, $profilePhoto, $hashed, $tenantId]);
            } else {
                $upd = $pdo->prepare("UPDATE users SET name = ?, phone = ?, profile_photo = ? WHERE user_id = ?");
                $upd->execute([$name, $phone, $profilePhoto, $tenantId]);
            }
            $_SESSION['user_name'] = $name;
            $msgSuccess = "Profile details & avatar updated successfully!";
        } catch (Exception $e) {
            $msgError = "Update failed: " . $e->getMessage();
        }
    }
}

// Fetch current user
$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$tenantId]);
$user = $stmt->fetch();

$pageTitle = "My Profile";
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <?php $activeNav = 'profile'; require_once __DIR__ . '/../includes/sidebar-tenant.php'; ?>

    <!-- Main Content -->
    <main class="dashboard-main">
        <div class="dash-header">
            <div>
                <h1>Manage Profile</h1>
                <p style="color: var(--slate-600); font-size: 0.95rem;">Update your student/professional contact information & photo.</p>
            </div>
            <a href="download-stay-summary.php" target="_blank" class="btn btn-outline-sm">
                📄 Download PDF Stay Summary
            </a>
        </div>

        <?php if (!empty($msgSuccess)): ?>
            <div class="flash-alert flash-success" style="border-radius: var(--radius-md); margin-bottom: 24px;">
                ✓ <?= e($msgSuccess) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($msgError)): ?>
            <div class="flash-alert flash-error" style="border-radius: var(--radius-md); margin-bottom: 24px;">
                ⚠️ <?= e($msgError) ?>
            </div>
        <?php endif; ?>

        <!-- Privacy Assurance Notice -->
        <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: var(--radius-md); padding: 16px; margin-bottom: 24px; display: flex; gap: 12px; align-items: flex-start; max-width: 650px;">
            <div style="font-size: 1.4rem;">🔒</div>
            <div>
                <strong style="color: #1e40af; font-size: 0.95rem;">Confidentiality & Privacy Protection</strong>
                <p style="color: #1e3a8a; font-size: 0.82rem; margin-top: 4px; line-height: 1.4;">
                    Your profile photo and personal contact data are securely protected. They are visible <strong>only to you when logged in</strong>, to the <strong>verified manager/owner of the PG you booked</strong>, and to the <strong>Super Administrator</strong>. Other tenants and unbooked property managers cannot access your profile.
                </p>
            </div>
        </div>

        <div style="background: var(--white); padding: 30px; border-radius: var(--radius-lg); border: 1px solid var(--slate-200); box-shadow: var(--shadow-sm); max-width: 650px;">
            <form method="POST" action="profile.php" enctype="multipart/form-data">
                
                <!-- Avatar Preview & Local Storage Upload -->
                <div style="display: flex; align-items: center; gap: 20px; margin-bottom: 24px; padding-bottom: 20px; border-bottom: 1px solid var(--slate-200);">
                    <img id="avatarPreview" 
                         src="<?= e(getUserAvatarUrl($user['profile_photo'] ?? '', $user['name'], 'tenant', '../')) ?>" 
                         alt="Profile Photo" 
                         onerror="this.onerror=null; this.src='<?= e(getInitialsAvatarDataUri($user['name'], 'tenant')) ?>';"
                         style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 3px solid var(--primary); box-shadow: var(--shadow-sm); background: #ffffff;">
                    <div style="flex: 1;">
                        <label for="profile_photo_file" style="font-size: 0.85rem; font-weight: 700; color: var(--slate-700); margin-bottom: 4px; display: block;">
                            Upload Profile Photo (From Computer / Mobile Local Storage)
                        </label>
                        <input type="file" name="profile_photo_file" id="profile_photo_file" accept="image/*"
                               onchange="if(this.files && this.files[0]) { var r = new FileReader(); r.onload = function(e){ document.getElementById('avatarPreview').src = e.target.result; }; r.readAsDataURL(this.files[0]); }"
                               style="width: 100%; font-size: 0.85rem; padding: 8px; border: 1px solid var(--slate-300); border-radius: var(--radius-sm); background: var(--slate-50);">
                        <input type="hidden" name="profile_photo" value="<?= e($user['profile_photo'] ?? '') ?>">
                        <span style="font-size: 0.75rem; color: var(--slate-500); margin-top: 4px; display: block;">
                            Supports JPG, PNG, WebP image files from your local device storage (Max 5MB).
                        </span>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 16px;">
                    <label for="name">Full Legal Name *</label>
                    <input type="text" name="name" id="name" required value="<?= e($user['name']) ?>">
                </div>

                <div class="form-group" style="margin-bottom: 16px;">
                    <label for="email">Email Address (Read-only)</label>
                    <input type="email" name="email" id="email" disabled value="<?= e($user['email']) ?>" style="background: var(--slate-100); color: var(--slate-600);">
                </div>

                <div class="form-group" style="margin-bottom: 16px;">
                    <label for="phone">Phone / Mobile Number</label>
                    <input type="text" name="phone" id="phone" value="<?= e($user['phone'] ?? '') ?>">
                </div>

                <div class="form-group" style="margin-bottom: 24px;">
                    <label for="new_password">Update Password (Leave blank to keep unchanged)</label>
                    <input type="password" name="new_password" id="new_password" placeholder="New password (optional)">
                </div>

                <button type="submit" class="btn btn-primary">Save Profile Changes</button>
            </form>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
