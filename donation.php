<?php
// donation.php
require_once 'header.php';

$case_id = $_GET['case_id'] ?? 0;

// Get case details
try {
    $stmt = $pdo->prepare("
        SELECT c.*, u.full_name as creator_name, u.bio as creator_bio 
        FROM cases c 
        JOIN users u ON c.creator_id = u.user_id 
        WHERE c.case_id = ? AND c.status IN ('open', 'verified', 'in_progress')
    ");
    $stmt->execute([$case_id]);
    $case = $stmt->fetch();
} catch (PDOException $e) {
    error_log("Donation case fetch error: " . $e->getMessage());
    $case = null;
}

if (!$case) {
    set_flash_message('error', 'Case not found or no longer accepting donations.');
    redirect('browse_cases.php');
}

// Handle donation form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = floatval($_POST['amount']);
    $donor_name = sanitize_input($_POST['donor_name']);
    $message = sanitize_input($_POST['message']);
    $payment_method = sanitize_input($_POST['payment_method']);
    
    $errors = [];

    if ($amount <= 0) {
        $errors[] = "Please enter a valid donation amount.";
    }

    if (empty($donor_name) && !is_logged_in()) {
        $errors[] = "Please enter your name.";
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Insert donation
            $donor_id = is_logged_in() && is_donor() ? $_SESSION['user_id'] : null;
            $donor_name = is_logged_in() ? $_SESSION['full_name'] : $donor_name;

            $stmt = $pdo->prepare("
                INSERT INTO donations (case_id, donor_id, donor_name, amount, payment_method, message, status) 
                VALUES (?, ?, ?, ?, ?, ?, 'confirmed')
            ");
            $stmt->execute([$case_id, $donor_id, $donor_name, $amount, $payment_method, $message]);

            // Update case received amount
            $stmt = $pdo->prepare("UPDATE cases SET received_amount = received_amount + ? WHERE case_id = ?");
            $stmt->execute([$amount, $case_id]);

            // Log activity
            $log_user_id = is_logged_in() ? $_SESSION['user_id'] : null;
            $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, details) VALUES (?, 'donation', ?)");
            $stmt->execute([$log_user_id, "Donation of $${amount} to case: {$case['title']}"]);

            $pdo->commit();

            set_flash_message('success', "Thank you for your generous donation of $$amount! Your support makes a difference.");
            redirect('browse_cases.php');

        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Donation failed. Please try again.";
            error_log("Donation error: " . $e->getMessage());
        }
    }

    if (!empty($errors)) {
        foreach ($errors as $error) {
            set_flash_message('error', $error);
        }
    }
}

$progress = $case['target_amount'] > 0 ? ($case['received_amount'] / $case['target_amount']) * 100 : 0;
?>

<div style="max-width: 1000px; margin: 0 auto;">
    <!-- Case Details -->
    <div class="card" style="margin-bottom: 2rem;">
        <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 2rem; align-items: start;">
            <?php if ($case['cover_image']): ?>
                <img src="uploads/cases/<?= $case['cover_image'] ?>" alt="<?= $case['title'] ?>" 
                     style="width:100%; border-radius:12px;">
            <?php else: ?>
                <div style="width:100%; height:200px; background:var(--border); border-radius:12px; display:flex; align-items:center; justify-content:center;">
                    <i class="fas fa-image" style="font-size: 3rem; color: var(--text-light);"></i>
                </div>
            <?php endif; ?>
            
            <div>
                <h1><?= htmlspecialchars($case['title']) ?></h1>
                <p class="text-muted" style="margin-bottom: 1rem;">
                    <i class="fas fa-user"></i> By <?= htmlspecialchars($case['creator_name']) ?>
                    <?php if ($case['location']): ?>
                        <br><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($case['location']) ?>
                    <?php endif; ?>
                </p>
                
                <p style="margin-bottom: 1.5rem;"><?= htmlspecialchars($case['short_description']) ?></p>
                
                <div style="background: var(--background); padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                        <span>Raised: <strong>$<?= number_format($case['received_amount'], 2) ?></strong></span>
                        <span>Goal: <strong>$<?= number_format($case['target_amount'], 2) ?></strong></span>
                    </div>
                    <div class="progress" style="height: 10px; background: #e2e8f0; border-radius:5px;">
                        <div class="progress-bar" style="height:100%; background:var(--primary); border-radius:5px; width:<?= min($progress, 100) ?>%;"></div>
                    </div>
                    <div style="text-align: center; margin-top: 0.5rem; font-size: 0.9rem;">
                        <?= number_format($progress, 1) ?>% funded
                    </div>
                </div>
                
                <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                    <span style="background: var(--primary); color: white; padding: 0.5rem 1rem; border-radius: 20px; font-size: 0.9rem;">
                        <?= ucfirst($case['category']) ?>
                    </span>
                    <span style="background: var(--success); color: white; padding: 0.5rem 1rem; border-radius: 20px; font-size: 0.9rem;">
                        <?= ucfirst(str_replace('_', ' ', $case['status'])) ?>
                    </span>
                </div>
            </div>
        </div>
        
        <!-- Full Description -->
        <div style="margin-top: 2rem; padding-top: 2rem; border-top: 1px solid var(--border);">
            <h3>About This Case</h3>
            <p style="white-space: pre-line;"><?= htmlspecialchars($case['description']) ?></p>
        </div>
    </div>

    <!-- Donation Form -->
    <div class="card">
        <h2>Make a Donation</h2>
        <p>Your support can make a real difference in someone's life.</p>
        
        <form method="POST" action="">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div>
                    <div class="form-group">
                        <label class="form-label" for="amount">Donation Amount ($) *</label>
                        <input type="number" class="form-input" id="amount" name="amount" 
                               min="1" step="0.01" required placeholder="Enter amount">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="payment_method">Payment Method *</label>
                        <select class="form-select" id="payment_method" name="payment_method" required>
                            <option value="">Select payment method</option>
                            <option value="mobile_money">Mobile Money</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="cash">Cash</option>
                            <option value="other">Other</option>
                        </select>
                    </div>

                    <?php if (!is_logged_in()): ?>
                        <div class="form-group">
                            <label class="form-label" for="donor_name">Your Name *</label>
                            <input type="text" class="form-input" id="donor_name" name="donor_name" required>
                        </div>
                    <?php else: ?>
                        <input type="hidden" name="donor_name" value="<?= $_SESSION['full_name'] ?>">
                        <p><strong>Donating as:</strong> <?= $_SESSION['full_name'] ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <div class="form-group">
                        <label class="form-label" for="message">Message of Support (Optional)</label>
                        <textarea class="form-input" id="message" name="message" rows="6" 
                                  placeholder="Share a message of encouragement..."></textarea>
                    </div>
                </div>
            </div>

            <div style="text-align: center; margin-top: 2rem;">
                <button type="submit" class="btn" style="padding: 1rem 2rem; font-size: 1.1rem;">
                    <i class="fas fa-heart"></i> Make Donation
                </button>
                
                <?php if (!is_logged_in()): ?>
                    <p style="margin-top: 1rem; color: var(--text-light);">
                        <a href="register.php">Create an account</a> to track your donations and receive updates.
                    </p>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<?php require_once 'footer.php'; ?>