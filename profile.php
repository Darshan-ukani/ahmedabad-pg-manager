<?php
/**
 * Ahmedabad PG Manager — Role-Based User Profile Access System
 * 
 * Strict 3-Role Access Policy:
 * 1. Admin: Can view any user's profile (PG Managers and Tenants). Admin does not need a separate profile.
 * 2. PG Manager: Can view ONLY the profiles of Tenants/Bookers who have booked a room or bed in their PG.
 *    They cannot view bookers of other PG Managers.
 *    Access Control Rule: PG Manager profile access must be based on actual bookings.
 * 3. Tenant/Booker: Can view and manage their own profile.
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin('login.php');

$currentUserId = (int)$_SESSION['user_id'];
$currentUserRole = $_SESSION['user_role'] ?? 'tenant';
$currentUserName = $_SESSION['user_name'] ?? 'User';

// Determine requested target user ID
$targetId = isset($_GET['id']) ? (int)$_GET['id'] : $currentUserId;

// If Admin accesses without an ID or accesses their own ID, target is admin self
$isAdminSelf = ($currentUserRole === 'admin' && ($targetId === $currentUserId || !isset($_GET['id'])));

$accessGranted = false;
$denialReason = '';
$managerBookingsForTenant = [];
$targetUser = null;
$msgSuccess = '';
$msgError = '';

// Handle Tenant updating their own profile
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $currentUserRole === 'tenant' && $targetId === $currentUserId) {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $profilePhoto = trim($_POST['profile_photo'] ?? '');
    $collegeWorkplace = trim($_POST['college_workplace'] ?? '');
    $emergencyContact = trim($_POST['emergency_contact'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';

    // Handle local storage image file upload
    if (isset($_FILES['profile_photo_file']) && $_FILES['profile_photo_file']['error'] === UPLOAD_ERR_OK) {
        $fileTmp = $_FILES['profile_photo_file']['tmp_name'];
        $fileName = $_FILES['profile_photo_file']['name'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'svg'];
        if (in_array($ext, $allowed)) {
            $uploadDir = __DIR__ . '/uploads/profiles/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $newFileName = 'avatar_' . $currentUserId . '_' . time() . '.' . $ext;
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
                $upd->execute([$name, $phone, $profilePhoto, $hashed, $currentUserId]);
            } else {
                $upd = $pdo->prepare("UPDATE users SET name = ?, phone = ?, profile_photo = ? WHERE user_id = ?");
                $upd->execute([$name, $phone, $profilePhoto, $currentUserId]);
            }
            $_SESSION['user_name'] = $name;
            $msgSuccess = "Your profile information was updated successfully!";
        } catch (Exception $e) {
            $msgError = "Profile update failed: " . $e->getMessage();
        }
    }
}

// -------------------------------------------------------------------------
// ACCESS CONTROL ENFORCEMENT
// -------------------------------------------------------------------------
if ($currentUserRole === 'admin') {
    // Role 1: Admin can view ANY user's profile
    $accessGranted = true;
} elseif ($currentUserRole === 'manager') {
    // Role 2: PG Manager can view ONLY Tenants who have booked a room or bed in their PG
    if ($targetId === $currentUserId) {
        // Manager viewing their own account summary
        $accessGranted = true;
    } else {
        // Verify actual booking linkage:
        // Must have at least 1 booking record in any PG owned by this manager
        $verifyStmt = $pdo->prepare("
            SELECT bk.booking_id, bk.status AS booking_status, bk.check_in_date, bk.check_out_date, bk.rent_amount,
                   p.pg_id, p.pg_name, p.area, p.address,
                   r.room_number, r.room_type,
                   b.bed_number
            FROM bookings bk
            JOIN beds b ON bk.bed_id = b.bed_id
            JOIN rooms r ON b.room_id = r.room_id
            JOIN pg_properties p ON r.pg_id = p.pg_id
            WHERE p.manager_id = ? AND bk.tenant_id = ?
            ORDER BY bk.booking_id DESC
        ");
        $verifyStmt->execute([$currentUserId, $targetId]);
        $managerBookingsForTenant = $verifyStmt->fetchAll();

        if (!empty($managerBookingsForTenant)) {
            $accessGranted = true;
        } else {
            $accessGranted = false;
            $denialReason = "Access Denied: PG Manager profile access must be based on actual bookings. This tenant has not booked a room or bed in any of your PG properties. You cannot view bookers of other PG Managers.";
        }
    }
} elseif ($currentUserRole === 'tenant') {
    // Role 3: Tenant can view and manage ONLY their own profile
    if ($targetId === $currentUserId) {
        $accessGranted = true;
    } else {
        $accessGranted = false;
        $denialReason = "Access Denied: As a Tenant/Booker, you are strictly restricted to viewing and managing your own profile. You cannot view other users' profiles.";
    }
}

// If access granted and not admin-self mode, fetch target user details
if ($accessGranted && !$isAdminSelf) {
    $uStmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $uStmt->execute([$targetId]);
    $targetUser = $uStmt->fetch();

    if (!$targetUser) {
        $accessGranted = false;
        $denialReason = "User not found in system.";
    }
}

$pageTitle = $accessGranted ? "User Profile - " . ($targetUser['name'] ?? 'Admin') : "Access Denied";
$basePath = '';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="max-width: 960px; padding: 40px 20px;">

    <!-- Breadcrumb & Return Navigation -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 12px;">
        <div style="display: flex; align-items: center; gap: 8px; font-size: 0.85rem; color: var(--slate-500);">
            <a href="index.php" style="color: var(--slate-600); text-decoration: none;">Home</a>
            <span>&rsaquo;</span>
            <?php if ($currentUserRole === 'admin'): ?>
                <a href="admin/users.php" style="color: var(--slate-600); text-decoration: none;">Users Directory</a>
            <?php elseif ($currentUserRole === 'manager'): ?>
                <a href="manager/tenants.php" style="color: var(--slate-600); text-decoration: none;">My Tenants</a>
            <?php else: ?>
                <a href="tenant/dashboard.php" style="color: var(--slate-600); text-decoration: none;">Tenant Portal</a>
            <?php endif; ?>
            <span>&rsaquo;</span>
            <span style="color: var(--dark); font-weight: 700;">Role-Based Profile</span>
        </div>

        <div style="display: flex; gap: 8px;">
            <?php if ($currentUserRole === 'admin'): ?>
                <a href="admin/users.php" class="btn btn-outline-sm">&larr; Return to Users Directory</a>
            <?php elseif ($currentUserRole === 'manager'): ?>
                <a href="manager/tenants.php" class="btn btn-outline-sm">&larr; Return to My Tenants</a>
            <?php else: ?>
                <a href="tenant/dashboard.php" class="btn btn-outline-sm">&larr; Return to Dashboard</a>
            <?php endif; ?>
        </div>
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

    <!-- ===================================================================== -->
    <!-- CASE A: ACCESS DENIED (HTTP 403 Forbidden)                            -->
    <!-- ===================================================================== -->
    <?php if (!$accessGranted): ?>
        <?php http_response_code(403); ?>
        <div style="background: var(--white); border-radius: var(--radius-xl); border: 2px solid #fecaca; box-shadow: var(--shadow-md); padding: 40px; text-align: center;">
            <div style="width: 72px; height: 72px; background: #fee2e2; color: #dc2626; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2rem; margin: 0 auto 20px;">
                🔒
            </div>

            <span style="display: inline-block; padding: 4px 12px; background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; border-radius: 999px; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 12px;">
                403 Forbidden &bull; Role-Based Access Control
            </span>

            <h1 style="font-size: 1.8rem; font-weight: 800; color: #991b1b; margin-bottom: 12px;">
                Profile Access Restricted
            </h1>

            <p style="color: var(--slate-700); font-size: 1rem; max-width: 620px; margin: 0 auto 24px; line-height: 1.6;">
                <?= e($denialReason) ?>
            </p>

            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: var(--radius-md); padding: 20px; max-width: 620px; margin: 0 auto 30px; text-align: left; font-size: 0.85rem;">
                <strong style="color: var(--dark); display: block; margin-bottom: 8px;">Active Security Policy Rules:</strong>
                <ul style="margin: 0; padding-left: 20px; color: var(--slate-600); line-height: 1.6;">
                    <li><strong>Admin:</strong> Can view any user's profile, including PG Managers and Tenants/Bookers. The Admin does not need a separate profile.</li>
                    <li><strong>PG Manager:</strong> Can view <em>only</em> the profiles of Tenants/Bookers who have booked a room or bed in their PG. They cannot view bookers of other PG Managers.</li>
                    <li><strong>Tenant/Booker:</strong> Can view and manage their own profile.</li>
                </ul>
            </div>

            <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
                <?php if ($currentUserRole === 'manager'): ?>
                    <a href="manager/tenants.php" class="btn btn-primary">View My Valid Tenants</a>
                    <a href="manager/dashboard.php" class="btn btn-outline-sm">Manager Portal</a>
                <?php else: ?>
                    <a href="tenant/profile.php" class="btn btn-primary">Go to My Own Profile</a>
                    <a href="tenant/dashboard.php" class="btn btn-outline-sm">Tenant Portal</a>
                <?php endif; ?>
            </div>
        </div>

    <!-- ===================================================================== -->
    <!-- CASE B: ADMIN DOES NOT NEED A SEPARATE PROFILE                        -->
    <!-- ===================================================================== -->
    <?php elseif ($isAdminSelf): ?>
        <div style="background: var(--white); border-radius: var(--radius-xl); border: 1px solid var(--slate-200); box-shadow: var(--shadow-sm); padding: 36px;">
            <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 24px;">
                <div style="width: 60px; height: 60px; background: #faf5ff; border: 2px solid #c084fc; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 1.8rem;">
                    👑
                </div>
                <div>
                    <span style="font-size: 0.75rem; font-weight: 800; color: #7e22ce; text-transform: uppercase; letter-spacing: 0.05em;">System Oversight Account</span>
                    <h1 style="font-size: 1.6rem; font-weight: 800; color: var(--dark); margin: 2px 0 4px;">
                        <?= e($currentUserName) ?> (Super Administrator)
                    </h1>
                    <p style="color: var(--slate-600); font-size: 0.85rem; margin: 0;">
                        Role Rule: <strong>The Admin does not need a separate profile.</strong> As Administrator, you hold unrestricted oversight to audit and inspect any PG Manager or Tenant profile across Ahmedabad.
                    </p>
                </div>
            </div>

            <!-- Quick Profile Inspector for Admins -->
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: var(--radius-lg); padding: 24px; margin-bottom: 28px;">
                <h3 style="font-size: 1.1rem; font-weight: 800; color: var(--dark); margin-bottom: 8px;">
                    Inspect User Profile by ID or Selection
                </h3>
                <p style="font-size: 0.85rem; color: var(--slate-600); margin-bottom: 16px;">
                    Select any PG Manager or Tenant to view their verified contact details, active bookings, property ownership, and compliance history.
                </p>

                <?php
                $allUsersStmt = $pdo->query("SELECT user_id, name, email, role, phone FROM users WHERE role != 'admin' ORDER BY role ASC, name ASC");
                $allUsers = $allUsersStmt->fetchAll();
                ?>

                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 12px;">
                    <?php foreach ($allUsers as $u): ?>
                        <a href="profile.php?id=<?= (int)$u['user_id'] ?>" style="display: block; padding: 14px; background: var(--white); border: 1px solid var(--slate-200); border-radius: var(--radius-md); text-decoration: none; transition: border-color 0.2s;" onmouseover="this.style.borderColor='var(--primary)'" onmouseout="this.style.borderColor='var(--slate-200)'">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                                <strong style="color: var(--dark); font-size: 0.9rem;"><?= e($u['name']) ?></strong>
                                <span style="font-size: 0.7rem; font-weight: 700; padding: 2px 8px; border-radius: 999px; background: <?= $u['role'] === 'manager' ? '#dbeafe; color: #1e40af;' : '#dcfce7; color: #15803d;' ?>">
                                    <?= ucfirst($u['role']) ?>
                                </span>
                            </div>
                            <div style="font-size: 0.78rem; color: var(--slate-500);"><?= e($u['email']) ?></div>
                            <div style="font-size: 0.75rem; color: var(--slate-600); margin-top: 4px;">📞 <?= e($u['phone'] ?? 'No phone') ?></div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div style="display: flex; gap: 12px;">
                <a href="admin/users.php" class="btn btn-primary">Open Full User Management Table</a>
                <a href="admin/dashboard.php" class="btn btn-outline-sm">Admin Analytics Dashboard</a>
            </div>
        </div>

    <!-- ===================================================================== -->
    <!-- CASE C: AUTHORIZED PROFILE VIEW (Admin, PG Manager, or Tenant Self)    -->
    <!-- ===================================================================== -->
    <?php else: ?>
        <?php
        $targetRole = $targetUser['role'];
        $isTenantSelf = ($currentUserRole === 'tenant' && $targetId === $currentUserId);
        $isManagerViewingBookedTenant = ($currentUserRole === 'manager' && $targetRole === 'tenant');
        $isAdminViewing = ($currentUserRole === 'admin');

        // Fetch bookings for this user if they are a tenant
        $tenantBookings = [];
        if ($targetRole === 'tenant') {
            if ($isManagerViewingBookedTenant) {
                // Manager only sees bookings in their own PGs
                $tenantBookings = $managerBookingsForTenant;
            } else {
                // Admin or Tenant self sees all bookings
                $bStmt = $pdo->prepare("
                    SELECT bk.booking_id, bk.status AS booking_status, bk.check_in_date, bk.check_out_date, bk.rent_amount,
                           p.pg_id, p.pg_name, p.area, p.address,
                           r.room_number, r.room_type,
                           b.bed_number
                    FROM bookings bk
                    JOIN beds b ON bk.bed_id = b.bed_id
                    JOIN rooms r ON b.room_id = r.room_id
                    JOIN pg_properties p ON r.pg_id = p.pg_id
                    WHERE bk.tenant_id = ?
                    ORDER BY bk.booking_id DESC
                ");
                $bStmt->execute([$targetId]);
                $tenantBookings = $bStmt->fetchAll();
            }
        }

        // Fetch properties for this user if they are a manager
        $managerProperties = [];
        if ($targetRole === 'manager') {
            $pStmt = $pdo->prepare("SELECT * FROM pg_properties WHERE manager_id = ? ORDER BY pg_name ASC");
            $pStmt->execute([$targetId]);
            $managerProperties = $pStmt->fetchAll();
        }
        ?>

        <!-- Access Verification Banner -->
        <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: var(--radius-lg); padding: 14px 20px; margin-bottom: 24px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span style="color: #16a34a; font-size: 1.2rem;">✓</span>
                <div>
                    <strong style="color: #15803d; font-size: 0.9rem;">
                        <?php if ($isTenantSelf): ?>
                            Self Profile Management (Tenant/Booker)
                        <?php elseif ($isManagerViewingBookedTenant): ?>
                            Verified Resident Tenant in Your Managed PG
                        <?php elseif ($isAdminViewing): ?>
                            Administrator System Profile Oversight
                        <?php endif; ?>
                    </strong>
                    <div style="font-size: 0.78rem; color: #166534;">
                        <?php if ($isManagerViewingBookedTenant): ?>
                            Access granted based on actual booking in <?= e($tenantBookings[0]['pg_name'] ?? 'your PG property') ?>.
                        <?php elseif ($isTenantSelf): ?>
                            You have permission to view and edit your personal information.
                        <?php elseif ($isAdminViewing): ?>
                            Admins can view any user's profile across all properties.
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <span style="font-size: 0.75rem; background: #dcfce7; color: #15803d; font-weight: 700; padding: 4px 10px; border-radius: 999px;">
                Security Rule Verified
            </span>
        </div>

        <div class="profile-grid" style="display: grid; grid-template-columns: 320px 1fr; gap: 24px; align-items: start;">
            
            <!-- Left Column: User Summary Card -->
            <div style="background: var(--white); border-radius: var(--radius-xl); border: 1px solid var(--slate-200); box-shadow: var(--shadow-sm); padding: 24px; text-align: center;">
                <img src="<?= e(getUserAvatarUrl($targetUser['profile_photo'] ?? '', $targetUser['name'], $targetRole)) ?>" 
                     alt="<?= e($targetUser['name']) ?>" 
                     onerror="this.onerror=null; this.src='<?= e(getInitialsAvatarDataUri($targetUser['name'], $targetRole)) ?>';"
                     style="width: 110px; height: 110px; border-radius: 50%; object-fit: cover; border: 3px solid var(--primary); margin: 0 auto 16px; box-shadow: var(--shadow-sm); display: block;">
                
                <h2 style="font-size: 1.35rem; font-weight: 800; color: var(--dark); margin: 0 0 4px;">
                    <?= e($targetUser['name']) ?>
                </h2>

                <div style="margin-bottom: 16px;">
                    <span style="display: inline-block; padding: 3px 12px; border-radius: 999px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; background: <?= $targetRole === 'manager' ? '#dbeafe; color: #1e40af;' : ($targetRole === 'admin' ? '#faf5ff; color: #7e22ce;' : '#ecfdf5; color: #047857;') ?>">
                        <?= $targetRole === 'manager' ? 'PG Manager / Owner' : ($targetRole === 'admin' ? 'Administrator' : 'Tenant / Resident') ?>
                    </span>
                    <span style="display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 0.75rem; font-weight: 700; background: #f1f5f9; color: #475569; margin-left: 4px;">
                        User #<?= (int)$targetUser['user_id'] ?>
                    </span>
                </div>

                <div style="text-align: left; border-top: 1px solid var(--slate-200); padding-top: 16px; font-size: 0.85rem; color: var(--slate-700);">
                    <div style="margin-bottom: 10px;">
                        <span style="color: var(--slate-400); display: block; font-size: 0.72rem; text-transform: uppercase; font-weight: 700;">Email Address</span>
                        <strong><?= e($targetUser['email']) ?></strong>
                    </div>
                    <div style="margin-bottom: 10px;">
                        <span style="color: var(--slate-400); display: block; font-size: 0.72rem; text-transform: uppercase; font-weight: 700;">Mobile Phone</span>
                        <strong><?= e($targetUser['phone'] ?? 'Not provided') ?></strong>
                    </div>
                    <div style="margin-bottom: 10px;">
                        <span style="color: var(--slate-400); display: block; font-size: 0.72rem; text-transform: uppercase; font-weight: 700;">Account Status</span>
                        <span style="color: <?= $targetUser['status'] === 'active' ? '#16a34a' : '#dc2626' ?>; font-weight: 700;">
                            ● <?= ucfirst($targetUser['status']) ?>
                        </span>
                    </div>
                    <div>
                        <span style="color: var(--slate-400); display: block; font-size: 0.72rem; text-transform: uppercase; font-weight: 700;">Registered Since</span>
                        <span><?= formatDate($targetUser['created_at']) ?></span>
                    </div>
                </div>

                <?php if ($isTenantSelf): ?>
                    <div style="margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--slate-200);">
                        <a href="tenant/download-stay-summary.php" target="_blank" class="btn btn-outline-sm" style="width: 100%; justify-content: center;">
                            📄 Download PDF Stay Summary
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right Column: Details & Edit Form / Bookings -->
            <div>
                <?php if ($isTenantSelf): ?>
                    <!-- EDIT FORM FOR TENANT SELF -->
                    <div style="background: var(--white); border-radius: var(--radius-xl); border: 1px solid var(--slate-200); box-shadow: var(--shadow-sm); padding: 28px; margin-bottom: 24px;">
                        <h3 style="font-size: 1.2rem; font-weight: 800; color: var(--dark); margin-bottom: 6px;">
                            Edit My Profile &amp; Contact Details
                        </h3>
                        <p style="font-size: 0.85rem; color: var(--slate-600); margin-bottom: 20px;">
                            Update your personal contact details, emergency phone number, and password.
                        </p>

                        <form method="POST" action="profile.php" enctype="multipart/form-data">
                            <div class="form-group" style="margin-bottom: 16px;">
                                <label for="name">Full Name *</label>
                                <input type="text" name="name" id="name" required value="<?= e($targetUser['name']) ?>">
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                                <div class="form-group">
                                    <label for="email">Email Address (Read-only)</label>
                                    <input type="email" disabled value="<?= e($targetUser['email']) ?>" style="background: var(--slate-100); color: var(--slate-500);">
                                </div>
                                <div class="form-group">
                                    <label for="phone">Phone / WhatsApp Number *</label>
                                    <input type="text" name="phone" id="phone" required value="<?= e($targetUser['phone'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="form-group" style="margin-bottom: 16px;">
                                <label for="profile_photo_file">Upload Profile Photo (From Computer / Phone Local Storage)</label>
                                <input type="file" name="profile_photo_file" id="profile_photo_file" accept="image/*" style="width: 100%; font-size: 0.85rem; padding: 8px; border: 1px solid var(--slate-300); border-radius: var(--radius-sm); background: var(--slate-50);">
                                <input type="hidden" name="profile_photo" value="<?= e($targetUser['profile_photo'] ?? '') ?>">
                                <span style="font-size: 0.75rem; color: var(--slate-500); margin-top: 4px; display: block;">Supports JPG, PNG, WebP image files from your local storage.</span>
                            </div>

                            <div class="form-group" style="margin-bottom: 24px;">
                                <label for="new_password">Change Password (leave blank to keep current)</label>
                                <input type="password" name="new_password" id="new_password" placeholder="••••••••">
                            </div>

                            <button type="submit" class="btn btn-primary">Save Profile Updates</button>
                        </form>
                    </div>
                <?php endif; ?>

                <!-- DISPLAY BOOKINGS (For Manager viewing Tenant or Admin viewing Tenant or Tenant viewing self) -->
                <?php if ($targetRole === 'tenant'): ?>
                    <div style="background: var(--white); border-radius: var(--radius-xl); border: 1px solid var(--slate-200); box-shadow: var(--shadow-sm); padding: 28px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 10px;">
                            <div>
                                <h3 style="font-size: 1.2rem; font-weight: 800; color: var(--dark); margin: 0 0 4px;">
                                    <?= $isManagerViewingBookedTenant ? 'Resident Stay in Your Properties' : 'Accommodation Bookings & Stays' ?>
                                </h3>
                                <p style="font-size: 0.85rem; color: var(--slate-600); margin: 0;">
                                    <?= $isManagerViewingBookedTenant ? 'Actual booking records confirming your authorization to access this profile.' : 'Historical and current accommodation records in Ahmedabad.' ?>
                                </p>
                            </div>
                        </div>

                        <?php if (!empty($tenantBookings)): ?>
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>PG Property</th>
                                            <th>Room &amp; Bed</th>
                                            <th>Monthly Rent</th>
                                            <th>Check-In</th>
                                            <th>Booking Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($tenantBookings as $b): ?>
                                            <tr>
                                                <td>
                                                    <strong><?= e($b['pg_name']) ?></strong>
                                                    <div style="font-size: 0.72rem; color: var(--slate-500);"><?= e($b['area']) ?></div>
                                                </td>
                                                <td>
                                                    Room <?= e($b['room_number']) ?> &bull; <?= e($b['bed_number']) ?>
                                                    <div style="font-size: 0.72rem; color: var(--slate-500);"><?= ucfirst(str_replace('_', ' ', $b['room_type'])) ?></div>
                                                </td>
                                                <td><strong><?= formatCurrency($b['rent_amount']) ?></strong></td>
                                                <td><?= formatDate($b['check_in_date']) ?></td>
                                                <td>
                                                    <span style="display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 0.72rem; font-weight: 700; background: <?= $b['booking_status'] === 'approved' ? '#dcfce7; color: #15803d;' : ($b['booking_status'] === 'pending' ? '#fef3c7; color: #b45309;' : '#f1f5f9; color: #475569;') ?>">
                                                        <?= ucfirst($b['booking_status']) ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div style="text-align: center; padding: 30px; color: var(--slate-500); font-size: 0.9rem;">
                                No booking records found for this user.
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- DISPLAY MANAGER PROPERTIES (For Admin viewing PG Manager) -->
                <?php if ($targetRole === 'manager'): ?>
                    <div style="background: var(--white); border-radius: var(--radius-xl); border: 1px solid var(--slate-200); box-shadow: var(--shadow-sm); padding: 28px;">
                        <h3 style="font-size: 1.2rem; font-weight: 800; color: var(--dark); margin-bottom: 6px;">
                            Managed PG Properties in Ahmedabad
                        </h3>
                        <p style="font-size: 0.85rem; color: var(--slate-600); margin-bottom: 16px;">
                            Properties independently administered by this PG manager.
                        </p>

                        <?php if (!empty($managerProperties)): ?>
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>PG Name</th>
                                            <th>Locality / Area</th>
                                            <th>Rent Starting</th>
                                            <th>Contact</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($managerProperties as $p): ?>
                                            <tr>
                                                <td><strong><?= e($p['pg_name']) ?></strong></td>
                                                <td><?= e($p['area']) ?></td>
                                                <td><?= formatCurrency($p['rent_starting']) ?>/mo</td>
                                                <td><?= e($p['contact_number']) ?></td>
                                                <td>
                                                    <span style="font-size: 0.75rem; font-weight: 700; color: <?= $p['status'] === 'active' ? '#16a34a' : '#dc2626' ?>">
                                                        ● <?= ucfirst($p['status']) ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div style="text-align: center; padding: 30px; color: var(--slate-500); font-size: 0.9rem;">
                                No properties registered under this manager yet.
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            </div>
        </div>

    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
