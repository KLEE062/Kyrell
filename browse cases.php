<?php
// browse_cases.php
require_once 'header.php';

// Get filter parameters
$category = $_GET['category'] ?? '';
$status = $_GET['status'] ?? 'verified';
$search = $_GET['search'] ?? '';

// Build query
$sql = "SELECT c.*, u.full_name as creator_name 
        FROM cases c 
        JOIN users u ON c.creator_id = u.user_id 
        WHERE 1=1";
$params = [];

if ($category) {
    $sql .= " AND c.category = ?";
    $params[] = $category;
}

if ($status) {
    $sql .= " AND c.status = ?";
    $params[] = $status;
}

if ($search) {
    $sql .= " AND (c.title LIKE ? OR c.short_description LIKE ? OR c.description LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

$sql .= " ORDER BY c.created_at DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $cases = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Browse cases error: " . $e->getMessage());
    $cases = [];
}
?>

<div style="max-width: 1200px; margin: 0 auto;">
    <h1>Browse Cases</h1>
    <p>Discover stories that need your support</p>

    <!-- Filters -->
    <div class="card" style="margin-bottom: 2rem;">
        <h3>Filter Cases</h3>
        <form method="GET" action="">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                <div class="form-group">
                    <label class="form-label" for="category">Category</label>
                    <select class="form-select" id="category" name="category">
                        <option value="">All Categories</option>
                        <option value="medical" <?= $category === 'medical' ? 'selected' : '' ?>>Medical</option>
                        <option value="education" <?= $category === 'education' ? 'selected' : '' ?>>Education</option>
                        <option value="equipment" <?= $category === 'equipment' ? 'selected' : '' ?>>Equipment</option>
                        <option value="livelihood" <?= $category === 'livelihood' ? 'selected' : '' ?>>Livelihood</option>
                        <option value="other" <?= $category === 'other' ? 'selected' : '' ?>>Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="status">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="verified" <?= $status === 'verified' ? 'selected' : '' ?>>Verified</option>
                        <option value="open" <?= $status === 'open' ? 'selected' : '' ?>>Open</option>
                        <option value="in_progress" <?= $status === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                        <option value="" <?= $status === '' ? 'selected' : '' ?>>All Status</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="search">Search</label>
                    <input type="text" class="form-input" id="search" name="search" placeholder="Search cases..." 
                           value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            
            <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                <button type="submit" class="btn">Apply Filters</button>
                <a href="browse_cases.php" class="btn btn-secondary">Clear Filters</a>
            </div>
        </form>
    </div>

    <!-- Cases Grid -->
    <?php if ($cases): ?>
        <div class="card-grid">
            <?php foreach ($cases as $case): 
                $progress = $case['target_amount'] > 0 ? ($case['received_amount'] / $case['target_amount']) * 100 : 0;
                $status_colors = [
                    'open' => 'var(--warning)',
                    'verified' => 'var(--success)',
                    'in_progress' => 'var(--primary)',
                    'closed' => 'var(--secondary)'
                ];
            ?>
                <div class="card">
                    <?php if ($case['cover_image']): ?>
                        <img src="uploads/cases/<?= $case['cover_image'] ?>" alt="<?= $case['title'] ?>" 
                             style="width:100%; height:200px; object-fit:cover; border-radius:8px; margin-bottom:1rem;">
                    <?php else: ?>
                        <div style="width:100%; height:200px; background:var(--border); border-radius:8px; margin-bottom:1rem; display:flex; align-items:center; justify-content:center;">
                            <i class="fas fa-image" style="font-size: 3rem; color: var(--text-light);"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 0.5rem;">
                        <h3 style="margin: 0; flex: 1;"><?= htmlspecialchars($case['title']) ?></h3>
                        <span style="background: <?= $status_colors[$case['status']] ?? 'var(--secondary)' ?>; color: white; padding: 0.25rem 0.5rem; border-radius: 12px; font-size: 0.8rem; text-transform: capitalize;">
                            <?= str_replace('_', ' ', $case['status']) ?>
                        </span>
                    </div>
                    
                    <p class="text-muted" style="margin-bottom: 0.5rem;">
                        <i class="fas fa-user"></i> By <?= htmlspecialchars($case['creator_name']) ?>
                        <?php if ($case['location']): ?>
                            <br><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($case['location']) ?>
                        <?php endif; ?>
                    </p>
                    
                    <p style="margin-bottom: 1rem;"><?= htmlspecialchars($case['short_description']) ?></p>
                    
                    <div style="margin-bottom: 1rem;">
                        <span style="background: var(--border); padding: 0.25rem 0.5rem; border-radius: 12px; font-size: 0.8rem;">
                            <?= ucfirst($case['category']) ?>
                        </span>
                    </div>
                    
                    <div class="progress" style="height: 8px; background: #e2e8f0; border-radius:4px; margin:1rem 0;">
                        <div class="progress-bar" style="height:100%; background:var(--primary); border-radius:4px; width:<?= min($progress, 100) ?>%;"></div>
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; margin-bottom: 1rem; font-size: 0.9rem;">
                        <span><strong>$<?= number_format($case['received_amount'], 2) ?></strong> raised</span>
                        <span>Goal: <strong>$<?= number_format($case['target_amount'], 2) ?></strong></span>
                    </div>
                    
                    <a href="donation.php?case_id=<?= $case['case_id'] ?>" class="btn" style="width:100%;">
                        <i class="fas fa-hand-holding-heart"></i> Support This Case
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="card" style="text-align: center; padding: 3rem;">
            <i class="fas fa-search" style="font-size: 3rem; color: var(--text-light); margin-bottom: 1rem;"></i>
            <h3>No Cases Found</h3>
            <p>No cases match your current filters. Try adjusting your search criteria.</p>
            <a href="browse_cases.php" class="btn">View All Cases</a>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>