<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

checkStudent();

$user_id = $_SESSION['user_id'];
$user = getUser($conn, $user_id);

// Get student's course, year, block
$student_course = $user['course'];
$student_year = $user['year_level'];
$student_block = $user['block'];

// Get all students in same course, year, block
$classmates = $conn->query("SELECT id, student_id, first_name, last_name, guidance_status, last_interview_date 
                           FROM users 
                           WHERE course = '$student_course' 
                           AND year_level = '$student_year' 
                           AND block = '$student_block' 
                           AND role = 'student'
                           ORDER BY last_name, first_name");

// Get completion statistics
$total_in_block = $classmates->num_rows;
$completed_in_block = $conn->query("SELECT COUNT(*) as cnt FROM users WHERE course = '$student_course' AND year_level = '$student_year' AND block = '$student_block' AND role='student' AND guidance_status='completed'")->fetch_assoc()['cnt'];
$pending_in_block = $conn->query("SELECT COUNT(*) as cnt FROM users WHERE course = '$student_course' AND year_level = '$student_year' AND block = '$student_block' AND role='student' AND guidance_status='pending'")->fetch_assoc()['cnt'];
$in_progress_in_block = $conn->query("SELECT COUNT(*) as cnt FROM users WHERE course = '$student_course' AND year_level = '$student_year' AND block = '$student_block' AND role='student' AND guidance_status='in_progress'")->fetch_assoc()['cnt'];

// Get user's appointments
$appointments = $conn->query("SELECT a.*, s.course, s.year_level, s.block, s.schedule_date, 
                             s.start_time, s.end_time, s.counselor, s.room 
                             FROM appointments a 
                             JOIN schedules s ON a.schedule_id = s.id 
                             WHERE a.student_id = $user_id 
                             ORDER BY s.schedule_date DESC");

// Get notifications
$notifications = $conn->query("SELECT * FROM notifications WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 5");

$course_display = getCourseName($student_course);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - <?php echo $course_display; ?> - OLSHCO Guidance System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .student-info-card {
            background: linear-gradient(135deg, #800000, #a52a2a);
            color: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .student-avatar {
            width: 80px;
            height: 80px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
        }
        
        .student-details h2 {
            font-size: 24px;
            margin-bottom: 5px;
        }
        
        .student-details p {
            opacity: 0.9;
            font-size: 14px;
        }
        
        .student-details .badge {
            display: inline-block;
            margin-top: 10px;
            padding: 5px 15px;
            background: rgba(255,255,255,0.2);
            border-radius: 20px;
            font-size: 12px;
        }
        
        .block-stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            text-align: center;
        }
        
        .stat-card h3 {
            font-size: 32px;
            margin-bottom: 5px;
        }
        
        .stat-card p {
            color: #666;
            font-size: 13px;
        }
        
        .stat-card.total { border-top: 4px solid #800000; }
        .stat-card.completed { border-top: 4px solid #28a745; }
        .stat-card.pending { border-top: 4px solid #ffc107; }
        .stat-card.progress { border-top: 4px solid #17a2b8; }
        
        .class-list-section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #800000;
        }
        
        .section-header h2 {
            color: #800000;
            font-size: 20px;
        }
        
        .section-header h2 i {
            margin-right: 10px;
        }
        
        .class-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .class-table th {
            background: #800000;
            color: white;
            padding: 12px;
            text-align: left;
            font-weight: 500;
        }
        
        .class-table td {
            padding: 12px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .class-table tbody tr:hover {
            background: #f9f9f9;
        }
        
        .class-table .you-row {
            background: rgba(128,0,0,0.05);
            font-weight: 500;
        }
        
        .class-table .you-row td:first-child {
            border-left: 4px solid #800000;
        }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-in_progress {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .status-completed {
            background: #d4edda;
            color: #155724;
        }
        
        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }
        
        .appointment-item {
            background: #f9f9f9;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
            border-left: 4px solid #800000;
        }
        
        .appointment-date {
            font-weight: 600;
            color: #800000;
            margin-bottom: 5px;
        }
        
        .appointment-details {
            color: #666;
            font-size: 14px;
        }
        
        .no-data {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        
        .no-data i {
            font-size: 50px;
            color: #ccc;
            margin-bottom: 15px;
        }
        
        .progress-bar-container {
            height: 8px;
            background: #e0e0e0;
            border-radius: 4px;
            margin: 15px 0;
            overflow: hidden;
        }
        
        .progress-bar-fill {
            height: 100%;
            background: #800000;
            border-radius: 4px;
            transition: width 0.3s ease;
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <img src="../assets/images/olshcologo.png" alt="OLSHCO Logo" class="sidebar-logo">
                <h3>Guidance System</h3>
                <p><?php echo $course_display; ?></p>
                <small><?php echo $student_year; ?> - Block <?php echo $student_block; ?></small>
            </div>
            
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="active">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
                <a href="#class-list">
                    <i class="fas fa-users"></i>
                    <span>My Class</span>
                </a>
                <a href="#appointments">
                    <i class="fas fa-calendar-check"></i>
                    <span>My Appointments</span>
                </a>
                <a href="#notifications">
                    <i class="fas fa-bell"></i>
                    <span>Notifications</span>
                </a>
                <a href="../logout.php">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </nav>
            
            <div class="sidebar-footer">
                <div class="user-info">
                    <i class="fas fa-user-circle"></i>
                    <div>
                        <p><?php echo htmlspecialchars(getUserName($user)); ?></p>
                        <small><?php echo htmlspecialchars($user['student_id']); ?></small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="top-bar">
                <h1>Student Dashboard</h1>
                <div class="date-display">
                    <i class="fas fa-calendar"></i>
                    <?php echo date('F j, Y'); ?>
                </div>
            </div>
            
            <!-- Student Info Card -->
            <div class="student-info-card">
                <div class="student-avatar">
                    <i class="fas fa-user-graduate"></i>
                </div>
                <div class="student-details">
                    <h2><?php echo htmlspecialchars(getUserName($user)); ?></h2>
                    <p><?php echo htmlspecialchars($user['student_id']); ?> | <?php echo $course_display; ?></p>
                    <p><?php echo $student_year; ?> - Block <?php echo $student_block; ?></p>
                    <span class="badge">
                        Status: <strong><?php echo ucfirst(str_replace('_', ' ', $user['guidance_status'])); ?></strong>
                    </span>
                </div>
            </div>
            
            <!-- Block Statistics -->
            <div class="block-stats">
                <div class="stat-card total">
                    <h3><?php echo $total_in_block; ?></h3>
                    <p>Total in Block</p>
                </div>
                <div class="stat-card completed">
                    <h3><?php echo $completed_in_block; ?></h3>
                    <p>Completed</p>
                </div>
                <div class="stat-card pending">
                    <h3><?php echo $pending_in_block; ?></h3>
                    <p>Pending</p>
                </div>
                <div class="stat-card progress">
                    <h3><?php echo $in_progress_in_block; ?></h3>
                    <p>In Progress</p>
                </div>
            </div>
            
            <!-- Progress Bar -->
            <div class="progress-bar-container">
                <?php 
                $completion_percentage = $total_in_block > 0 ? round(($completed_in_block / $total_in_block) * 100) : 0;
                ?>
                <div class="progress-bar-fill" style="width: <?php echo $completion_percentage; ?>%;"></div>
            </div>
            <p style="text-align: right; font-size: 13px; color: #666; margin-bottom: 20px;">
                <i class="fas fa-chart-line"></i> Block Completion: <?php echo $completion_percentage; ?>%
            </p>
            
            <!-- Class List Section -->
            <div id="class-list" class="class-list-section">
                <div class="section-header">
                    <h2><i class="fas fa-users"></i> My Blockmates - <?php echo $course_display; ?> <?php echo $student_year; ?> Block <?php echo $student_block; ?></h2>
                    <span style="background: #800000; color: white; padding: 5px 15px; border-radius: 20px; font-size: 13px;">
                        <?php echo $total_in_block; ?> Students
                    </span>
                </div>
                
                <div class="table-responsive">
                    <table class="class-table">
                        <thead>
                            <tr>
                                <th>Student ID</th>
                                <th>Name</th>
                                <th>Status</th>
                                <th>Last Interview</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($classmates->num_rows > 0): ?>
                                <?php while($classmate = $classmates->fetch_assoc()): ?>
                                <tr class="<?php echo $classmate['id'] == $user_id ? 'you-row' : ''; ?>">
                                    <td><?php echo htmlspecialchars($classmate['student_id']); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($classmate['last_name'] . ', ' . $classmate['first_name']); ?>
                                        <?php if($classmate['id'] == $user_id): ?>
                                            <span style="color: #800000; font-weight: 600;"> (You)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $classmate['guidance_status']; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $classmate['guidance_status'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo $classmate['last_interview_date'] ? date('M d, Y', strtotime($classmate['last_interview_date'])) : 'Not yet'; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="no-data">
                                        <i class="fas fa-users-slash"></i>
                                        <p>No classmates found</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- My Appointments -->
            <div id="appointments" class="class-list-section">
                <div class="section-header">
                    <h2><i class="fas fa-calendar-check"></i> My Appointments</h2>
                </div>
                
                <?php if($appointments->num_rows > 0): ?>
                    <?php while($apt = $appointments->fetch_assoc()): ?>
                    <div class="appointment-item">
                        <div class="appointment-date">
                            <i class="far fa-calendar-alt"></i> 
                            <?php echo date('F j, Y', strtotime($apt['schedule_date'])); ?> | 
                            <i class="far fa-clock"></i> 
                            <?php echo date('h:i A', strtotime($apt['start_time'])); ?> - <?php echo date('h:i A', strtotime($apt['end_time'])); ?>
                        </div>
                        <div class="appointment-details">
                            <p><strong>Counselor:</strong> <?php echo htmlspecialchars($apt['counselor']); ?></p>
                            <p><strong>Room:</strong> <?php echo htmlspecialchars($apt['room']); ?></p>
                            <p><strong>Status:</strong> 
                                <span class="status-badge status-<?php echo $apt['status']; ?>">
                                    <?php echo ucfirst($apt['status']); ?>
                                </span>
                            </p>
                            <?php if($apt['notes']): ?>
                            <p><strong>Notes:</strong> <?php echo htmlspecialchars($apt['notes']); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-calendar-times"></i>
                        <p>You have no appointments yet</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Notification Sidebar -->
        <div class="notification-sidebar" id="notifications">
            <div class="notification-header">
                <h3><i class="fas fa-bell"></i> Notifications</h3>
            </div>
            
            <div class="notification-list">
                <?php if($notifications->num_rows > 0): ?>
                    <?php while($notif = $notifications->fetch_assoc()): ?>
                        <div class="notification-item <?php echo $notif['is_read'] ? '' : 'unread'; ?>">
                            <div class="notification-icon">
                                <i class="fas fa-info-circle"></i>
                            </div>
                            <div class="notification-content">
                                <p><?php echo htmlspecialchars($notif['message']); ?></p>
                                <small><?php echo timeAgo($notif['created_at']); ?></small>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-notifications">
                        <i class="fas fa-bell-slash"></i>
                        <p>No notifications</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Chat Bot -->
    <div class="chatbot-container">
        <div class="chatbot-toggle">
            <i class="fas fa-comment"></i>
        </div>
        <div class="chatbot-panel">
            <div class="chatbot-header">
                <h3>Guidance Assistant</h3>
                <p>Ask me anything!</p>
            </div>
            <div class="chatbot-messages" id="chatMessages">
                <div class="message bot">
                    Hello! How can I help you with your guidance appointment today?
                </div>
            </div>
            <div class="chatbot-input">
                <input type="text" id="chatInput" placeholder="Type your question...">
                <button onclick="sendMessage()"><i class="fas fa-paper-plane"></i></button>
            </div>
        </div>
    </div>
    
    <!-- School Watermark -->
    <div class="school-watermark">
        <img src="../assets/images/olshcologo.png" alt="OLSHCO" style="width: 100px; opacity: 0.1;">
    </div>
    
    <script src="../assets/js/script.js"></script>
    <script src="../assets/js/chatbot.js"></script>
</body>
</html>