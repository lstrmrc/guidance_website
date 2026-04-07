<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

checkAdmin();

$user_id = $_SESSION['user_id'];

// Handle status update
if (isset($_POST['update_status'])) {
    $appointment_id = $_POST['appointment_id'];
    $status = $_POST['status'];
    $attended = isset($_POST['attended']) ? 1 : 0;
    
    $sql = "UPDATE appointments SET status = ?, attended = ?, updated_at = NOW() WHERE id = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("sii", $status, $attended, $appointment_id);
        
        if ($stmt->execute()) {
            // Get appointment details for notification
            $apt = $conn->query("SELECT a.*, u.email, u.first_name, u.id as user_id, u.course, u.year_level, u.block, s.schedule_date 
                                FROM appointments a
                                JOIN users u ON a.student_id = u.id
                                JOIN schedules s ON a.schedule_id = s.id
                                WHERE a.id = $appointment_id")->fetch_assoc();
            
            if ($apt) {
                // Update or insert into checklist
                $check_sql = "INSERT INTO appointment_checklist (appointment_id, student_id, course, year_level, block, status, attended, checklist_date) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, CURDATE())
                              ON DUPLICATE KEY UPDATE status = VALUES(status), attended = VALUES(attended), updated_at = NOW()";
                $check_stmt = $conn->prepare($check_sql);
                if ($check_stmt) {
                    $check_stmt->bind_param("iissssi", $appointment_id, $apt['user_id'], $apt['course'], $apt['year_level'], $apt['block'], $status, $attended);
                    $check_stmt->execute();
                }
                
                // Create notification
                $notif_msg = "Your appointment status has been updated to: " . ucfirst($status);
                if ($attended) {
                    $notif_msg .= " (Attended)";
                }
                
                $notif_sql = "INSERT INTO notifications (user_id, type, message) VALUES (?, 'status', ?)";
                $notif_stmt = $conn->prepare($notif_sql);
                if ($notif_stmt) {
                    $notif_stmt->bind_param("is", $apt['user_id'], $notif_msg);
                    $notif_stmt->execute();
                }
            }
            
            logActivity($_SESSION['user_id'], 'Update Appointment', "Updated appointment ID: $appointment_id to status: $status");
            $_SESSION['success'] = "Appointment updated successfully!";
        } else {
            $_SESSION['error'] = "Failed to update appointment.";
        }
        $stmt->close();
    } else {
        $_SESSION['error'] = "Database error: Could not prepare statement.";
    }
    
    header("Location: appointments.php");
    exit();
}

// Handle create appointment with duplicate check
if (isset($_POST['create_appointment'])) {
    $student_id = $_POST['student_id'];
    $schedule_id = $_POST['schedule_id'];
    $appointment_date = $_POST['appointment_date'];
    $appointment_time = $_POST['appointment_time'];
    $purpose = $_POST['purpose'];
    $notes = $_POST['notes'];
    
    // Check if appointment already exists for this student and schedule
    $check_sql = "SELECT id FROM appointments WHERE student_id = ? AND schedule_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    if ($check_stmt) {
        $check_stmt->bind_param("ii", $student_id, $schedule_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $_SESSION['error'] = "This student already has an appointment for this schedule. Please choose a different schedule or update the existing appointment.";
            header("Location: appointments.php");
            exit();
        }
        $check_stmt->close();
    }
    
    // Get student details
    $student = $conn->query("SELECT * FROM users WHERE id = $student_id")->fetch_assoc();
    
    if ($student) {
        $sql = "INSERT INTO appointments (student_id, schedule_id, appointment_date, appointment_time, purpose, notes, status, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("iissss", $student_id, $schedule_id, $appointment_date, $appointment_time, $purpose, $notes);
            
            if ($stmt->execute()) {
                $appointment_id = $conn->insert_id;
                
                // Insert into checklist
                $check_sql = "INSERT INTO appointment_checklist (appointment_id, student_id, course, year_level, block, status, checklist_date) 
                              VALUES (?, ?, ?, ?, ?, 'pending', CURDATE())";
                $check_stmt = $conn->prepare($check_sql);
                if ($check_stmt) {
                    $check_stmt->bind_param("iisss", $appointment_id, $student_id, $student['course'], $student['year_level'], $student['block']);
                    $check_stmt->execute();
                }
                
                // Create notification
                $notif_msg = "A new appointment has been created for you on " . date('M d, Y', strtotime($appointment_date)) . " at " . date('h:i A', strtotime($appointment_time));
                $notif_sql = "INSERT INTO notifications (user_id, type, message) VALUES (?, 'appointment', ?)";
                $notif_stmt = $conn->prepare($notif_sql);
                if ($notif_stmt) {
                    $notif_stmt->bind_param("is", $student_id, $notif_msg);
                    $notif_stmt->execute();
                }
                
                logActivity($_SESSION['user_id'], 'Create Appointment', "Created appointment for student ID: $student_id");
                $_SESSION['success'] = "Appointment created successfully!";
            } else {
                $_SESSION['error'] = "Failed to create appointment: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $_SESSION['error'] = "Database error: Could not prepare statement.";
        }
    } else {
        $_SESSION['error'] = "Student not found.";
    }
    
    header("Location: appointments.php");
    exit();
}

