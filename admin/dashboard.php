<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

checkAdmin();

$user_id = $_SESSION['user_id'];
$user = getUser($conn, $user_id);

// Handle status update
if (isset($_POST['update_student_status'])) {
    $student_id = $_POST['student_id'];
    $new_status = $_POST['status'];
    $notes = $_POST['notes'] ?? '';
    
    // Get current status
    $current = $conn->query("SELECT guidance_status FROM users WHERE id = $student_id")->fetch_assoc();
    $old_status = $current['guidance_status'];
    
    // Update student status
    $sql = "UPDATE users SET guidance_status = ?, interview_notes = CONCAT(IFNULL(interview_notes, ''), '\n', ?), last_interview_date = CURDATE() WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssi", $new_status, $notes, $student_id);
    
    if ($stmt->execute()) {
        // Log to history
        $history_sql = "INSERT INTO student_status_history (student_id, old_status, new_status, changed_by, notes) VALUES (?, ?, ?, ?, ?)";
        $history_stmt = $conn->prepare($history_sql);
        $history_stmt->bind_param("issis", $student_id, $old_status, $new_status, $user_id, $notes);
        $history_stmt->execute();
        
        // Create notification for student
        $notif_msg = "Your guidance status has been updated to: " . ucfirst($new_status);
        $notif_sql = "INSERT INTO notifications (user_id, type, message) VALUES (?, 'status', ?)";
        $notif_stmt = $conn->prepare($notif_sql);
        $notif_stmt->bind_param("is", $student_id, $notif_msg);
        $notif_stmt->execute();
        
        logActivity($user_id, 'Update Student Status', "Updated student ID: $student_id to $new_status");
        $_SESSION['success'] = "Student status updated successfully!";
    } else {
        $_SESSION['error'] = "Failed to update student status.";
    }
    
    header("Location: dashboard.php?" . $_SERVER['QUERY_STRING']);
    exit();
}

// Get selected filters
$selected_course = isset($_GET['course']) ? $_GET['course'] : '';
$selected_year = isset($_GET['year']) ? $_GET['year'] : '';
$selected_block = isset($_GET['block']) ? $_GET['block'] : '';

// Get all courses for navigation
$courses = $conn->query("SELECT DISTINCT course FROM users WHERE role = 'student' AND course IS NOT NULL ORDER BY course");

// Get years for selected course
$years = [];
if ($selected_course) {
    $years_result = $conn->query("SELECT DISTINCT year_level FROM users WHERE course = '$selected_course' AND role = 'student' AND year_level IS NOT NULL ORDER BY year_level");
    while($year = $years_result->fetch_assoc()) {
        $years[] = $year['year_level'];
    }
}

// Get blocks for selected course and year
$blocks = [];
if ($selected_course && $selected_year) {
    $blocks_result = $conn->query("SELECT DISTINCT block FROM users WHERE course = '$selected_course' AND year_level = '$selected_year' AND role = 'student' AND block IS NOT NULL ORDER BY block");
    while($block = $blocks_result->fetch_assoc()) {
        $blocks[] = $block['block'];
    }
}

