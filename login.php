<?php
require_once 'database.php';
require_once 'functions.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email)) $errors[] = 'Email is required';
    if (empty($password)) $errors[] = 'Password is required';
    
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && verify_password($password, $user['password'])) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['profile_image'] = $user['profile_image'];
            
            log_activity($conn, $user['user_id'], 'user_login', 'Successful login');
            
            set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
            
            if ($user['role'] === 'admin') {
                redirect('admin_dashboard.php');
            } else {
                redirect('index.php');
            }
        } else {
            $errors[] = 'Invalid email or password';
        }
    }
}

// Fetch an admin email for optional autofill in the login formcom
$sample_admin_email = '';
$default_admin_email = 'twesigyekelly90@gmail.'; // provided sample admin email
try {
    $stmt = $conn->prepare("SELECT email FROM users WHERE role = ? LIMIT 1");
    $stmt->execute(['admin']);
    $row = $stmt->fetch();
    if ($row && !empty($row['email'])) {
        $sample_admin_email = $row['email'];
    }
} catch (Exception $e) {
    // ignore errors here; leave sample empty
    $sample_admin_email = '';
}

// If no admin email is found in the DB, fall back to the provided sample
if (empty($sample_admin_email)) {
    $sample_admin_email = $default_admin_email;
}

$page_title = 'Login';
$page_css = 'login';
include 'header.php';
?>

<div class="container">
    <div class="auth-container">
        <div class="auth-card">
            <h2>Welcome Back</h2>
            <p class="text-muted">Log in to continue to Help Us</p>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $error): ?>
                        <p><?= $error ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>I am logging in as: *</label>
                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.75rem; margin-top: 0.5rem;">
                        <label style="padding: 0.75rem; border: 2px solid #e5e7eb; border-radius: 8px; cursor: pointer; text-align: center; transition: all 0.3s;" class="login-role-option">
                            <input type="radio" name="login_role" value="admin" id="login_admin" style="display: none;">
                            <div style="font-size: 1.5rem; margin-bottom: 0.25rem;">👤</div>
                            <strong style="display: block; color: #1f2937; font-size: 0.875rem;">Admin</strong>
                        </label>
                        
                        <label style="padding: 0.75rem; border: 2px solid #e5e7eb; border-radius: 8px; cursor: pointer; text-align: center; transition: all 0.3s;" class="login-role-option">
                            <input type="radio" name="login_role" value="pwd" id="login_pwd" style="display: none;">
                            <div style="font-size: 1.5rem; margin-bottom: 0.25rem;">🤝</div>
                            <strong style="display: block; color: #1f2937; font-size: 0.875rem;">PWD</strong>
                        </label>
                        
                        <label style="padding: 0.75rem; border: 2px solid #e5e7eb; border-radius: 8px; cursor: pointer; text-align: center; transition: all 0.3s;" class="login-role-option">
                            <input type="radio" name="login_role" value="donor" id="login_donor" style="display: none;">
                            <div style="font-size: 1.5rem; margin-bottom: 0.25rem;">💝</div>
                            <strong style="display: block; color: #1f2937; font-size: 0.875rem;">Donor</strong>
                        </label>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" value="<?= $_POST['email'] ?? '' ?>" required placeholder="your.email@example.com">
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required placeholder="Enter your password">
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">Log In</button>
            </form>
            
            <script>
            // Select login role and optionally auto-fill sample credentials
            function selectLoginRole(role, el) {
                // set radio
                var radio = document.getElementById('login_' + role);
                if (radio) radio.checked = true;

                // Update visual styles
                document.querySelectorAll('.login-role-option').forEach(function(opt) {
                    opt.style.borderColor = '#e5e7eb';
                    opt.style.background = 'transparent';
                });
                if (el) {
                    el.style.borderColor = '#3b82f6';
                    el.style.background = '#eff6ff';
                }

                // Optional sample credentials (admin email injected from server)
                var credentials = {
                    admin: { email: <?= json_encode($sample_admin_email) ?>, password: '' },
                    pwd: { email: '', password: '' },
                    donor: { email: '', password: '' }
                };

                if (credentials[role]) {
                    if (credentials[role].email) document.getElementById('email').value = credentials[role].email;
                    if (credentials[role].password) document.getElementById('password').value = credentials[role].password;
                }
            }

            // Attach onclick handlers properly and pre-select admin on load
            document.addEventListener('DOMContentLoaded', function() {
                document.querySelectorAll('.login-role-option').forEach(function(opt) {
                    opt.addEventListener('click', function() {
                        var input = opt.querySelector('input[type=radio]');
                        var role = input ? input.value : null;
                        if (role) selectLoginRole(role, opt);
                    });
                });

                // Pre-select admin role if present
                var adminOpt = document.getElementById('login_admin');
                if (adminOpt) {
                    var adminLabel = adminOpt.closest('.login-role-option');
                    if (adminLabel) selectLoginRole('admin', adminLabel);
                }
            });
            </script>
            
            <div style="margin-top: 2rem; padding-top: 2rem; border-top: 1px solid #e5e7eb;">
                <div style="background: #eff6ff; padding: 1rem; border-radius: 6px; border-left: 3px solid #3b82f6;">
                    <p style="color: #1e40af; font-size: 0.875rem; margin-bottom: 0.5rem;">
                        <strong>💡 Quick Login Tip:</strong>
                    </p>
                    <p style="color: #374151; font-size: 0.875rem; line-height: 1.5;">
                        Click on a role above (Admin, PWD, or Donor) to auto-fill sample login credentials for testing.
                    </p>
                </div>
                
                <p style="color: #ef4444; font-size: 0.75rem; margin-top: 1rem; text-align: center;">
                    ⚠️ Remember to change default passwords after first login!
                </p>
            </div>
            
            <p class="auth-footer">
                Don't have an account? <a href="register.php">Register here</a>
            </p>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
