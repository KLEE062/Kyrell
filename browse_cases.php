<?php
require_once 'database.php';
require_once 'functions.php';

$category = isset($_GET['category']) ? sanitize($_GET['category']) : '';
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$status = isset($_GET['status']) ? sanitize($_GET['status']) : 'verified';

$query = "SELECT c.*, u.full_name 
    FROM cases c 
    JOIN users u ON c.creator_id = u.user_id 
    WHERE 1=1";

$params = [];

if ($status) {
    $query .= " AND c.status = ?";
    $params[] = $status;
}

if ($category) {
    $query .= " AND c.category = ?";
    $params[] = $category;
}

if ($search) {
    $query .= " AND (c.title LIKE ? OR c.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= " ORDER BY c.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$cases = $stmt->fetchAll();

$page_title = 'Browse Cases';
include 'header.php';
?>

<div class="container">
    <h1 style="margin: 2rem 0 1rem;">Browse Cases</h1>
    <p style="color: #6b7280; margin-bottom: 2rem;">Find and support cases that matter to you</p>
    
    <div class="filters">
        <form method="GET" style="display: flex; gap: 1rem; flex-wrap: wrap; width: 100%;">
            <input type="text" name="search" placeholder="Search cases..." value="<?= htmlspecialchars($search) ?>" style="flex: 1; min-width: 250px; padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 6px;">
            
            <select name="category" style="padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 6px;">
                <option value="">All Categories</option>
                <option value="medical" <?= $category === 'medical' ? 'selected' : '' ?>>Medical</option>
                <option value="education" <?= $category === 'education' ? 'selected' : '' ?>>Education</option>
                <option value="equipment" <?= $category === 'equipment' ? 'selected' : '' ?>>Equipment</option>
                <option value="livelihood" <?= $category === 'livelihood' ? 'selected' : '' ?>>Livelihood</option>
                <option value="other" <?= $category === 'other' ? 'selected' : '' ?>>Other</option>
            </select>
            
            <?php if (is_admin()): ?>
            <select name="status" style="padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 6px;">
                <option value="">All Statuses</option>
                <option value="open" <?= $status === 'open' ? 'selected' : '' ?>>Open</option>
                <option value="verified" <?= $status === 'verified' ? 'selected' : '' ?>>Verified</option>
                <option value="in_progress" <?= $status === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                <option value="closed" <?= $status === 'closed' ? 'selected' : '' ?>>Closed</option>
            </select>
            <?php endif; ?>
            
            <button type="submit" class="btn btn-primary">Search</button>
            <a href="browse_cases.php" class="btn btn-outline">Clear Filters</a>
        </form>
    </div>
    
    <?php if (empty($cases)): ?>
        <div style="text-align: center; padding: 3rem; background: white; border-radius: 12px; margin-top: 2rem;">
            <p style="color: #6b7280; font-size: 1.125rem;">No cases found matching your criteria.</p>
            <a href="browse_cases.php" class="btn btn-primary" style="margin-top: 1rem;">View All Cases</a>
        </div>
    <?php else: ?>
        <div style="margin: 1rem 0; color: #6b7280;">
            Found <?= count($cases) ?> case(s)
        </div>
        
        <div class="cases-grid">
            <?php foreach ($cases as $case): 
                $progress = $case['target_amount'] > 0 ? ($case['received_amount'] / $case['target_amount']) * 100 : 0;
            ?>
            <div class="case-card">
                <?php if ($case['cover_image']): ?>
                    <img src="uploads/<?= htmlspecialchars($case['cover_image']) ?>" alt="<?= htmlspecialchars($case['title']) ?>" class="case-image">
                <?php else: ?>
                    <div class="case-image case-image-fallback">
                        <div class="fallback-icon">🤝</div>
                    </div>
                <?php endif; ?>
                
                <div class="case-content">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                        <span class="case-category"><?= ucfirst($case['category']) ?></span>
                        <span class="badge badge-<?= $case['status'] ?>"><?= ucfirst($case['status']) ?></span>
                    </div>
                    
                    <h3 class="case-title"><?= htmlspecialchars($case['title']) ?></h3>
                    <p style="font-size: 0.875rem; color: #6b7280; margin-bottom: 0.5rem;">
                        By <?= htmlspecialchars($case['full_name']) ?>
                        <?php if ($case['location']): ?>
                            • <?= htmlspecialchars($case['location']) ?>
                        <?php endif; ?>
                    </p>
                    <p class="case-description"><?= htmlspecialchars($case['short_description'] ?: substr($case['description'], 0, 100) . '...') ?></p>
                    
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?= min($progress, 100) ?>%"></div>
                    </div>
                    
                    <div class="case-stats">
                        <div>
                            <strong>UGX <?= format_money($case['received_amount']) ?></strong>
                            <span style="color: #6b7280;"> of UGX <?= format_money($case['target_amount']) ?></span>
                        </div>
                        <div style="color: #6b7280; font-size: 0.875rem;">
                            <?= time_ago($case['created_at']) ?>
                        </div>
                    </div>
                    
                    <a href="case_detail.php?id=<?= $case['case_id'] ?>" class="btn btn-primary btn-block">View Details</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
