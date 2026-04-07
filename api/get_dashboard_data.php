<?php
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];
$is_admin = ($_SESSION['role'] == 'admin');

$data = [];

if ($is_admin) {
    // Admin stats
    $data['stats'] = [
        'total_students' => $conn->query("SELECT COUNT(*) as cnt FROM users WHERE role='student'")->fetch_assoc()['cnt'],
        'total_appointments' => $conn->query("SELECT COUNT(*) as cnt FROM appointments")->fetch_assoc()['cnt'],
        'completed' => $conn->query("SELECT COUNT(*) as cnt FROM appointments WHERE status='completed'")->fetch_assoc()['cnt'],
        'pending' => $conn->query("SELECT COUNT(*) as cnt FROM appointments WHERE status='pending'")->fetch_assoc()['cnt']
    ];
    
    // Recent schedules
    $schedules = $conn->query("SELECT s.*, 
                              (SELECT COUNT(*) FROM appointments WHERE schedule_id = s.id) as booked 
                              FROM schedules s 
                              ORDER BY s.schedule_date DESC 
                              LIMIT 10");
    
    $data['schedules'] = [];
    while($schedule = $schedules->fetch_assoc()) {
        $data['schedules'][] = $schedule;
    }
} else {
    // Student stats
    $data['stats'] = [
        'pending' => $conn->query("SELECT COUNT(*) as cnt FROM appointments WHERE student_id = $user_id AND status='pending'")->fetch_assoc()['cnt'],
        'confirmed' => $conn->query("SELECT COUNT(*) as cnt FROM appointments WHERE student_id = $user_id AND status='confirmed'")->fetch_assoc()['cnt'],
        'completed' => $conn->query("SELECT COUNT(*) as cnt FROM appointments WHERE student_id = $user_id AND status='completed'")->fetch_assoc()['cnt']
    ];
    
    // Available schedules
    $schedules = $conn->query("SELECT s.*, 
                              (SELECT COUNT(*) FROM appointments WHERE schedule_id = s.id) as booked 
                              FROM schedules s 
                              WHERE s.status = 'available' 
                              AND s.schedule_date >= CURDATE()
                              ORDER BY s.schedule_date 
                              LIMIT 10");
    
    $data['schedules'] = [];
    while($schedule = $schedules->fetch_assoc()) {
        $data['schedules'][] = $schedule;
    }
}

echo json_encode($data);
?>