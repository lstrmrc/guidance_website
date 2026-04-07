<?php
require_once 'config.php';

function checkAuth() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: " . BASE_URL . "login.php");
        exit();
    }
}

function checkAdmin() {
    checkAuth();
    if ($_SESSION['role'] != 'admin') {
        header("Location: " . BASE_URL . "student/dashboard.php");
        exit();
    }
}

function checkStudent() {
    checkAuth();
    if ($_SESSION['role'] != 'student') {
        header("Location: " . BASE_URL . "admin/dashboard.php");
        exit();
    }
}

function getUser($conn, $user_id) {
    $sql = "SELECT * FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}
?>