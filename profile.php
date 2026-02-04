<?php
require_once 'database.php';
require_once 'functions.php';

require_login();

$user = get_user_by_id($conn, $_SESSION['user_id']);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize($_POST['full_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $bio = sanitize($_POST['bio'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($full_name)) $errors[] = 'Full name is required';
    if (empty($email) || !validate_email($email)) $errors[] = 'Valid email is required';
    
    if ($email !== $user['email']) {
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
        $stmt->execute([$email, $_SESSION['user_id']]);
        if ($stmt->fetch()) {
            $errors[] = 'Email already in use';
        }
    }
    
    $profile_image = $user['profile_image'];
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $upload_result = upload_file($_FILES['profile_image']);
        if ($upload_result['success']) {
            $profile_image = $upload_result['filename'];
        } else {
            $errors[] = $upload_result['error'];
        }
    }
    
    if (!empty($new_password)) {
        if (empty($current_password) || !verify_password($current_password, $user['password'])) {
            $errors[] = 'Current password is incorrect';
        } elseif (strlen($new_password) < 6) {
            $errors[] = 'New password must be at least 6 characters';
        } elseif ($new_password !== $confirm_password) {
            $errors[] = 'New passwords do not match';
        }
    }
    
    if (empty($errors)) {
        if (!empty($new_password)) {
            $hashed_password = hash_password($new_password);
            $stmt = $conn->prepare("UPDATE users SET full_name=?, email=?, phone=?, bio=?, profile_image=?, password=? WHERE user_id=?");
            $stmt->execute([$full_name, $email, $phone, $bio, $profile_image, $hashed_password, $_SESSION['user_id']]);
        } else {
            $stmt = $conn->prepare("UPDATE users SET full_name=?, email=?, phone=?, bio=?, profile_image=? WHERE user_id=?");
            $stmt->execute([$full_name, $email, $phone, $bio, $profile_image, $_SESSION['user_id']]);
        }
        
        $_SESSION['full_name'] = $full_name;
        $_SESSION['email'] = $email;
        $_SESSION['profile_image'] = $profile_image;
        
        log_activity($conn, $_SESSION['user_id'], 'profile_updated', 'Profile information updated');
        set_flash('success', 'Profile updated successfully!');
        redirect('profile.php');
    }
}

if (is_pwd()) {
    $stmt = $conn->prepare("SELECT * FROM cases WHERE creator_id = ? ORDER BY created_at DESC");
    $stmt->execute([$_SESSION['user_id']]);
    $my_cases = $stmt->fetchAll();
}

if (is_donor()) {
    $stmt = $conn->prepare("SELECT d.*, c.title FROM donations d JOIN cases c ON d.case_id = c.case_id WHERE d.donor_id = ? ORDER BY d.created_at DESC");
    $stmt->execute([$_SESSION['user_id']]);
    $my_donations = $stmt->fetchAll();
}

$page_title = 'My Profile';
include 'header.php';
?>

