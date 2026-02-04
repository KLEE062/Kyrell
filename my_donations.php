<?php
require_once 'database.php';
require_once 'functions.php';

require_login();

$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT 
        d.*,
        c.case_id,
        c.title,
        c.category,
        c.status as case_status,
        c.creator_id,
        u.full_name as case_creator
    FROM donations d
    JOIN cases c ON d.case_id = c.case_id
    JOIN users u ON c.creator_id = u.user_id
    WHERE d.donor_id = ?
    ORDER BY d.created_at DESC
");
$stmt->execute([$user_id]);
$donations = $stmt->fetchAll();

$total_donated = 0;
$total_cases_supported = 0;

if (!empty($donations)) {
    $stmt = $conn->prepare("
        SELECT 
            COALESCE(SUM(amount), 0) as total_amount,
            COUNT(DISTINCT case_id) as unique_cases
        FROM donations
        WHERE donor_id = ? AND status = 'confirmed'
    ");
    $stmt->execute([$user_id]);
    $stats = $stmt->fetch();
    $total_donated = $stats['total_amount'];
    $total_cases_supported = $stats['unique_cases'];
}

$filter_status = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$filter_category = isset($_GET['category']) ? sanitize($_GET['category']) : '';

$page_title = 'My Donations';
include 'header.php';
?>

<div class="container">
    <h1 style="margin: 2rem 0 1rem;">My Donations</h1>
    <p style="color: #6b7280; margin-bottom: 2rem;">Track all your contributions and the impact you've made</p>
    
    <!-- Statistics Cards -->
    <div class="stats-grid" style="margin-bottom: 2rem;">
        <div class="stat-card" style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); color: white;">
            <h3 style="color: white;">UGX <?= format_money($total_donated) ?></h3>
            <p style="color: rgba(255,255,255,0.9);">Total Donated</p>
        </div>
        <div class="stat-card" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white;">
            <h3 style="color: white;"><?= count($donations) ?></h3>
            <p style="color: rgba(255,255,255,0.9);">Total Donations</p>
        </div>
        <div class="stat-card" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white;">
            <h3 style="color: white;"><?= $total_cases_supported ?></h3>
            <p style="color: rgba(255,255,255,0.9);">Cases Supported</p>
        </div>
        <div class="stat-card" style="background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); color: white;">
            <h3 style="color: white;"><?= !empty($donations) ? format_money($total_donated / count($donations)) : '0.00' ?></h3>
            <p style="color: rgba(255,255,255,0.9);">Average Donation</p>
        </div>
    </div>
    
    <!-- Filters -->
    <div style="background: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1); margin-bottom: 2rem;">
        <form method="GET" class="filters">
            <select name="status" style="flex: 1; min-width: 200px;">
                <option value="">All Statuses</option>
                <option value="confirmed" <?= $filter_status === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                <option value="pending" <?= $filter_status === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="failed" <?= $filter_status === 'failed' ? 'selected' : '' ?>>Failed</option>
            </select>
            
            <select name="category" style="flex: 1; min-width: 200px;">
                <option value="">All Categories</option>
                <option value="medical" <?= $filter_category === 'medical' ? 'selected' : '' ?>>Medical</option>
                <option value="education" <?= $filter_category === 'education' ? 'selected' : '' ?>>Education</option>
                <option value="equipment" <?= $filter_category === 'equipment' ? 'selected' : '' ?>>Equipment</option>
                <option value="livelihood" <?= $filter_category === 'livelihood' ? 'selected' : '' ?>>Livelihood</option>
                <option value="other" <?= $filter_category === 'other' ? 'selected' : '' ?>>Other</option>
            </select>
            
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="my_donations.php" class="btn btn-outline">Clear</a>
        </form>
    </div>
    
    <?php if (empty($donations)): ?>
        <div style="background: white; padding: 3rem; border-radius: 12px; text-align: center; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
            <div style="font-size: 4rem; margin-bottom: 1rem;">💝</div>
            <h2 style="margin-bottom: 1rem; color: #1f2937;">No Donations Yet</h2>
            <p style="color: #6b7280; margin-bottom: 2rem;">You haven't made any donations yet. Start making a difference today!</p>
            <a href="browse_cases.php" class="btn btn-primary">Browse Cases to Support</a>
        </div>
    <?php else: ?>
        <!-- Donations List -->
        <div style="background: white; border-radius: 12px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1); overflow: hidden;">
            <div style="padding: 1.5rem; border-bottom: 1px solid #e5e7eb;">
                <h2 style="margin: 0;">Donation History (<?= count($donations) ?>)</h2>
            </div>
            
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Case</th>
                            <th>Category</th>
                            <th>Amount</th>
                            <th>Payment Method</th>
                            <th>Status</th>
                            <th>Message</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($donations as $donation): 
                            if ($filter_status && $donation['status'] !== $filter_status) continue;
                            if ($filter_category && $donation['category'] !== $filter_category) continue;
                        ?>
                        <tr>
                            <td><?= date('M j, Y', strtotime($donation['created_at'])) ?></td>
                            <td>
                                <a href="case_detail.php?id=<?= $donation['case_id'] ?>" style="color: #3b82f6; text-decoration: none; font-weight: 500;">
                                    <?= htmlspecialchars($donation['title']) ?>
                                </a>
                                <div style="font-size: 0.75rem; color: #6b7280; margin-top: 0.25rem;">
                                    by <?= htmlspecialchars($donation['case_creator']) ?>
                                </div>
                            </td>
                            <td>
                                <span class="case-category"><?= ucfirst($donation['category']) ?></span>
                            </td>
                            <td>
                                <strong style="color: #10b981; font-size: 1rem;">UGX <?= format_money($donation['amount']) ?></strong>
                            </td>
                            <td><?= ucfirst(str_replace('_', ' ', $donation['payment_method'])) ?></td>
                            <td>
                                <span class="badge badge-<?= $donation['status'] ?>">
                                    <?= ucfirst($donation['status']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($donation['message']): ?>
                                    <span style="font-style: italic; color: #6b7280; font-size: 0.875rem;">
                                        "<?= htmlspecialchars(substr($donation['message'], 0, 50)) ?><?= strlen($donation['message']) > 50 ? '...' : '' ?>"
                                    </span>
                                <?php else: ?>
                                    <span style="color: #9ca3af;">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="case_detail.php?id=<?= $donation['case_id'] ?>" class="btn btn-sm btn-primary">View Case</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Impact Summary -->
        <div style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); color: white; padding: 2rem; border-radius: 12px; margin-top: 2rem; text-align: center;">
            <h3 style="color: white; margin-bottom: 1rem;">Your Impact</h3>
            <p style="opacity: 0.95; font-size: 1.125rem; line-height: 1.8;">
                Thank you for your generosity! You've donated <strong style="color: white;">UGX <?= format_money($total_donated) ?></strong> 
                across <strong style="color: white;"><?= $total_cases_supported ?></strong> different cases, making a real difference 
                in the lives of persons with disabilities. Your kindness is changing lives!
            </p>
            <div style="margin-top: 1.5rem;">
                <a href="browse_cases.php" class="btn" style="background: white; color: #3b82f6;">Continue Supporting</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
