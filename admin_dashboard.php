<?php
require_once 'database.php';
require_once 'functions.php';

require_role('admin');

$stats = [];
$stats['total_users'] = $conn->query("SELECT COUNT(*) FROM users")->fetchColumn();
$stats['total_pwd'] = $conn->query("SELECT COUNT(*) FROM users WHERE role='pwd'")->fetchColumn();
$stats['total_donors'] = $conn->query("SELECT COUNT(*) FROM users WHERE role='donor'")->fetchColumn();
$stats['total_cases'] = $conn->query("SELECT COUNT(*) FROM cases")->fetchColumn();
$stats['open_cases'] = $conn->query("SELECT COUNT(*) FROM cases WHERE status='open'")->fetchColumn();
$stats['verified_cases'] = $conn->query("SELECT COUNT(*) FROM cases WHERE status='verified'")->fetchColumn();
$stats['total_donations'] = $conn->query("SELECT COALESCE(SUM(amount), 0) FROM donations WHERE status='confirmed'")->fetchColumn();
$stats['pending_contacts'] = $conn->query("SELECT COUNT(*) FROM contacts WHERE is_handled=0")->fetchColumn();

$recent_cases = $conn->query("SELECT c.*, u.full_name FROM cases c JOIN users u ON c.creator_id = u.user_id ORDER BY c.created_at DESC LIMIT 10")->fetchAll();
$recent_donations = $conn->query("SELECT d.*, c.title FROM donations d JOIN cases c ON d.case_id = c.case_id ORDER BY d.created_at DESC LIMIT 10")->fetchAll();
$recent_contacts = $conn->query("SELECT * FROM contacts WHERE is_handled=0 ORDER BY created_at DESC LIMIT 10")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['verify_case'])) {
        $case_id = (int)$_POST['case_id'];
        $stmt = $conn->prepare("UPDATE cases SET status='verified' WHERE case_id=?");
        $stmt->execute([$case_id]);
        log_activity($conn, $_SESSION['user_id'], 'case_verified', "Case ID: $case_id");
        set_flash('success', 'Case verified successfully');
        redirect('admin_dashboard.php');
    }
    
    if (isset($_POST['mark_contact_handled'])) {
        $contact_id = (int)$_POST['contact_id'];
        $stmt = $conn->prepare("UPDATE contacts SET is_handled=1 WHERE contact_id=?");
        $stmt->execute([$contact_id]);
        log_activity($conn, $_SESSION['user_id'], 'contact_handled', "Contact ID: $contact_id");
        set_flash('success', 'Contact marked as handled');
        redirect('admin_dashboard.php');
    }
}

$page_title = 'Admin Dashboard';
include 'header.php';
?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <h1>Admin Dashboard</h1>
        <a href="admin_users.php" class="btn btn-primary">👥 Manage Users</a>
    </div>
    
    <div class="stats-grid">
        <div class="stat-card">
            <h3><?= $stats['total_users'] ?></h3>
            <p>Total Users</p>
        </div>
        <div class="stat-card">
            <h3><?= $stats['total_pwd'] ?></h3>
            <p>PWD Users</p>
        </div>
        <div class="stat-card">
            <h3><?= $stats['total_donors'] ?></h3>
            <p>Donors</p>
        </div>
        <div class="stat-card">
            <h3><?= $stats['total_cases'] ?></h3>
            <p>Total Cases</p>
        </div>
        <div class="stat-card">
            <h3><?= $stats['open_cases'] ?></h3>
            <p>Open Cases</p>
        </div>
        <div class="stat-card">
            <h3><?= $stats['verified_cases'] ?></h3>
            <p>Verified Cases</p>
        </div>
        <div class="stat-card">
            <h3>UGX <?= format_money($stats['total_donations']) ?></h3>
            <p>Total Donations</p>
        </div>
        <div class="stat-card">
            <h3><?= $stats['pending_contacts'] ?></h3>
            <p>Pending Contacts</p>
        </div>
    </div>
    
    <div class="admin-sections">
        <section class="admin-section">
            <h2>Recent Cases Requiring Verification</h2>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Creator</th>
                            <th>Category</th>
                            <th>Target</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_cases as $case): ?>
                        <tr>
                            <td><?= $case['case_id'] ?></td>
                            <td><a href="case_detail.php?id=<?= $case['case_id'] ?>"><?= htmlspecialchars($case['title']) ?></a></td>
                            <td><?= htmlspecialchars($case['full_name']) ?></td>
                            <td><?= ucfirst($case['category']) ?></td>
                            <td>UGX <?= format_money($case['target_amount']) ?></td>
                            <td><span class="badge badge-<?= $case['status'] ?>"><?= ucfirst($case['status']) ?></span></td>
                            <td><?= time_ago($case['created_at']) ?></td>
                            <td>
                                <?php if ($case['status'] === 'open'): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="case_id" value="<?= $case['case_id'] ?>">
                                    <button type="submit" name="verify_case" class="btn btn-sm btn-success">Verify</button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
        
        <section class="admin-section">
            <h2>Recent Donations</h2>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Case</th>
                            <th>Donor</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_donations as $donation): ?>
                        <tr>
                            <td><?= $donation['donation_id'] ?></td>
                            <td><?= htmlspecialchars($donation['title']) ?></td>
                            <td><?= htmlspecialchars($donation['donor_name'] ?? 'Anonymous') ?></td>
                            <td>UGX <?= format_money($donation['amount']) ?></td>
                            <td><?= ucfirst(str_replace('_', ' ', $donation['payment_method'])) ?></td>
                            <td><span class="badge badge-<?= $donation['status'] ?>"><?= ucfirst($donation['status']) ?></span></td>
                            <td><?= time_ago($donation['created_at']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
        
        <section class="admin-section">
            <h2>Pending Contact Messages</h2>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Subject</th>
                            <th>Message</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_contacts as $contact): ?>
                        <tr>
                            <td><?= $contact['contact_id'] ?></td>
                            <td><?= htmlspecialchars($contact['name']) ?></td>
                            <td><?= htmlspecialchars($contact['email']) ?></td>
                            <td><?= htmlspecialchars($contact['subject']) ?></td>
                            <td><?= htmlspecialchars(substr($contact['message'], 0, 50)) ?>...</td>
                            <td><?= time_ago($contact['created_at']) ?></td>
                            <td>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="contact_id" value="<?= $contact['contact_id'] ?>">
                                    <button type="submit" name="mark_contact_handled" class="btn btn-sm btn-primary">Mark Handled</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

<?php include 'footer.php'; ?>