// Handle delete appointment
if (isset($_POST['delete_appointment'])) {
    $appointment_id = $_POST['appointment_id'];
    
    $sql = "DELETE FROM appointments WHERE id = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("i", $appointment_id);
        if ($stmt->execute()) {
            // Also delete from checklist
            $conn->query("DELETE FROM appointment_checklist WHERE appointment_id = $appointment_id");
            logActivity($_SESSION['user_id'], 'Delete Appointment', "Deleted appointment ID: $appointment_id");
            $_SESSION['success'] = "Appointment deleted successfully!";
        } else {
            $_SESSION['error'] = "Failed to delete appointment.";
        }
        $stmt->close();
    }
    
    header("Location: appointments.php");
    exit();
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$course_filter = isset($_GET['course']) ? $_GET['course'] : '';
$block_filter = isset($_GET['block']) ? $_GET['block'] : '';
$schedule_filter = isset($_GET['schedule_id']) ? $_GET['schedule_id'] : '';

// Build query
$where = [];
if ($status_filter) {
    $where[] = "a.status = '$status_filter'";
}
if ($course_filter) {
    $where[] = "s.course = '$course_filter'";
}
if ($block_filter) {
    $where[] = "s.block = '$block_filter'";
}
if ($schedule_filter) {
    $where[] = "a.schedule_id = $schedule_filter";
}

