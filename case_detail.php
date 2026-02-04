<?php
require_once 'database.php';
require_once 'functions.php';

$case_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$case_id) {
    set_flash('error', 'Invalid case ID');
    redirect('browse_cases.php');
}

$stmt = $conn->prepare("SELECT c.*, u.full_name, u.email, u.phone FROM cases c JOIN users u ON c.creator_id = u.user_id WHERE c.case_id = ?");
$stmt->execute([$case_id]);
$case = $stmt->fetch();

if (!$case) {
    set_flash('error', 'Case not found');
    redirect('browse_cases.php');
}

$stmt = $conn->prepare("SELECT d.*, u.full_name as donor_full_name FROM donations d LEFT JOIN users u ON d.donor_id = u.user_id WHERE d.case_id = ? AND d.status = 'confirmed' ORDER BY d.created_at DESC");
$stmt->execute([$case_id]);
$donations = $stmt->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['donate'])) {
    $amount = (float)$_POST['amount'];
    $payment_method = sanitize($_POST['payment_method'] ?? 'mobile_money');
    $message = sanitize($_POST['message'] ?? '');
    $donor_name = is_logged_in() ? $_SESSION['full_name'] : sanitize($_POST['donor_name'] ?? '');
    
    if ($amount <= 0) {
        $errors[] = 'Please enter a valid amount';
    }
    
    if (!is_logged_in() && empty($donor_name)) {
        $errors[] = 'Please enter your name';
    }
    
    if (empty($errors)) {
        $donor_id = is_logged_in() ? $_SESSION['user_id'] : null;
        
        $stmt = $conn->prepare("INSERT INTO donations (case_id, donor_id, donor_name, amount, payment_method, message, status) VALUES (?, ?, ?, ?, ?, ?, 'confirmed')");
        $stmt->execute([$case_id, $donor_id, $donor_name, $amount, $payment_method, $message]);
        
        $stmt = $conn->prepare("UPDATE cases SET received_amount = received_amount + ? WHERE case_id = ?");
        $stmt->execute([$amount, $case_id]);
        
        if ($donor_id) {
            log_activity($conn, $donor_id, 'donation_made', "Amount: $amount, Case ID: $case_id");
        }
        
        set_flash('success', 'Thank you for your donation!');
        redirect("case_detail.php?id=$case_id");
    }
}

$progress = $case['target_amount'] > 0 ? ($case['received_amount'] / $case['target_amount']) * 100 : 0;

$page_title = $case['title'];
include 'header.php';
?>

<div class="container">
    <div class="case-detail-header">
        <a href="browse_cases.php" style="color: #3b82f6; text-decoration: none; display: inline-block; margin-bottom: 1rem;">&larr; Back to Cases</a>
        
        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
            <div>
                <span class="case-category"><?= ucfirst($case['category']) ?></span>
                <span class="badge badge-<?= $case['status'] ?>"><?= ucfirst($case['status']) ?></span>
            </div>
            <div style="text-align: right; color: #6b7280; font-size: 0.875rem;">
                Posted <?= time_ago($case['created_at']) ?>
            </div>
        </div>
        
        <h1 style="font-size: 2rem; margin-bottom: 1rem;"><?= htmlspecialchars($case['title']) ?></h1>
        
        <div style="display: flex; align-items: center; gap: 1rem; color: #6b7280; margin-bottom: 1rem;">
            <span>By <strong><?= htmlspecialchars($case['full_name']) ?></strong></span>
            <?php if ($case['location']): ?>
                <span>• <?= htmlspecialchars($case['location']) ?></span>
            <?php endif; ?>
        </div>
        
        <?php if ($case['cover_image']): ?>
            <img src="uploads/<?= htmlspecialchars($case['cover_image']) ?>" alt="<?= htmlspecialchars($case['title']) ?>" class="case-image case-image-large" style="margin-bottom: 1rem;">
        <?php else: ?>
            <div class="case-image case-image-large case-image-fallback" style="margin-bottom: 1rem;">
                <div class="fallback-icon">🤝</div>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="case-detail-grid">
        <div class="case-main-content">
            <h2 style="margin-bottom: 1rem;">About This Case</h2>
            <div style="line-height: 1.8; color: #374151;">
                <?= nl2br(htmlspecialchars($case['description'])) ?>
            </div>
            
            <hr style="margin: 2rem 0; border: none; border-top: 1px solid #e5e7eb;">
            
            <h2 style="margin-bottom: 1rem;">Recent Donations (<?= count($donations) ?>)</h2>
            
            <?php if (empty($donations)): ?>
                <p style="color: #6b7280;">No donations yet. Be the first to help!</p>
            <?php else: ?>
                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    <?php foreach ($donations as $donation): ?>
                    <div style="padding: 1rem; background: #f9fafb; border-radius: 8px; border-left: 4px solid #10b981;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                            <strong><?= htmlspecialchars($donation['donor_full_name'] ?: $donation['donor_name'] ?: 'Anonymous') ?></strong>
                            <strong style="color: #10b981;">UGX <?= format_money($donation['amount']) ?></strong>
                        </div>
                        <?php if ($donation['message']): ?>
                            <p style="color: #6b7280; font-style: italic;">"<?= htmlspecialchars($donation['message']) ?>"</p>
                        <?php endif; ?>
                        <p style="color: #9ca3af; font-size: 0.875rem; margin-top: 0.5rem;"><?= time_ago($donation['created_at']) ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="case-sidebar">
            <div style="margin-bottom: 1.5rem;">
                <div style="font-size: 2rem; font-weight: bold; color: #3b82f6; margin-bottom: 0.5rem;">
                    UGX <?= format_money($case['received_amount']) ?>
                </div>
                <div style="color: #6b7280;">raised of UGX <?= format_money($case['target_amount']) ?> goal</div>
                
                <div class="progress-bar" style="margin: 1rem 0;">
                    <div class="progress-fill" style="width: <?= min($progress, 100) ?>%"></div>
                </div>
                
                <div style="color: #6b7280; font-size: 0.875rem;">
                    <?= number_format($progress, 1) ?>% funded
                </div>
            </div>
            
            <?php if ($case['status'] === 'verified' || $case['status'] === 'in_progress'): ?>
            <div class="donation-form">
                <h3 style="margin-bottom: 1rem;">Make a Donation</h3>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <?php foreach ($errors as $error): ?>
                            <p><?= $error ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    <?php if (!is_logged_in()): ?>
                    <div class="form-group">
                        <label for="donor_name">Your Name *</label>
                        <input type="text" id="donor_name" name="donor_name" required>
                    </div>
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label for="amount">Amount (UGX) *</label>
                        <input type="number" id="amount" name="amount" min="1000" step="1000" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="payment_method">Payment Method *</label>
                        <select id="payment_method" name="payment_method" required>
                            <option value="mobile_money">Mobile Money</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="cash">Cash</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="message">Message (Optional)</label>
                        <textarea id="message" name="message" rows="3" placeholder="Leave a message of support..."></textarea>
                    </div>
                    
                    <button type="submit" name="donate" class="btn btn-primary btn-block">Donate Now</button>
                </form>
                
                <?php if (!is_logged_in()): ?>
                <p style="text-align: center; margin-top: 1rem; color: #6b7280; font-size: 0.875rem;">
                    <a href="register.php">Register</a> or <a href="login.php">Login</a> to track your donations
                </p>
                <?php endif; ?>
            </div>
            <?php else: ?>
                <div style="padding: 1rem; background: #fef3c7; border-radius: 8px; color: #92400e;">
                    This case is currently <?= $case['status'] ?> and not accepting donations.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
