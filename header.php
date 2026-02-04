<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? $page_title . ' - Help Us' : 'Help Us - PWD Assistance Platform' ?></title>
    <link rel="stylesheet" href="style.css">
    <?php if (isset($page_css)): ?>
        <link rel="stylesheet" href="css/<?= $page_css ?>.css">
    <?php endif; ?>
</head>
<body>
    <nav class="navbar">
        <div class="container nav-container">
            <a href="index.php" class="logo">
                <span class="logo-icon">🤝</span>
                <span class="logo-text">Help Us</span>
            </a>
            
            <button class="nav-toggle" id="navToggle">
                <span></span>
                <span></span>
                <span></span>
            </button>
            
            <ul class="nav-menu" id="navMenu">
                <li><a href="index.php" class="nav-link">Home</a></li>
                <li><a href="browse_cases.php" class="nav-link">Browse Cases</a></li>
                <li><a href="about_us.php" class="nav-link">About Us</a></li>
                <li><a href="contact.php" class="nav-link">Contact</a></li>
                
                <?php if (is_logged_in()): ?>
                    <?php if (is_admin()): ?>
                        <li><a href="admin_dashboard.php" class="nav-link">Admin Dashboard</a></li>
                        <li><a href="admin_users.php" class="nav-link">User Management</a></li>
                    <?php endif; ?>
                    
                    <?php if (is_pwd()): ?>
                        <li><a href="create_case.php" class="nav-link">Create Case</a></li>
                    <?php endif; ?>
                    
                    <?php if (is_donor()): ?>
                        <li><a href="my_donations.php" class="nav-link">My Donations</a></li>
                    <?php endif; ?>
                    
                    <li class="dropdown">
                        <a href="#" class="nav-link dropdown-toggle">
                            <?php if (!empty($_SESSION['profile_image'])): ?>
                                <img src="uploads/<?= htmlspecialchars($_SESSION['profile_image']) ?>" alt="Profile" class="nav-avatar">
                            <?php endif; ?>
                            <?= htmlspecialchars($_SESSION['full_name']) ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a href="profile.php">My Profile</a></li>
                            <?php if (is_pwd()): ?>
                                <li><a href="create_case.php">Create Case</a></li>
                            <?php endif; ?>
                            <?php if (is_donor()): ?>
                                <li><a href="my_donations.php">My Donations</a></li>
                                <li><a href="browse_cases.php">Browse Cases</a></li>
                            <?php endif; ?>
                            <li><a href="logout.php">Logout</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li><a href="login.php" class="nav-link">Login</a></li>
                    <li><a href="register.php" class="btn btn-gradient-green">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
    
    <?php if ($flash): ?>
        <div class="flash-message flash-<?= $flash['type'] ?>" id="flashMessage">
            <div class="container">
                <p><?= htmlspecialchars($flash['message']) ?></p>
                <button class="flash-close" onclick="this.parentElement.style.display='none'">&times;</button>
            </div>
        </div>
    <?php endif; ?>
    
    <main>
