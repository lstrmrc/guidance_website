<?php
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'guidance_system');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set timezone
date_default_timezone_set('Asia/Manila');

// Base URL
define('BASE_URL', 'http://localhost/guidance_system/');

// Email configuration
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-app-password');

// Function to send email notifications
function sendEmailNotification($to, $subject, $message) {
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= 'From: OLSHCO Guidance Office <guidance@olshco.edu.ph>' . "\r\n";
    
    return mail($to, $subject, $message, $headers);
}

// Function to log activities
function logActivity($user_id, $action, $details) {
    global $conn;
    $timestamp = date('Y-m-d H:i:s');
    $sql = "INSERT INTO activity_logs (user_id, action, details, timestamp) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isss", $user_id, $action, $details, $timestamp);
    $stmt->execute();
}
?>  