// Get students for selected course, year, block
$students = null;
if ($selected_course && $selected_year && $selected_block) {
    $students = $conn->query("SELECT id, student_id, first_name, last_name, email, guidance_status, last_interview_date, interview_notes, created_at 
                              FROM users 
                              WHERE course = '$selected_course' 
                              AND year_level = '$selected_year' 
                              AND block = '$selected_block' 
                              AND role = 'student'
                              ORDER BY last_name, first_name");
}

// Get statistics
$total_students = $conn->query("SELECT COUNT(*) as cnt FROM users WHERE role='student'")->fetch_assoc()['cnt'];
$completed_students = $conn->query("SELECT COUNT(*) as cnt FROM users WHERE role='student' AND guidance_status='completed'")->fetch_assoc()['cnt'];
$pending_students = $conn->query("SELECT COUNT(*) as cnt FROM users WHERE role='student' AND guidance_status='pending'")->fetch_assoc()['cnt'];
$in_progress_students = $conn->query("SELECT COUNT(*) as cnt FROM users WHERE role='student' AND guidance_status='in_progress'")->fetch_assoc()['cnt'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - OLSHCO Guidance System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Navigation Breadcrumb */
        .nav-breadcrumb {
            background: white;
            padding: 15px 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .breadcrumb-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .breadcrumb-item a {
            color: #800000;
            text-decoration: none;
            font-weight: 500;
            padding: 8px 15px;
            border-radius: 20px;
            transition: all 0.3s;
        }
        
        .breadcrumb-item a:hover {
            background: rgba(128,0,0,0.1);
        }
        
        .breadcrumb-item span {
            color: #333;
            font-weight: 600;
            padding: 8px 15px;
            background: #f0f0f0;
            border-radius: 20px;
        }
        
        .breadcrumb-separator {
            color: #ccc;
            font-size: 14px;
        }
        
        /* Navigation Grid */
        .nav-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .nav-card {
            background: white;
            padding: 25px 20px;
            border-radius: 12px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            text-decoration: none;
            color: inherit;
            display: block;
        }
        
        .nav-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(128,0,0,0.15);
            border-color: #800000;
        }
        
        .nav-card i {
            font-size: 40px;
            color: #800000;
            margin-bottom: 15px;
        }
        
        .nav-card h3 {
            font-size: 18px;
            margin-bottom: 5px;
            color: #333;
        }
        
        .nav-card p {
            font-size: 13px;
            color: #666;
        }
        
        .nav-card .count {
            display: inline-block;
            margin-top: 10px;
            padding: 5px 15px;
            background: #800000;
            color: white;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        
        .stat-details h3 {
            font-size: 28px;
            margin-bottom: 5px;
        }
        
        .stat-details p {
            color: #666;
            font-size: 14px;
        }
        
        /* Student Table */
        .student-table-container {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #800000;
        }
        
        .table-header h2 {
            color: #800000;
            font-size: 20px;
        }
        
        .table-header h2 i {
            margin-right: 10px;
        }
        
        .student-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .student-table th {
            background: #800000;
            color: white;
            padding: 12px;
            text-align: left;
            font-weight: 500;
        }
        
        .student-table td {
            padding: 12px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .student-table tbody tr:hover {
            background: #f9f9f9;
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
        
        .action-btn {
            padding: 6px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.3s;
            margin-right: 5px;
        }
        
        .btn-edit {
            background: rgba(0,123,255,0.1);
            color: #007bff;
        }
        
        .btn-edit:hover {
            background: #007bff;
            color: white;
        }
        
        .btn-history {
            background: rgba(128,0,0,0.1);
            color: #800000;
        }
        
        .btn-history:hover {
            background: #800000;
            color: white;
        }
        
        .empty-state {
            text-align: center;
            padding: 50px;
            color: #666;
        }
        
        .empty-state i {
            font-size: 60px;
            color: #ccc;
            margin-bottom: 20px;
        }
        
        .empty-state h3 {
            font-size: 20px;
            margin-bottom: 10px;
            color: #333;
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background: white;
            border-radius: 15px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            padding: 20px;
            background: #800000;
            color: white;
            border-radius: 15px 15px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header .close {
            font-size: 24px;
            cursor: pointer;
            opacity: 0.8;
            transition: all 0.3s;
        }
        
        .modal-header .close:hover {
            opacity: 1;
        }
        
        .modal-body {
            padding: 25px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }
        
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #800000;
            outline: none;
        }
        
        .btn-submit {
            width: 100%;
            padding: 12px;
            background: #800000;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-submit:hover {
            background: #5c0000;
            transform: translateY(-2px);
        }
        
        /* History Timeline */
        .history-timeline {
            max-height: 400px;
            overflow-y: auto;
        }
        
        .timeline-item {
            padding: 15px;
            border-left: 3px solid #800000;
            margin-bottom: 15px;
            background: #f9f9f9;
            border-radius: 0 8px 8px 0;
        }
        
        .timeline-item .date {
            font-size: 12px;
            color: #666;
            margin-bottom: 5px;
        }
        
        .timeline-item .change {
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .timeline-item .old-status {
            color: #dc3545;
            text-decoration: line-through;
            margin-right: 10px;
        }
        
        .timeline-item .new-status {
            color: #28a745;
            font-weight: 600;
        }
        
        .timeline-item .changed-by {
            font-size: 12px;
            color: #800000;
        }
        
        .timeline-item .notes {
            margin-top: 8px;
            padding: 8px;
            background: white;
            border-radius: 5px;
            font-size: 13px;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="dashboard admin-dashboard">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <img src="../assets/images/olshcologo.png" alt="OLSHCO Logo" class="sidebar-logo">
                <h3>Guidance System</h3>
                <p>Admin Panel</p>
                <small>College of the Gunnings</small>
            </div>
            
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="active">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
                <a href="schedules.php">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Schedules</span>
                </a>
                <a href="appointments.php">
                    <i class="fas fa-calendar-check"></i>
                    <span>Appointments</span>
                </a>
                <a href="blocks.php">
                    <i class="fas fa-cubes"></i>
                    <span>Blocks</span>
                </a>
                <a href="reports.php">
                    <i class="fas fa-chart-bar"></i>
                    <span>Reports</span>
                </a>
                <a href="../logout.php">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </nav>
            
            <div class="sidebar-footer">
                <div class="user-info">
                    <i class="fas fa-user-shield"></i>
                    <div>
                        <p><?php echo htmlspecialchars(getUserName($user)); ?></p>
                        <small>Administrator</small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="top-bar">
                <h1>Student Management</h1>
                <div class="date-display">
                    <i class="fas fa-calendar"></i>
                    <?php echo date('F j, Y'); ?>
                </div>
            </div>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php 
                    echo $_SESSION['success'];
                    unset($_SESSION['success']);
                    ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php 
                    echo $_SESSION['error'];
                    unset($_SESSION['error']);
                    ?>
                </div>
            <?php endif; ?>
            
            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(128,0,0,0.1);">
                        <i class="fas fa-users" style="color: #800000;"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?php echo $total_students; ?></h3>
                        <p>Total Students</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(255,193,7,0.1);">
                        <i class="fas fa-clock" style="color: #ffc107;"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?php echo $pending_students; ?></h3>
                        <p>Pending</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(23,162,184,0.1);">
                        <i class="fas fa-spinner" style="color: #17a2b8;"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?php echo $in_progress_students; ?></h3>
                        <p>In Progress</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(40,167,69,0.1);">
                        <i class="fas fa-check-circle" style="color: #28a745;"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?php echo $completed_students; ?></h3>
                        <p>Completed</p>
                    </div>
                </div>
            </div>
            
            <!-- Navigation Breadcrumb -->
            <div class="nav-breadcrumb">
                <div class="breadcrumb-item">
                    <?php if($selected_course): ?>
                        <a href="dashboard.php"><i class="fas fa-home"></i> All Courses</a>
                        <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
                    <?php else: ?>
                        <span><i class="fas fa-home"></i> All Courses</span>
                    <?php endif; ?>
                </div>
                
                <?php if($selected_course): ?>
                <div class="breadcrumb-item">
                    <?php if($selected_year): ?>
                        <a href="dashboard.php?course=<?php echo urlencode($selected_course); ?>">
                            <?php echo htmlspecialchars($selected_course); ?>
                        </a>
                        <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
                    <?php else: ?>
                        <span><?php echo htmlspecialchars($selected_course); ?></span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <?php if($selected_year): ?>
                <div class="breadcrumb-item">
                    <?php if($selected_block): ?>
                        <a href="dashboard.php?course=<?php echo urlencode($selected_course); ?>&year=<?php echo urlencode($selected_year); ?>">
                            <?php echo htmlspecialchars($selected_year); ?>
                        </a>
                        <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
                    <?php else: ?>
                        <span><?php echo htmlspecialchars($selected_year); ?></span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <?php if($selected_block): ?>
                <div class="breadcrumb-item">
                    <span>Block <?php echo htmlspecialchars($selected_block); ?></span>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Navigation Grid -->
            <?php if(!$selected_course): ?>
                <!-- Show Courses -->
                <div class="nav-grid">
                    <?php while($course = $courses->fetch_assoc()): 
                        $count = $conn->query("SELECT COUNT(*) as cnt FROM users WHERE course = '{$course['course']}' AND role='student'")->fetch_assoc()['cnt'];
                    ?>
                    <a href="?course=<?php echo urlencode($course['course']); ?>" class="nav-card">
                        <i class="fas fa-graduation-cap"></i>
                        <h3><?php echo htmlspecialchars($course['course']); ?></h3>
                        <p><?php echo getCourseName($course['course']); ?></p>
                        <span class="count"><?php echo $count; ?> Students</span>
                    </a>
                    <?php endwhile; ?>
                </div>
                
            <?php elseif($selected_course && !$selected_year): ?>
                <!-- Show Years -->
                <div class="nav-grid">
                    <?php foreach($years as $year): 
                        $count = $conn->query("SELECT COUNT(*) as cnt FROM users WHERE course = '$selected_course' AND year_level = '$year' AND role='student'")->fetch_assoc()['cnt'];
                    ?>
                    <a href="?course=<?php echo urlencode($selected_course); ?>&year=<?php echo urlencode($year); ?>" class="nav-card">
                        <i class="fas fa-layer-group"></i>
                        <h3><?php echo htmlspecialchars($year); ?></h3>
                        <p><?php echo htmlspecialchars($selected_course); ?></p>
                        <span class="count"><?php echo $count; ?> Students</span>
                    </a>
                    <?php endforeach; ?>
                </div>
                
            <?php elseif($selected_course && $selected_year && !$selected_block): ?>
                <!-- Show Blocks -->
                <div class="nav-grid">
                    <?php foreach($blocks as $block): 
                        $count = $conn->query("SELECT COUNT(*) as cnt FROM users WHERE course = '$selected_course' AND year_level = '$selected_year' AND block = '$block' AND role='student'")->fetch_assoc()['cnt'];
                        $completed = $conn->query("SELECT COUNT(*) as cnt FROM users WHERE course = '$selected_course' AND year_level = '$selected_year' AND block = '$block' AND role='student' AND guidance_status='completed'")->fetch_assoc()['cnt'];
                    ?>
                    <a href="?course=<?php echo urlencode($selected_course); ?>&year=<?php echo urlencode($selected_year); ?>&block=<?php echo urlencode($block); ?>" class="nav-card">
                        <i class="fas fa-cube"></i>
                        <h3>Block <?php echo htmlspecialchars($block); ?></h3>
                        <p><?php echo htmlspecialchars($selected_year); ?> - <?php echo htmlspecialchars($selected_course); ?></p>
                        <span class="count"><?php echo $count; ?> Students</span>
                        <span style="display: block; margin-top: 5px; font-size: 11px; color: #28a745;"><?php echo $completed; ?> Completed</span>
                    </a>
                    <?php endforeach; ?>
                </div>
                
            <?php elseif($selected_course && $selected_year && $selected_block): ?>
                <!-- Show Students List -->
                <div class="student-table-container">
                    <div class="table-header">
                        <h2>
                            <i class="fas fa-users"></i>
                            Students - <?php echo htmlspecialchars($selected_course); ?> <?php echo htmlspecialchars($selected_year); ?> Block <?php echo htmlspecialchars($selected_block); ?>
                        </h2>
                        <span class="count" style="background: #800000; color: white; padding: 5px 15px; border-radius: 20px;">
                            Total: <?php echo $students ? $students->num_rows : 0; ?>
                        </span>
                    </div>
                    
                    <?php if($students && $students->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="student-table">
                            <thead>
                                <tr>
                                    <th>Student ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                    <th>Last Interview</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($student = $students->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                    <td><?php echo htmlspecialchars($student['last_name'] . ', ' . $student['first_name']); ?></td>
                                    <td><?php echo htmlspecialchars($student['email']); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $student['guidance_status']; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $student['guidance_status'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo $student['last_interview_date'] ? date('M d, Y', strtotime($student['last_interview_date'])) : 'Never'; ?>
                                    </td>
                                    <td>
                                        <button class="action-btn btn-edit" onclick="openStatusModal(
                                            <?php echo $student['id']; ?>,
                                            '<?php echo $student['first_name']; ?>',
                                            '<?php echo $student['last_name']; ?>',
                                            '<?php echo $student['guidance_status']; ?>'
                                        )">
                                            <i class="fas fa-edit"></i> Update
                                        </button>
                                        <button class="action-btn btn-history" onclick="viewHistory(<?php echo $student['id']; ?>)">
                                            <i class="fas fa-history"></i> History
                                        </button>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-users-slash"></i>
                        <h3>No Students Found</h3>
                        <p>There are no students in this block yet.</p>
                    </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Notification Sidebar -->
        <div class="notification-sidebar">
            <div class="notification-header">
                <h3><i class="fas fa-bell"></i> Notifications</h3>
            </div>
            
            <div class="notification-list">
                <?php
                $notifications = $conn->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 10");
                if($notifications->num_rows > 0):
                    while($notif = $notifications->fetch_assoc()):
                ?>
                <div class="notification-item <?php echo $notif['is_read'] ? '' : 'unread'; ?>">
                    <div class="notification-icon">
                        <i class="fas fa-info-circle"></i>
                    </div>
                    <div class="notification-content">
                        <p><?php echo htmlspecialchars($notif['message']); ?></p>
                        <small><?php echo timeAgo($notif['created_at']); ?></small>
                    </div>
                </div>
                <?php 
                    endwhile;
                else:
                ?>
                <div class="no-notifications">
                    <i class="fas fa-bell-slash"></i>
                    <p>No notifications</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Update Status Modal -->
    <div id="statusModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Update Student Status</h2>
                <span class="close" onclick="closeStatusModal()">&times;</span>
            </div>
            <div class="modal-body">
                <form method="POST" id="statusForm">
                    <input type="hidden" name="student_id" id="student_id">
                    
                    <div class="form-group">
                        <label>Student Name</label>
                        <p id="student_name" style="font-weight: 600; color: #800000;"></p>
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status" required>
                            <option value="pending">Pending</option>
                            <option value="in_progress">In Progress</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="notes">Notes (Optional)</label>
                        <textarea id="notes" name="notes" rows="3" placeholder="Add any notes about this status change..."></textarea>
                    </div>
                    
                    <button type="submit" name="update_student_status" class="btn-submit">
                        <i class="fas fa-save"></i> Update Status
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- History Modal -->
    <div id="historyModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-history"></i> Status History</h2>
                <span class="close" onclick="closeHistoryModal()">&times;</span>
            </div>
            <div class="modal-body">
                <div id="historyContent" class="history-timeline">
                    <!-- History will be loaded here -->
                </div>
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
                    Hello! How can I help you with the guidance system today?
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
    <script>
        function openStatusModal(id, firstName, lastName, currentStatus) {
            document.getElementById('student_id').value = id;
            document.getElementById('student_name').innerHTML = firstName + ' ' + lastName;
            document.getElementById('status').value = currentStatus;
            document.getElementById('statusModal').style.display = 'flex';
        }
        
        function closeStatusModal() {
            document.getElementById('statusModal').style.display = 'none';
        }
        
        function viewHistory(studentId) {
            const modal = document.getElementById('historyModal');
            const content = document.getElementById('historyContent');
            
            content.innerHTML = '<div style="text-align: center; padding: 30px;"><i class="fas fa-spinner fa-spin" style="font-size: 30px; color: #800000;"></i><p>Loading history...</p></div>';
            modal.style.display = 'flex';
            
            // Fetch history via AJAX
            fetch(`get_student_history.php?student_id=${studentId}`)
                .then(response => response.text())
                .then(html => {
                    content.innerHTML = html;
                })
                .catch(error => {
                    content.innerHTML = '<div style="text-align: center; padding: 30px; color: #dc3545;"><i class="fas fa-exclamation-circle" style="font-size: 30px;"></i><p>Error loading history</p></div>';
                });
        }
        
        function closeHistoryModal() {
            document.getElementById('historyModal').style.display = 'none';
        }
        
        window.onclick = function(event) {
            const statusModal = document.getElementById('statusModal');
            const historyModal = document.getElementById('historyModal');
            
            if (event.target == statusModal) {
                statusModal.style.display = 'none';
            }
            if (event.target == historyModal) {
                historyModal.style.display = 'none';
            }
        }
    </script>
</body>
</html>