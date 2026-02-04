<?php
require_once 'database.php';
require_once 'functions.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize($_POST['full_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $phone = sanitize($_POST['phone'] ?? '');
    $role = sanitize($_POST['role'] ?? 'donor');
    $bio = sanitize($_POST['bio'] ?? '');
    
    if (empty($full_name)) $errors[] = 'Full name is required';
    if (empty($email) || !validate_email($email)) $errors[] = 'Valid email is required';
    if (empty($password) || strlen($password) < 6) $errors[] = 'Password must be at least 6 characters';
    if ($password !== $confirm_password) $errors[] = 'Passwords do not match';
    if (!in_array($role, ['pwd', 'donor'])) $errors[] = 'Invalid role selected';
    
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'Email already registered';
        }
    }
    
    if (empty($errors)) {
        $hashed_password = hash_password($password);
        
        $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, phone, role, bio) VALUES (?, ?, ?, ?, ?, ?)");
        
        if ($stmt->execute([$full_name, $email, $hashed_password, $phone, $role, $bio])) {
            log_activity($conn, $conn->lastInsertId(), 'user_registered', "Role: $role");
            set_flash('success', 'Registration successful! Please log in.');
            redirect('login.php');
        } else {
            $errors[] = 'Registration failed. Please try again.';
        }
    }
}

$page_title = 'Register';
$page_css = 'register';
include 'header.php';
?>

<div class="container">
    <div class="auth-container">
        <div class="auth-card">
            <h2>Create Account</h2>
            <p class="text-muted">Join Help Us platform</p>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $error): ?>
                        <p><?= $error ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" value="<?= $_POST['full_name'] ?? '' ?>" required placeholder="Enter your full name">
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="email" value="<?= $_POST['email'] ?? '' ?>" required placeholder="your.email@example.com">
                </div>
                
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" value="<?= $_POST['phone'] ?? '' ?>" placeholder="+256 700 000 000">
                </div>
                
                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" id="password" name="password" required placeholder="At least 6 characters">
                    <small style="color: #6b7280; font-size: 0.875rem;">Minimum 6 characters</small>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password *</label>
                    <input type="password" id="confirm_password" name="confirm_password" required placeholder="Re-enter your password">
                </div>
                
                <div class="form-group">
                    <label for="role">I am registering as: *</label>
                    <div style="display: grid; gap: 1rem; margin-top: 0.5rem;">
                        <label style="padding: 1rem; border: 2px solid #e5e7eb; border-radius: 8px; cursor: pointer; display: flex; align-items: start; gap: 0.75rem; transition: all 0.3s;" class="role-option" onclick="selectRole('donor')">
                            <input type="radio" name="role" value="donor" id="role_donor" <?= ($_POST['role'] ?? 'donor') === 'donor' ? 'checked' : '' ?> required style="margin-top: 0.25rem;">
                            <div>
                                <strong style="display: block; color: #1f2937; margin-bottom: 0.25rem;">💝 Donor / Supporter</strong>
                                <small style="color: #6b7280; line-height: 1.4;">I want to browse cases and donate to help persons with disabilities</small>
                            </div>
                        </label>
                        
                        <label style="padding: 1rem; border: 2px solid #e5e7eb; border-radius: 8px; cursor: pointer; display: flex; align-items: start; gap: 0.75rem; transition: all 0.3s;" class="role-option" onclick="selectRole('pwd')">
                            <input type="radio" name="role" value="pwd" id="role_pwd" <?= ($_POST['role'] ?? '') === 'pwd' ? 'checked' : '' ?> required style="margin-top: 0.25rem;">
                            <div>
                                <strong style="display: block; color: #1f2937; margin-bottom: 0.25rem;">🤝 Person with Disability (PWD)</strong>
                                <small style="color: #6b7280; line-height: 1.4;">I need support and want to create a case for assistance</small>
                            </div>
                        </label>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="bio">About Me (Optional)</label>
                    <textarea id="bio" name="bio" rows="3" placeholder="Tell us a bit about yourself..."><?= $_POST['bio'] ?? '' ?></textarea>
                </div>
                
                <div style="background: #eff6ff; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; font-size: 0.875rem; color: #1e40af;">
                    <strong>📌 Note:</strong> Your account will be reviewed by our admin team. You'll receive full access once verified.
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">Create Account</button>
            </form>
            
            <script>
            function selectRole(role) {
                document.getElementById('role_' + role).checked = true;
                document.querySelectorAll('.role-option').forEach(opt => {
                    opt.style.borderColor = '#e5e7eb';
                    opt.style.background = 'transparent';
                });
                event.currentTarget.style.borderColor = '#3b82f6';
                event.currentTarget.style.background = '#eff6ff';
            }
            
            // Highlight selected role on page load
            document.addEventListener('DOMContentLoaded', function() {
                const selected = document.querySelector('input[name="role"]:checked');
                if (selected) {
                    selected.closest('.role-option').style.borderColor = '#3b82f6';
                    selected.closest('.role-option').style.background = '#eff6ff';
                }
            });
            </script>
            
            <p class="auth-footer">
                Already have an account? <a href="login.php">Log in here</a>
            </p>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
