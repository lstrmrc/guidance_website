<?php
session_start();

// Log the logout activity if user was logged in
if (isset($_SESSION['user_id'])) {
    require_once 'includes/config.php';
    logActivity($_SESSION['user_id'], 'Logout', 'User logged out');
}

// Destroy session
session_destroy();

// Redirect to login page
header("Location: index.php");
exit();
?>