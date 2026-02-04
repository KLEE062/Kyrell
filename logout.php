<?php
require_once 'functions.php';

if (is_logged_in()) {
    require_once 'database.php';
    log_activity($conn, $_SESSION['user_id'], 'user_logout', 'User logged out');
}

session_unset();
session_destroy();

setcookie(session_name(), '', time() - 3600, '/');

redirect('index.php');
?>
