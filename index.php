<?php
require_once 'database.php';
require_once 'functions.php';

$stats = [];
$stats['total_cases'] = $conn->query("SELECT COUNT(*) FROM cases WHERE status='verified'")->fetchColumn();
$stats['total_donations'] = $conn->query("SELECT COALESCE(SUM(amount), 0) FROM donations WHERE status='confirmed'")->fetchColumn();
$stats['total_donors'] = $conn->query("SELECT COUNT(DISTINCT donor_id) FROM donations WHERE donor_id IS NOT NULL")->fetchColumn();
$stats['total_pwd'] = $conn->query("SELECT COUNT(*) FROM users WHERE role='pwd'")->fetchColumn();

$featured_cases = $conn->query("SELECT c.*, u.full_name 
    FROM cases c 
    JOIN users u ON c.creator_id = u.user_id 
    WHERE c.status='verified' 
    ORDER BY c.created_at DESC 
    LIMIT 6")->fetchAll();

$page_title = 'Home';
$page_css = 'index';
include 'header.php';
?>

<section class="hero">
    <div class="container">
        <h1>Help Us Make a Difference</h1>
        <p>Connecting persons with disabilities to caring donors who want to help</p>
        <div>
            <a href="browse_cases.php" class="btn btn-gradient-blue">Browse Cases</a>
            <?php if (!is_logged_in()): ?>
                <a href="register.php" class="btn btn-outline btn-gradient-green">Get Started</a>
            <?php elseif (is_pwd()): ?>
                <a href="create_case.php" class="btn btn-gradient-green">Create a Case</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<div class="container">
    <section style="margin: 3rem 0;">
        <h2 style="text-align: center; margin-bottom: 2rem; font-size: 2rem;">Our Impact</h2>
        <div class="stats-grid">
            <div class="stat-card frame-blue">
                <h3><?= $stats['total_cases'] ?></h3>
                <p>Active Cases</p>
            </div>
            <div class="stat-card frame-green">
                <h3>UGX <?= format_money($stats['total_donations']) ?></h3>
                <p>Total Donations</p>
            </div>
            <div class="stat-card glass-card">
                <h3><?= $stats['total_donors'] ?></h3>
                <p>Generous Donors</p>
            </div>
            <div class="stat-card accent-frame">
                <h3><?= $stats['total_pwd'] ?></h3>
                <p>PWDs Registered</p>
            </div>
        </div>
    </section>
    
    <section style="margin: 3rem 0;">
        <h2 style="text-align: center; margin-bottom: 2rem; font-size: 2rem;">Featured Cases</h2>
        
        <?php if (empty($featured_cases)): ?>
            <div style="text-align: center; padding: 3rem; background: white; border-radius: 12px;">
                <p style="color: #6b7280; font-size: 1.125rem;">No cases available yet. Check back soon!</p>
                <?php if (is_pwd()): ?>
                    <a href="create_case.php" class="btn btn-primary" style="margin-top: 1rem;">Create Your First Case</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="cases-grid">
                <?php foreach ($featured_cases as $case): 
                    $progress = $case['target_amount'] > 0 ? ($case['received_amount'] / $case['target_amount']) * 100 : 0;
                ?>
                <div class="case-card">
                    <?php if ($case['cover_image']): ?>
                        <img src="uploads/<?= htmlspecialchars($case['cover_image']) ?>" alt="<?= htmlspecialchars($case['title']) ?>" class="case-image">
                    <?php else: ?>
                        <div class="case-image" style="display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); color: white; font-size: 3rem;">
                            🤝
                        </div>
                    <?php endif; ?>
                    
                    <div class="case-content">
                        <span class="case-category"><?= ucfirst($case['category']) ?></span>
                        <h3 class="case-title"><?= htmlspecialchars($case['title']) ?></h3>
                        <p class="case-description"><?= htmlspecialchars($case['short_description'] ?: substr($case['description'], 0, 100) . '...') ?></p>
                        
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?= min($progress, 100) ?>%"></div>
                        </div>
                        
                        <div class="case-stats">
                            <div>
                                <strong>UGX <?= format_money($case['received_amount']) ?></strong>
                                <span style="color: #6b7280;"> raised of UGX <?= format_money($case['target_amount']) ?></span>
                            </div>
                        </div>
                        
                        <a href="case_detail.php?id=<?= $case['case_id'] ?>" class="btn btn-primary btn-block">View Details</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div style="text-align: center; margin-top: 2rem;">
                <a href="browse_cases.php" class="btn btn-outline">View All Cases</a>
            </div>
        <?php endif; ?>
    </section>
    
    <section style="margin: 3rem 0; background: white; padding: 3rem; border-radius: 12px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
        <h2 style="text-align: center; margin-bottom: 2rem; font-size: 2rem;">How It Works</h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 2rem;">
            <div style="text-align: center;">
                <div style="font-size: 3rem; margin-bottom: 1rem;">📝</div>
                <h3 style="margin-bottom: 0.5rem;">1. Create Account</h3>
                <p style="color: #6b7280;">Register as a PWD or donor</p>
            </div>
            <div style="text-align: center;">
                <div style="font-size: 3rem; margin-bottom: 1rem;">📢</div>
                <h3 style="margin-bottom: 0.5rem;">2. Post/Browse Cases</h3>
                <p style="color: #6b7280;">PWDs post needs, donors browse</p>
            </div>
            <div style="text-align: center;">
                <div style="font-size: 3rem; margin-bottom: 1rem;">💝</div>
                <h3 style="margin-bottom: 0.5rem;">3. Donate</h3>
                <p style="color: #6b7280;">Donors contribute to cases</p>
            </div>
            <div style="text-align: center;">
                <div style="font-size: 3rem; margin-bottom: 1rem;">🎉</div>
                <h3 style="margin-bottom: 0.5rem;">4. Make Impact</h3>
                <p style="color: #6b7280;">Lives are changed together</p>
            </div>
        </div>
    </section>
</div>

<?php include 'footer.php'; ?>
