<?php
require_once 'database.php';
require_once 'functions.php';

require_role('admin');

$filter_role = isset($_GET['role']) ? sanitize($_GET['role']) : '';
$filter_verified = isset($_GET['verified']) ? sanitize($_GET['verified']) : '';
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['approve_user'])) {
        $user_id = (int)$_POST['user_id'];
        $stmt = $conn->prepare("UPDATE users SET is_verified = 1 WHERE user_id = ?");
        $stmt->execute([$user_id]);
        log_activity($conn, $_SESSION['user_id'], 'user_approved', "User ID: $user_id");
        set_flash('success', 'User approved successfully');
        redirect('admin_users.php');
    }
    
    if (isset($_POST['suspend_user'])) {
        $user_id = (int)$_POST['user_id'];
        $stmt = $conn->prepare("UPDATE users SET is_verified = 0 WHERE user_id = ?");
        $stmt->execute([$user_id]);
        log_activity($conn, $_SESSION['user_id'], 'user_suspended', "User ID: $user_id");
        set_flash('success', 'User suspended successfully');
        redirect('admin_users.php');
    }
    
    if (isset($_POST['delete_user'])) {
        $user_id = (int)$_POST['user_id'];
        
        if ($user_id === $_SESSION['user_id']) {
            set_flash('error', 'You cannot delete your own account');
            redirect('admin_users.php');
        }
        
        $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->execute([$user_id]);
        log_activity($conn, $_SESSION['user_id'], 'user_deleted', "User ID: $user_id");
        set_flash('success', 'User deleted successfully');
        redirect('admin_users.php');
    }
    
    if (isset($_POST['change_role'])) {
        $user_id = (int)$_POST['user_id'];
        $new_role = sanitize($_POST['new_role']);
        
        if ($user_id === $_SESSION['user_id']) {
            set_flash('error', 'You cannot change your own role');
            redirect('admin_users.php');
        }
        
        if (in_array($new_role, ['admin', 'pwd', 'donor'])) {
            $stmt = $conn->prepare("UPDATE users SET role = ? WHERE user_id = ?");
            $stmt->execute([$new_role, $user_id]);
            log_activity($conn, $_SESSION['user_id'], 'user_role_changed', "User ID: $user_id, New Role: $new_role");
            set_flash('success', 'User role updated successfully');
        }
        redirect('admin_users.php');
    }
}

$query = "SELECT * FROM users WHERE 1=1";
$params = [];

if ($filter_role) {
    $query .= " AND role = ?";
    $params[] = $filter_role;
}

if ($filter_verified !== '') {
    $query .= " AND is_verified = ?";
    $params[] = (int)$filter_verified;
}