<div class="container">
    <h1 style="margin: 2rem 0 1rem;">My Profile</h1>
    
    <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 2rem; margin-top: 2rem;">
        <div style="background: white; padding: 2rem; border-radius: 12px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1); height: fit-content;">
            <div style="text-align: center; margin-bottom: 1.5rem;">
                <?php if ($user['profile_image']): ?>
                    <img src="uploads/<?= htmlspecialchars($user['profile_image']) ?>" alt="Profile" style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; margin-bottom: 1rem;">
                <?php else: ?>
                    <div style="width: 120px; height: 120px; border-radius: 50%; background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); color: white; display: flex; align-items: center; justify-content: center; font-size: 3rem; margin: 0 auto 1rem;">
                        <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
                    </div>
                <?php endif; ?>
                <h2 style="margin-bottom: 0.5rem;"><?= htmlspecialchars($user['full_name']) ?></h2>
                <span class="badge badge-verified"><?= ucfirst($user['role']) ?></span>
            </div>
            
            <div style="border-top: 1px solid #e5e7eb; padding-top: 1rem;">
                <p style="color: #6b7280; margin-bottom: 0.5rem;"><strong>Email:</strong></p>
                <p style="margin-bottom: 1rem;"><?= htmlspecialchars($user['email']) ?></p>
                
                <?php if ($user['phone']): ?>
                <p style="color: #6b7280; margin-bottom: 0.5rem;"><strong>Phone:</strong></p>
                <p style="margin-bottom: 1rem;"><?= htmlspecialchars($user['phone']) ?></p>
                <?php endif; ?>
                
                <p style="color: #6b7280; margin-bottom: 0.5rem;"><strong>Member Since:</strong></p>
                <p><?= date('F Y', strtotime($user['created_at'])) ?></p>
            </div>
            
            <?php if ($user['bio']): ?>
            <div style="border-top: 1px solid #e5e7eb; padding-top: 1rem; margin-top: 1rem;">
                <p style="color: #6b7280; margin-bottom: 0.5rem;"><strong>Bio:</strong></p>
                <p style="line-height: 1.6;"><?= nl2br(htmlspecialchars($user['bio'])) ?></p>
            </div>
            <?php endif; ?>
        </div>
        
        <div>
            <div style="background: white; padding: 2rem; border-radius: 12px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1); margin-bottom: 2rem;">
                <h2 style="margin-bottom: 1.5rem;">Update Profile</h2>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <?php foreach ($errors as $error): ?>
                            <p><?= $error ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="full_name">Full Name *</label>
                        <input type="text" id="full_name" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone</label>
                        <input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($user['phone']) ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="bio">Bio</label>
                        <textarea id="bio" name="bio" rows="4"><?= htmlspecialchars($user['bio']) ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="profile_image">Profile Image</label>
                        <input type="file" id="profile_image" name="profile_image" accept="image/*">
                    </div>
                    
                    <hr style="margin: 2rem 0; border: none; border-top: 1px solid #e5e7eb;">
                    
                    <h3 style="margin-bottom: 1rem;">Change Password (Optional)</h3>
                    
                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <input type="password" id="current_password" name="current_password">
                    </div>
                    
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password">
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Update Profile</button>
                </form>
            </div>
            
            <?php if (is_pwd() && isset($my_cases)): ?>
            <div style="background: white; padding: 2rem; border-radius: 12px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1); margin-bottom: 2rem;">
                <h2 style="margin-bottom: 1.5rem;">My Cases (<?= count($my_cases) ?>)</h2>
                
                <?php if (empty($my_cases)): ?>
                    <p style="color: #6b7280; text-align: center; padding: 2rem;">
                        You haven't created any cases yet.
                        <br><br>
                        <a href="create_case.php" class="btn btn-primary">Create Your First Case</a>
                    </p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                        <?php foreach ($my_cases as $case): 
                            $progress = $case['target_amount'] > 0 ? ($case['received_amount'] / $case['target_amount']) * 100 : 0;
                        ?>
                        <div style="padding: 1.5rem; border: 1px solid #e5e7eb; border-radius: 8px;">
                            <div style="display: flex; justify-content: between; align-items: start; margin-bottom: 1rem;">
                                <div style="flex: 1;">
                                    <h3 style="margin-bottom: 0.5rem;"><?= htmlspecialchars($case['title']) ?></h3>
                                    <div style="display: flex; gap: 0.5rem; margin-bottom: 0.5rem;">
                                        <span class="badge badge-<?= $case['status'] ?>"><?= ucfirst($case['status']) ?></span>
                                        <span class="case-category"><?= ucfirst($case['category']) ?></span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="progress-bar" style="margin-bottom: 1rem;">
                                <div class="progress-fill" style="width: <?= min($progress, 100) ?>%"></div>
                            </div>
                            
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <div>
                                    <strong>UGX <?= format_money($case['received_amount']) ?></strong>
                                    <span style="color: #6b7280;"> of UGX <?= format_money($case['target_amount']) ?></span>
                                </div>
                                <a href="case_detail.php?id=<?= $case['case_id'] ?>" class="btn btn-sm btn-primary">View</a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <?php if (is_donor() && isset($my_donations)): ?>
            <div style="background: white; padding: 2rem; border-radius: 12px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
                <h2 style="margin-bottom: 1.5rem;">My Donations (<?= count($my_donations) ?>)</h2>
                
                <?php if (empty($my_donations)): ?>
                    <p style="color: #6b7280; text-align: center; padding: 2rem;">
                        You haven't made any donations yet.
                        <br><br>
                        <a href="browse_cases.php" class="btn btn-primary">Browse Cases</a>
                    </p>
                <?php else: ?>
                    <?php 
                    $total_donated = array_sum(array_column($my_donations, 'amount'));
                    ?>
                    <div style="background: #eff6ff; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; text-align: center;">
                        <div style="font-size: 1.5rem; font-weight: bold; color: #3b82f6;">UGX <?= format_money($total_donated) ?></div>
                        <div style="color: #6b7280;">Total Donated</div>
                    </div>
                    
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Case</th>
                                    <th>Amount</th>
                                    <th>Method</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($my_donations as $donation): ?>
                                <tr>
                                    <td><a href="case_detail.php?id=<?= $donation['case_id'] ?>"><?= htmlspecialchars($donation['title']) ?></a></td>
                                    <td><strong>UGX <?= format_money($donation['amount']) ?></strong></td>
                                    <td><?= ucfirst(str_replace('_', ' ', $donation['payment_method'])) ?></td>
                                    <td><?= time_ago($donation['created_at']) ?></td>
                                    <td><span class="badge badge-<?= $donation['status'] ?>"><?= ucfirst($donation['status']) ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
