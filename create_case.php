<?php
require_once 'database.php';
require_once 'functions.php';

require_role('pwd');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title'] ?? '');
    $short_description = sanitize($_POST['short_description'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $category = sanitize($_POST['category'] ?? '');
    $target_amount = (float)($_POST['target_amount'] ?? 0);
    $location = sanitize($_POST['location'] ?? '');
    
    if (empty($title)) $errors[] = 'Title is required';
    if (empty($description)) $errors[] = 'Description is required';
    if (!in_array($category, ['medical', 'education', 'equipment', 'livelihood', 'other'])) $errors[] = 'Invalid category';
    if ($target_amount <= 0) $errors[] = 'Target amount must be greater than 0';
    
    $cover_image = null;
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
        $upload_result = upload_file($_FILES['cover_image']);
        if ($upload_result['success']) {
            $cover_image = $upload_result['filename'];
        } else {
            $errors[] = $upload_result['error'];
        }
    }
    
    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO cases (creator_id, title, short_description, description, category, target_amount, cover_image, location, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'open')");
        
        if ($stmt->execute([$_SESSION['user_id'], $title, $short_description, $description, $category, $target_amount, $cover_image, $location])) {
            $case_id = $conn->lastInsertId();
            log_activity($conn, $_SESSION['user_id'], 'case_created', "Case ID: $case_id, Title: $title");
            set_flash('success', 'Your case has been created and is pending verification.');
            redirect('case_detail.php?id=' . $case_id);
        } else {
            $errors[] = 'Failed to create case. Please try again.';
        }
    }
}

$page_title = 'Create Case';
include 'header.php';
?>

<div class="container">
    <div style="max-width: 800px; margin: 2rem auto;">
        <h1 style="margin-bottom: 1rem;">Create a New Case</h1>
        <p style="color: #6b7280; margin-bottom: 2rem;">
            Share your story and needs with potential donors. Your case will be reviewed by our admin team before being published.
        </p>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $error): ?>
                    <p><?= $error ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <div style="background: white; padding: 2rem; border-radius: 12px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="title">Case Title *</label>
                    <input type="text" id="title" name="title" value="<?= $_POST['title'] ?? '' ?>" placeholder="e.g., Help Me Get a Wheelchair" required>
                    <small style="color: #6b7280;">A clear, descriptive title for your case</small>
                </div>
                
                <div class="form-group">
                    <label for="category">Category *</label>
                    <select id="category" name="category" required>
                        <option value="">Select a category</option>
                        <option value="medical" <?= ($_POST['category'] ?? '') === 'medical' ? 'selected' : '' ?>>Medical</option>
                        <option value="education" <?= ($_POST['category'] ?? '') === 'education' ? 'selected' : '' ?>>Education</option>
                        <option value="equipment" <?= ($_POST['category'] ?? '') === 'equipment' ? 'selected' : '' ?>>Equipment</option>
                        <option value="livelihood" <?= ($_POST['category'] ?? '') === 'livelihood' ? 'selected' : '' ?>>Livelihood</option>
                        <option value="other" <?= ($_POST['category'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="short_description">Short Description (Optional)</label>
                    <input type="text" id="short_description" name="short_description" value="<?= $_POST['short_description'] ?? '' ?>" maxlength="300" placeholder="A brief summary of your case">
                    <small style="color: #6b7280;">This will appear on case cards (max 300 characters)</small>
                </div>
                
                <div class="form-group">
                    <label for="description">Full Description *</label>
                    <textarea id="description" name="description" rows="8" required placeholder="Tell your story in detail. Explain your situation, why you need help, and how the funds will be used."><?= $_POST['description'] ?? '' ?></textarea>
                    <small style="color: #6b7280;">Be detailed and honest. This helps donors understand your needs.</small>
                </div>
                
                <div class="form-group">
                    <label for="target_amount">Target Amount (UGX) *</label>
                    <input type="number" id="target_amount" name="target_amount" value="<?= $_POST['target_amount'] ?? '' ?>" min="1000" step="1000" required placeholder="e.g., 500000">
                    <small style="color: #6b7280;">How much do you need to raise?</small>
                </div>
                
                <div class="form-group">
                    <label for="location">Location (Optional)</label>
                    <input type="text" id="location" name="location" value="<?= $_POST['location'] ?? '' ?>" placeholder="e.g., Kampala, Uganda">
                </div>
                
                <div class="form-group">
                    <label for="cover_image">Cover Image (Optional)</label>
                    <input type="file" id="cover_image" name="cover_image" accept="image/*">
                    <small style="color: #6b7280;">Upload a photo that represents your case (max 5MB)</small>
                </div>
                
                <div style="background: #eff6ff; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
                    <h4 style="margin-bottom: 0.5rem; color: #1e40af;">📋 Before You Submit</h4>
                    <ul style="margin-left: 1.5rem; color: #374151; line-height: 1.8;">
                        <li>Make sure all information is accurate and truthful</li>
                        <li>Your case will be reviewed by our admin team</li>
                        <li>You'll be notified once your case is verified</li>
                        <li>Only verified cases appear to donors</li>
                    </ul>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">Submit Case for Review</button>
            </form>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
