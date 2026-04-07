<?php
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Get unread count
$count = $conn->query("SELECT COUNT(*) as cnt FROM notifications WHERE user_id = $user_id AND is_read = 0")->fetch_assoc()['cnt'];

// Get recent notifications
$notifications = $conn->query("SELECT * FROM notifications WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 10");

$notif_list = [];
while($notif = $notifications->fetch_assoc()) {
    $notif_list[] = $notif;
}

echo json_encode([
    'unread_count' => $count,
    'notifications' => $notif_list
]);
?>