$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Get all appointments with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$total_result = $conn->query("SELECT COUNT(*) as cnt FROM appointments a 
                       JOIN schedules s ON a.schedule_id = s.id 
                       $where_clause");
$total = $total_result ? $total_result->fetch_assoc()['cnt'] : 0;
$total_pages = ceil($total / $limit);

$sql = "SELECT a.*, u.first_name, u.last_name, u.student_id, u.course as student_course,
        u.year_level, u.block, s.course as schedule_course, s.schedule_date, 
        s.start_time, s.end_time, s.counselor, s.room,
        ac.status as checklist_status, ac.attended as checklist_attended
        FROM appointments a
        JOIN users u ON a.student_id = u.id
        JOIN schedules s ON a.schedule_id = s.id
        LEFT JOIN appointment_checklist ac ON a.id = ac.appointment_id AND ac.student_id = a.student_id
        $where_clause
        ORDER BY a.appointment_date DESC, a.appointment_time
        LIMIT $offset, $limit";
$appointments = $conn->query($sql);

// Get all schedules for filter dropdown
$schedules = $conn->query("SELECT id, course, year_level, block, schedule_date FROM schedules ORDER BY schedule_date DESC");

// Get all students for creating appointments
$students = $conn->query("SELECT id, first_name, last_name, student_id, course, year_level, block FROM users WHERE role = 'student' ORDER BY last_name, first_name");

// Get unique blocks for filter
$blocks = $conn->query("SELECT DISTINCT block FROM schedules ORDER BY block");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Appointments - OLSHCO Guidance System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .create-appointment-btn {
            background: #28a745;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
        }
        
        .create-appointment-btn:hover {
            background: #218838;
            transform: translateY(-2px);
        }
        
        .appointment-form {
            background: #f9f9f9;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 30px;
        }
        
        .appointment-form h3 {
            color: #800000;
            margin-bottom: 20px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #333;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #800000;
            outline: none;
        }
        
        .btn-submit {
            background: #800000;
            color: white;
            padding: 12px 30px;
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
        
        .btn-cancel {
            background: #6c757d;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin-left: 10px;
            transition: all 0.3s;
        }
        
        .btn-cancel:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }
        
        .btn-delete {
            background: #dc3545;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.3s;
        }
        
        .btn-delete:hover {
            background: #c82333;
        }
        
        .warning-message {
            background: #fff3cd;
            border: 1px solid #ffc107;
            color: #856404;
            padding: 10px;
            border-radius: 5px;
            margin-top: 10px;
            font-size: 13px;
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
                <p>Admin Panel</p>
                <small>College of the Gunnings</small>
            </div>
            
            <nav class="sidebar-nav">
                <a href="dashboard.php">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
                <a href="schedules.php">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Manage Schedules</span>
                </a>
                <a href="appointments.php" class="active">
                    <i class="fas fa-calendar-check"></i>
                    <span>Appointments</span>
                </a>
                <a href="blocks.php">
                    <i class="fas fa-cubes"></i>
                    <span>Block Management</span>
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
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="top-bar">
                <h1>Manage Appointments</h1>
                <button onclick="toggleCreateForm()" class="create-appointment-btn">
                    <i class="fas fa-plus"></i> Create New Appointment
                </button>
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
            
            <!-- Create Appointment Form (Hidden by default) -->
            <div id="createForm" class="appointment-form" style="display: none;">
                <h3><i class="fas fa-calendar-plus"></i> Create New Appointment</h3>
                <div class="warning-message">
                    <i class="fas fa-info-circle"></i> Note: Each student can only have one appointment per schedule.
                </div>
                <form method="POST" id="createAppointmentForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="student_id">Select Student</label>
                            <select id="student_id" name="student_id" required onchange="checkExistingAppointment()">
                                <option value="">Choose Student</option>
                                <?php if($students && $students->num_rows > 0): ?>
                                    <?php while($student = $students->fetch_assoc()): ?>
                                        <option value="<?php echo $student['id']; ?>" data-course="<?php echo $student['course']; ?>" data-year="<?php echo $student['year_level']; ?>" data-block="<?php echo $student['block']; ?>">
                                            <?php echo htmlspecialchars($student['last_name'] . ', ' . $student['first_name'] . ' (' . $student['student_id'] . ') - ' . $student['course'] . ' ' . $student['year_level'] . ' Block ' . $student['block']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="schedule_id">Select Schedule</label>
                            <select id="schedule_id" name="schedule_id" required onchange="checkExistingAppointment()">
                                <option value="">Choose Schedule</option>
                                <?php if($schedules && $schedules->num_rows > 0): ?>
                                    <?php 
                                    if(method_exists($schedules, 'data_seek')) $schedules->data_seek(0);
                                    while($schedule = $schedules->fetch_assoc()): 
                                    ?>
                                        <option value="<?php echo $schedule['id']; ?>">
                                            <?php echo $schedule['course'] . ' - ' . $schedule['year_level'] . ' Block ' . $schedule['block'] . ' (' . date('M d, Y', strtotime($schedule['schedule_date'])) . ')'; ?>
                                        </option>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="appointment_date">Appointment Date</label>
                            <input type="date" id="appointment_date" name="appointment_date" min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="appointment_time">Appointment Time</label>
                            <input type="time" id="appointment_time" name="appointment_time" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="purpose">Purpose</label>
                        <input type="text" id="purpose" name="purpose" placeholder="e.g., Academic Consultation, Personal Concerns" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="notes">Additional Notes</label>
                        <textarea id="notes" name="notes" rows="3" placeholder="Any additional information..."></textarea>
                    </div>
                    
                    <div id="duplicateWarning" class="warning-message" style="display: none; background: #f8d7da; border-color: #dc3545; color: #721c24;">
                        <i class="fas fa-exclamation-triangle"></i> Warning: This student may already have an appointment for this schedule. Please verify before creating.
                    </div>
                    
                    <div>
                        <button type="submit" name="create_appointment" class="btn-submit">
                            <i class="fas fa-save"></i> Create Appointment
                        </button>
                        <button type="button" onclick="toggleCreateForm()" class="btn-cancel">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Filters -->
            <div class="filters-section" style="background: white; border-radius: 15px; padding: 20px; margin-bottom: 30px;">
                <h3 style="margin-bottom: 15px; color: #800000;">Filter Appointments</h3>
                <form method="GET" class="form-row">
                    <div class="form-group">
                        <label for="course">Course</label>
                        <select id="course" name="course" class="form-control">
                            <option value="">All Courses</option>
                            <option value="BSIT" <?php echo $course_filter == 'BSIT' ? 'selected' : ''; ?>>BS Information Technology</option>
                            <option value="HM" <?php echo $course_filter == 'HM' ? 'selected' : ''; ?>>Hospitality Management</option>
                            <option value="CRIM" <?php echo $course_filter == 'CRIM' ? 'selected' : ''; ?>>Criminology</option>
                            <option value="OAD" <?php echo $course_filter == 'OAD' ? 'selected' : ''; ?>>Office Administration</option>
                            <option value="EDUC" <?php echo $course_filter == 'EDUC' ? 'selected' : ''; ?>>Education</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="block">Block</label>
                        <select id="block" name="block" class="form-control">
                            <option value="">All Blocks</option>
                            <?php if($blocks && $blocks->num_rows > 0): ?>
                                <?php while($block = $blocks->fetch_assoc()): ?>
                                    <option value="<?php echo $block['block']; ?>" <?php echo $block_filter == $block['block'] ? 'selected' : ''; ?>>
                                        Block <?php echo $block['block']; ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status" class="form-control">
                            <option value="">All Status</option>
                            <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="confirmed" <?php echo $status_filter == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                            <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="schedule_id">Schedule</label>
                        <select id="schedule_id" name="schedule_id" class="form-control">
                            <option value="">All Schedules</option>
                            <?php 
                            if($schedules && $schedules->num_rows > 0):
                                if(method_exists($schedules, 'data_seek')) $schedules->data_seek(0);
                                while($schedule = $schedules->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $schedule['id']; ?>" <?php echo $schedule_filter == $schedule['id'] ? 'selected' : ''; ?>>
                                    <?php echo $schedule['course'] . ' - ' . $schedule['year_level'] . ' Block ' . $schedule['block'] . ' (' . date('M d, Y', strtotime($schedule['schedule_date'])) . ')'; ?>
                                </option>
                            <?php endwhile; endif; ?>
                        </select>
                    </div>
                    
                    <div class="form-group" style="display: flex; align-items: flex-end;">
                        <button type="submit" class="btn-filter" style="background: #800000; color: white; padding: 12px 25px; border: none; border-radius: 8px; cursor: pointer;">
                            <i class="fas fa-filter"></i> Apply Filters
                        </button>
                        <a href="appointments.php" style="margin-left: 10px; padding: 12px 25px; background: #6c757d; color: white; text-decoration: none; border-radius: 8px;">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    </div>
                </form>
            </div>
            
            <!-- Appointments List -->
            <div class="appointments-list-section" style="background: white; border-radius: 15px; padding: 30px;">
                <h2 style="margin-bottom: 20px; color: #800000;">
                    Appointments 
                    <?php if($course_filter): ?>
                        for <?php echo getCourseName($course_filter); ?>
                    <?php endif; ?>
                    <?php if($block_filter): ?>
                        Block <?php echo $block_filter; ?>
                    <?php endif; ?>
                    (<?php echo $total; ?>)
                </h2>
                
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>ID</th>
                                <th>Course/Block</th>
                                <th>Appointment Date</th>
                                <th>Time</th>
                                <th>Purpose</th>
                                <th>Counselor</th>
                                <th>Status</th>
                                <th>Attended</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($appointments && $appointments->num_rows > 0): ?>
                                <?php while($apt = $appointments->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($apt['first_name'] . ' ' . $apt['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($apt['student_id']); ?></td>
                                    <td>
                                        <?php 
                                        echo htmlspecialchars($apt['schedule_course'] . ' - Block ' . $apt['block']); 
                                        ?>
                                    </td>
                                    <td>
                                        <?php echo $apt['appointment_date'] ? date('M d, Y', strtotime($apt['appointment_date'])) : date('M d, Y', strtotime($apt['schedule_date'])); ?>
                                    </td>
                                    <td>
                                        <?php echo $apt['appointment_time'] ? date('h:i A', strtotime($apt['appointment_time'])) : date('h:i A', strtotime($apt['start_time'])); ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($apt['purpose'] ?: 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($apt['counselor']); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $apt['status']; ?>">
                                            <?php echo ucfirst($apt['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if($apt['attended']): ?>
                                            <span style="color: #28a745;"><i class="fas fa-check-circle"></i> Yes</span>
                                        <?php else: ?>
                                            <span style="color: #dc3545;"><i class="fas fa-times-circle"></i> No</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button onclick="openUpdateModal(<?php echo $apt['id']; ?>, '<?php echo $apt['status']; ?>', <?php echo $apt['attended'] ? 1 : 0; ?>)" 
                                                class="btn-edit" title="Update Status">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this appointment?');">
                                            <input type="hidden" name="appointment_id" value="<?php echo $apt['id']; ?>">
                                            <button type="submit" name="delete_appointment" class="btn-delete" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="10" style="text-align: center; padding: 40px;">
                                        <i class="fas fa-folder-open" style="font-size: 40px; color: #ccc; margin-bottom: 10px;"></i>
                                        <p>No appointments found</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if($total_pages > 1): ?>
                <div class="pagination">
                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>&course=<?php echo $course_filter; ?>&block=<?php echo $block_filter; ?>&schedule_id=<?php echo $schedule_filter; ?>" 
                           class="<?php echo $page == $i ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Update Modal -->
    <div id="updateModal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Update Appointment Status</h2>
                <span class="close" onclick="closeUpdateModal()">&times;</span>
            </div>
            <div class="modal-body">
                <form method="POST" id="updateForm">
                    <input type="hidden" name="appointment_id" id="appointment_id">
                    
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status" class="form-control" required>
                            <option value="pending">Pending</option>
                            <option value="confirmed">Confirmed</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="attended" id="attended">
                            Student Attended
                        </label>
                    </div>
                    
                    <button type="submit" name="update_status" class="btn-auth">
                        <i class="fas fa-save"></i> Update Status
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/script.js"></script>
    <script>
        function toggleCreateForm() {
            const form = document.getElementById('createForm');
            if (form.style.display === 'none') {
                form.style.display = 'block';
            } else {
                form.style.display = 'none';
            }
        }
        
        function openUpdateModal(id, status, attended) {
            document.getElementById('appointment_id').value = id;
            document.getElementById('status').value = status;
            document.getElementById('attended').checked = attended == 1;
            document.getElementById('updateModal').style.display = 'flex';
        }
        
        function closeUpdateModal() {
            document.getElementById('updateModal').style.display = 'none';
        }
        
        function checkExistingAppointment() {
            const studentId = document.getElementById('student_id').value;
            const scheduleId = document.getElementById('schedule_id').value;
            const warningDiv = document.getElementById('duplicateWarning');
            
            if (studentId && scheduleId) {
                // Optional: You can add an AJAX call here to check for existing appointments
                // For now, just show a warning
                warningDiv.style.display = 'block';
                setTimeout(() => {
                    warningDiv.style.display = 'none';
                }, 3000);
            }
        }
        
        window.onclick = function(event) {
            const modal = document.getElementById('updateModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
        
        // Add event listeners for real-time duplicate check
        document.getElementById('student_id')?.addEventListener('change', checkExistingAppointment);
        document.getElementById('schedule_id')?.addEventListener('change', checkExistingAppointment);
    </script>
    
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
    
    <!-- Chatbot Script -->
    <script src="../assets/js/chatbot.js"></script>
</body>
</html>