if ($search) {
    $query .= " AND (full_name LIKE ? OR email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll();

$stats = [];
$stats['total_users'] = $conn->query("SELECT COUNT(*) FROM users")->fetchColumn();
$stats['pending_approval'] = $conn->query("SELECT COUNT(*) FROM users WHERE is_verified = 0")->fetchColumn();
$stats['verified_users'] = $conn->query("SELECT COUNT(*) FROM users WHERE is_verified = 1")->fetchColumn();
$stats['admins'] = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
$stats['pwds'] = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'pwd'")->fetchColumn();
$stats['donors'] = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'donor'")->fetchColumn();

$page_title = 'User Management';
include 'header.php';
?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin: 2rem 0 1rem;">
        <h1>User Management</h1>
        <a href="admin_dashboard.php" class="btn btn-outline">← Back to Dashboard</a>
    </div>
    
    <!-- Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <h3><?= $stats['total_users'] ?></h3>
            <p>Total Users</p>
        </div>
        <div class="stat-card" style="border-left: 4px solid #f59e0b;">
            <h3><?= $stats['pending_approval'] ?></h3>
            <p>Pending Approval</p>
        </div>
        <div class="stat-card" style="border-left: 4px solid #10b981;">
            <h3><?= $stats['verified_users'] ?></h3>
            <p>Verified Users</p>
        </div>
        <div class="stat-card">
            <h3><?= $stats['admins'] ?></h3>
            <p>Admins</p>
        </div>
        <div class="stat-card">
            <h3><?= $stats['pwds'] ?></h3>
            <p>PWDs</p>
        </div>
        <div class="stat-card">
            <h3><?= $stats['donors'] ?></h3>
            <p>Donors</p>
        </div>
    </div>
    
    <!-- Filters -->
    <div style="background: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1); margin: 2rem 0;">
        <form method="GET" class="filters">
            <input type="text" name="search" placeholder="Search by name or email..." value="<?= htmlspecialchars($search) ?>" style="flex: 1; min-width: 250px;">
            
            <select name="role">
                <option value="">All Roles</option>
                <option value="admin" <?= $filter_role === 'admin' ? 'selected' : '' ?>>Admin</option>
                <option value="pwd" <?= $filter_role === 'pwd' ? 'selected' : '' ?>>PWD</option>
                <option value="donor" <?= $filter_role === 'donor' ? 'selected' : '' ?>>Donor</option>
            </select>
            
            <select name="verified">
                <option value="">All Status</option>
                <option value="1" <?= $filter_verified === '1' ? 'selected' : '' ?>>Verified</option>
                <option value="0" <?= $filter_verified === '0' ? 'selected' : '' ?>>Pending Approval</option>
            </select>
            
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="admin_users.php" class="btn btn-outline">Clear</a>
        </form>
    </div>
    
    <div style="margin: 1rem 0; color: #6b7280;">
        Found <?= count($users) ?> user(s)
    </div>
    
    <!-- Users Table -->
    <div style="background: white; border-radius: 12px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1); overflow: hidden;">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Registered</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 3rem; color: #6b7280;">
                                No users found matching your criteria.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?= $user['user_id'] ?></td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                    <?php if ($user['profile_image']): ?>
                                        <img src="uploads/<?= htmlspecialchars($user['profile_image']) ?>" alt="Profile" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover;">
                                    <?php endif; ?>
                                    <strong><?= htmlspecialchars($user['full_name']) ?></strong>
                                    <?php if ($user['user_id'] === $_SESSION['user_id']): ?>
                                        <span class="badge badge-verified" style="font-size: 0.7rem;">You</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td><?= htmlspecialchars($user['phone'] ?: '-') ?></td>
                            <td>
                                <span class="badge badge-<?= $user['role'] === 'admin' ? 'verified' : 'open' ?>">
                                    <?= ucfirst($user['role']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($user['is_verified']): ?>
                                    <span class="badge badge-verified">✓ Verified</span>
                                <?php else: ?>
                                    <span class="badge badge-pending">⏳ Pending</span>
                                <?php endif; ?>
                            </td>
                            <td><?= time_ago($user['created_at']) ?></td>
                            <td>
                                <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                    <?php if (!$user['is_verified']): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="user_id" value="<?= $user['user_id'] ?>">
                                            <button type="submit" name="approve_user" class="btn btn-sm btn-success" title="Approve User">
                                                ✓ Approve
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="user_id" value="<?= $user['user_id'] ?>">
                                            <button type="submit" name="suspend_user" class="btn btn-sm" style="background: #f59e0b; color: white;" title="Suspend User" onclick="return confirm('Suspend this user?')">
                                                ⏸ Suspend
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <button type="button" class="btn btn-sm btn-primary" onclick="document.getElementById('roleModal<?= $user['user_id'] ?>').style.display='block'" title="Change Role">
                                        🔄 Role
                                    </button>
                                    
                                    <?php if ($user['user_id'] !== $_SESSION['user_id']): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="user_id" value="<?= $user['user_id'] ?>">
                                            <button type="submit" name="delete_user" class="btn btn-sm btn-danger" title="Delete User" onclick="return confirm('Delete this user permanently? This action cannot be undone!')">
                                                🗑 Delete
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Role Change Modal -->
                                <div id="roleModal<?= $user['user_id'] ?>" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; padding: 2rem;">
                                    <div style="max-width: 400px; margin: 5rem auto; background: white; padding: 2rem; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.2);">
                                        <h3 style="margin-bottom: 1rem;">Change User Role</h3>
                                        <p style="color: #6b7280; margin-bottom: 1.5rem;">
                                            Change role for: <strong><?= htmlspecialchars($user['full_name']) ?></strong>
                                        </p>
                                        
                                        <form method="POST">
                                            <input type="hidden" name="user_id" value="<?= $user['user_id'] ?>">
                                            
                                            <div class="form-group">
                                                <label for="new_role<?= $user['user_id'] ?>">New Role</label>
                                                <select id="new_role<?= $user['user_id'] ?>" name="new_role" class="form-control" required>
                                                    <option value="pwd" <?= $user['role'] === 'pwd' ? 'selected' : '' ?>>PWD (Person with Disability)</option>
                                                    <option value="donor" <?= $user['role'] === 'donor' ? 'selected' : '' ?>>Donor</option>
                                                    <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                                </select>
                                            </div>
                                            
                                            <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                                                <button type="submit" name="change_role" class="btn btn-primary" style="flex: 1;">Change Role</button>
                                                <button type="button" class="btn btn-outline" style="flex: 1;" onclick="document.getElementById('roleModal<?= $user['user_id'] ?>').style.display='none'">Cancel</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- User Details Section -->
    <?php if (!empty($users) && $filter_verified === '0'): ?>
    <div style="margin-top: 2rem; background: #fef3c7; padding: 1.5rem; border-radius: 12px; border-left: 4px solid #f59e0b;">
        <h3 style="margin-bottom: 0.5rem; color: #92400e;">⚠️ Pending Approvals</h3>
        <p style="color: #92400e; margin-bottom: 1rem;">
            There are <?= $stats['pending_approval'] ?> user(s) waiting for approval. Review and approve legitimate users to grant them full access to the platform.
        </p>
        <p style="color: #92400e; font-size: 0.875rem;">
            <strong>Note:</strong> Verify user information before approving to maintain platform integrity.
        </p>
    </div>
    <?php endif; ?>
</div>

<script>
// Close modal when clicking outside
window.onclick = function(event) {
    if (event.target.style && event.target.style.zIndex === '9999') {
        event.target.style.display = 'none';
    }
}
</script>

<?php include 'footer.php'; ?>
