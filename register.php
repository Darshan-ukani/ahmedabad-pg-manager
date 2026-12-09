<?php
/**
 * Ahmedabad PG Manager — Tenant Registration
 */

// Diagnostic check for XAMPP
if (!file_exists(__DIR__ . '/includes/header.php') || !file_exists(__DIR__ . '/config/database.php')) {
    if (file_exists(__DIR__ . '/ahmedabad-pg-manager/includes/header.php') && file_exists(__DIR__ . '/ahmedabad-pg-manager/config/database.php')) {
        header("Location: ahmedabad-pg-manager/register.php" . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
        exit;
    }
    header("Location: index.php");
    exit;
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    header("Location: tenant/dashboard.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (empty($name) || empty($email) || empty($password)) {
        $error = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please provide a valid email address.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } elseif ($password !== $confirmPassword) {
        $error = "Password confirmation does not match.";
    } else {
        // Check if email already exists
        $chk = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
        $chk->execute([$email]);
        if ($chk->fetch()) {
            $error = "An account with this email address already exists. Please login instead.";
        } else {
            // Hash password with BCRYPT
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            try {
                $ins = $pdo->prepare("
                    INSERT INTO users (name, email, password, phone, role, status, created_at)
                    VALUES (?, ?, ?, ?, 'tenant', 'active', NOW())
                ");
                $ins->execute([$name, $email, $hashedPassword, $phone]);

                $newUserId = $pdo->lastInsertId();

                // Log in new tenant automatically
                session_regenerate_id(true);
                $_SESSION['user_id'] = $newUserId;
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_role'] = 'tenant';
                $_SESSION['flash_success'] = "Account created successfully! Welcome to Ahmedabad PG Manager.";

                header("Location: tenant/dashboard.php");
                exit;
            } catch (Exception $e) {
                $error = "Registration failed: " . $e->getMessage();
            }
        }
    }
}

$pageTitle = "Create Resident Account — Ahmedabad PG Manager";
$basePath = '';
require_once __DIR__ . '/includes/header.php';
?>

<style>
.auth-page-wrapper {
    min-height: calc(100vh - 140px);
    padding: 48px 16px;
    background-color: #0b1120;
    background-image: 
        radial-gradient(at 0% 0%, rgba(5, 150, 105, 0.18) 0px, transparent 45%),
        radial-gradient(at 100% 0%, rgba(13, 148, 136, 0.18) 0px, transparent 45%),
        radial-gradient(at 50% 100%, rgba(37, 99, 235, 0.14) 0px, transparent 50%),
        radial-gradient(rgba(255, 255, 255, 0.12) 1.2px, transparent 1.2px);
    background-size: 100% 100%, 100% 100%, 100% 100%, 28px 28px;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
}
.auth-page-wrapper::before {
    content: '';
    position: absolute;
    inset: 0;
    background: url("data:image/svg+xml,%3Csvg width='80' height='80' viewBox='0 0 80 80' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.035'%3E%3Cpath d='M50 50V0h-2v48H0v2h48v30h2V50zm-30 0V0h-2v48H0v2h18v30h2V50zM0 20h80v-2H0v2zm0 40h80v-2H0v2z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    pointer-events: none;
}
.auth-card {
    background: #ffffff;
    border-radius: 28px;
    border: 1px solid rgba(226, 232, 240, 0.85);
    box-shadow: 0 25px 60px -12px rgba(0, 0, 0, 0.35), 0 0 0 1px rgba(255, 255, 255, 0.1);
    overflow: hidden;
    display: flex;
    flex-wrap: wrap;
    position: relative;
    z-index: 10;
    max-width: 1080px;
    width: 100%;
}
</style>

<div class="auth-page-wrapper">
    <div class="auth-card">
        
        <!-- Left Side: Clean Architectural Light Brand Showcase (Crisp White / Soft Ivory) -->
        <div style="flex: 1 1 380px; background: #f8fafc; border-right: 1px solid #e2e8f0; color: #0f172a; padding: 44px 36px; display: flex; flex-direction: column; justify-content: space-between; position: relative;">
            <div style="position: absolute; top: -50px; right: -50px; width: 220px; height: 220px; background: rgba(16, 185, 129, 0.08); border-radius: 50%; filter: blur(50px); pointer-events: none;"></div>
            
            <div style="position: relative; z-index: 10;">
                <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 24px;">
                    <img src="assets/images/ahmedabad_pg_logo.png" alt="Ahmedabad PG Logo" style="height: 56px; width: auto; max-width: 220px; object-fit: contain;" onerror="this.onerror=null; this.src='assets/images/ahmedabad_pg_logo.svg';">
                    <span style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; color: #065f46; background: #d1fae5; padding: 4px 10px; border-radius: 8px; border: 1px solid #a7f3d0;">Student Gateway</span>
                </div>

                <div style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1.5px; color: #059669; margin-bottom: 6px;">
                    Gujarat Housing Network
                </div>
                <h2 style="font-size: 1.85rem; font-weight: 900; line-height: 1.25; margin-bottom: 12px; color: #0f172a;">
                    Join Premier Stays in <span style="background: linear-gradient(90deg, #059669, #0d9488, #0369a1); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Ahmedabad</span>
                </h2>
                <p style="font-size: 0.88rem; color: #475569; line-height: 1.6; margin-bottom: 24px;">
                    Reserve AC student accommodations in Navrangpura, Vastrapur, Satellite &amp; SG Highway with verified caretakers, zero brokerage, and 360° virtual walkthroughs.
                </p>

                <!-- Value Props List on White Cards -->
                <div style="display: flex; flex-direction: column; gap: 12px;">
                    <div style="display: flex; align-items: center; gap: 12px; font-size: 0.82rem; color: #334155; background: #ffffff; padding: 10px 14px; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
                        <span style="width: 24px; height: 24px; border-radius: 50%; background: #ecfdf5; color: #059669; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: 800;">✓</span>
                        <span>Direct Room &amp; Bed Selection (Single, Double, Triple)</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 12px; font-size: 0.82rem; color: #334155; background: #ffffff; padding: 10px 14px; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
                        <span style="width: 24px; height: 24px; border-radius: 50%; background: #fef3c7; color: #d97706; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: 800;">✓</span>
                        <span>Direct Manager UPI Payment &amp; Instant Receipt PDF</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 12px; font-size: 0.82rem; color: #334155; background: #ffffff; padding: 10px 14px; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
                        <span style="width: 24px; height: 24px; border-radius: 50%; background: #eff6ff; color: #2563eb; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: 800;">✓</span>
                        <span>Authentic Kathiyawadi Meals &amp; High-Speed Optic Wi-Fi</span>
                    </div>
                </div>
            </div>

            <div style="margin-top: 36px; padding-top: 20px; border-top: 1px solid #e2e8f0; font-size: 0.75rem; color: #64748b; display: flex; align-items: center; justify-content: space-between;">
                <span>Gujarat RERA &amp; AMC Housing Verified</span>
                <span style="color: #059669; font-weight: 700;">● Active</span>
            </div>
        </div>

        <!-- Right Side: High-UX Form & One-Click Persona Auto-Fill -->
        <div style="flex: 1 1 440px; padding: 44px 38px; display: flex; flex-direction: column; justify-content: space-between; background: #ffffff;">
            <div>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
                    <div>
                        <h3 style="font-size: 1.45rem; font-weight: 800; color: #0f172a; margin: 0;">Create Tenant Account</h3>
                        <p style="font-size: 0.82rem; color: #64748b; margin: 4px 0 0 0;">Fill in your details or choose a sample profile below.</p>
                    </div>
                    <span style="background: #ecfdf5; color: #059669; font-size: 0.72rem; font-weight: 800; padding: 4px 10px; border-radius: 20px; border: 1px solid #a7f3d0;">
                        Free Registration
                    </span>
                </div>

                <?php if (!empty($error)): ?>
                    <div style="background: #fff1f2; border: 1px solid #fecdd3; border-radius: 12px; padding: 12px 14px; margin-bottom: 18px; font-size: 0.82rem; color: #be123c; display: flex; align-items: center; gap: 8px;">
                        <span>⚠️</span>
                        <span><?= e($error) ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" action="register.php" id="registerForm">
                    <div class="form-group" style="margin-bottom: 14px;">
                        <label for="name" style="font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 4px; display: block;">Full Legal Name *</label>
                        <input type="text" name="name" id="name" required placeholder="Aarav Mehta" value="<?= e($_POST['name'] ?? '') ?>" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 9px 12px; font-size: 0.88rem; width: 100%;">
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                        <div class="form-group">
                            <label for="email" style="font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 4px; display: block;">Email Address *</label>
                            <input type="email" name="email" id="email" required placeholder="aarav@student.com" value="<?= e($_POST['email'] ?? '') ?>" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 9px 12px; font-size: 0.88rem; width: 100%;">
                        </div>
                        <div class="form-group">
                            <label for="phone" style="font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 4px; display: block;">Mobile Number *</label>
                            <input type="tel" name="phone" id="phone" required placeholder="+91 98250 12345" value="<?= e($_POST['phone'] ?? '') ?>" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 9px 12px; font-size: 0.88rem; width: 100%;">
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 18px;">
                        <div class="form-group">
                            <label for="password" style="font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 4px; display: flex; justify-content: space-between;">
                                <span>Password *</span>
                            </label>
                            <div style="position: relative;">
                                <input type="password" name="password" id="password" required placeholder="Min 6 characters" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 9px 36px 9px 12px; font-size: 0.88rem; width: 100%;">
                                <button type="button" onclick="togglePasswordVisibility('password', this)" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); background: transparent; border: none; cursor: pointer; color: #94a3b8; font-size: 0.85rem;">👁️</button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="confirm_password" style="font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 4px; display: block;">Confirm Password *</label>
                            <div style="position: relative;">
                                <input type="password" name="confirm_password" id="confirm_password" required placeholder="Re-type password" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 9px 36px 9px 12px; font-size: 0.88rem; width: 100%;">
                                <button type="button" onclick="togglePasswordVisibility('confirm_password', this)" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); background: transparent; border: none; cursor: pointer; color: #94a3b8; font-size: 0.85rem;">👁️</button>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 11px; font-size: 0.95rem; font-weight: 800; border-radius: 12px; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.25); margin-bottom: 16px;">
                        Create Tenant Account &rarr;
                    </button>
                </form>

                <div style="text-align: center; font-size: 0.85rem; color: #64748b;">
                    Already have an account? <a href="login.php" style="color: var(--primary); font-weight: 700; text-decoration: underline;">Sign In here</a>
                </div>
            </div>

            <!-- Quick Profile Auto-Fill (1-Click Test Fill) -->
            <div style="margin-top: 24px; padding-top: 18px; border-top: 1px solid #f1f5f9;">
                <div style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; color: #64748b; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center;">
                    <span>Quick Profile Auto-Fill (1-Click)</span>
                    <span style="color: #059669; font-weight: 700;">⚡ Instant</span>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                    <button type="button" onclick="fillSampleStudent('Harshil Patel', 'harshil.patel@student.ac.in', '+91 98251 11223')" style="text-align: left; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 8px 10px; cursor: pointer; display: flex; align-items: center; gap: 8px; transition: all 0.2s;">
                        <span style="font-size: 1.1rem;">🎓</span>
                        <div>
                            <div style="font-size: 0.75rem; font-weight: 800; color: #0f172a;">Harshil Patel</div>
                            <div style="font-size: 0.68rem; color: #64748b;">Nirma Student</div>
                        </div>
                    </button>
                    <button type="button" onclick="fillSampleStudent('Priya Sharma', 'priya.sharma@intern.org', '+91 98252 33445')" style="text-align: left; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 8px 10px; cursor: pointer; display: flex; align-items: center; gap: 8px; transition: all 0.2s;">
                        <span style="font-size: 1.1rem;">💼</span>
                        <div>
                            <div style="font-size: 0.75rem; font-weight: 800; color: #0f172a;">Priya Sharma</div>
                            <div style="font-size: 0.68rem; color: #64748b;">SG Highway Intern</div>
                        </div>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function togglePasswordVisibility(fieldId, btn) {
    const input = document.getElementById(fieldId);
    if (!input) return;
    if (input.type === 'password') {
        input.type = 'text';
        btn.textContent = '🙈';
    } else {
        input.type = 'password';
        btn.textContent = '👁️';
    }
}

function fillSampleStudent(name, email, phone) {
    document.getElementById('name').value = name;
    document.getElementById('email').value = email;
    document.getElementById('phone').value = phone;
    document.getElementById('password').value = 'tenant123';
    document.getElementById('confirm_password').value = 'tenant123';
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
