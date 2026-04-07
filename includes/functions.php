<?php
require_once 'config.php';

// Course names mapping
function getCourseName($code) {
    $courses = [
        'BSIT' => 'BS Information Technology',
        'HM' => 'Hospitality Management',
        'CRIM' => 'Criminology',
        'OAD' => 'Office Administration',
        'EDUC' => 'Education'
    ];
    return $courses[$code] ?? $code;
}

// Format date
function formatDate($date, $format = 'M d, Y') {
    return date($format, strtotime($date));
}

// Format time
function formatTime($time, $format = 'h:i A') {
    return date($format, strtotime($time));
}

// Get status badge class
function getStatusClass($status) {
    $classes = [
        'pending' => 'status-pending',
        'confirmed' => 'status-confirmed',
        'completed' => 'status-completed',
        'cancelled' => 'status-cancelled',
        'available' => 'status-available'
    ];
    return $classes[$status] ?? 'status-default';
}

// Calculate available slots
function getAvailableSlots($max, $booked) {
    return $max - $booked;
}

// Check if schedule is bookable
function isBookable($schedule) {
    $available = getAvailableSlots($schedule['max_students'], $schedule['booked']);
    return $schedule['status'] == 'available' && 
           strtotime($schedule['schedule_date']) >= strtotime(date('Y-m-d')) && 
           $available > 0;
}

// Get user's full name
function getUserName($user) {
    return $user['first_name'] . ' ' . $user['last_name'];
}

// Sanitize output
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// Generate random string
function generateRandomString($length = 10) {
    return bin2hex(random_bytes($length));
}

// Validate date range
function validateDateRange($start, $end) {
    return strtotime($end) > strtotime($start);
}

// Get time ago
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 2592000) return floor($diff / 86400) . ' days ago';
    
    return date('M d, Y', $time);
}
?>