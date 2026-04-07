<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

checkAdmin();

$user_id = $_SESSION['user_id'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['create_schedule'])) {
        $course = $_POST['course'];
        $year_level = $_POST['year_level'];
        $block = $_POST['block'];
        $schedule_date = $_POST['schedule_date'];
        $start_time = $_POST['start_time'];
        $end_time = $_POST['end_time'];
        $counselor = $_POST['counselor'];
        $room = $_POST['room'];
        $max_students = $_POST['max_students'];
        
        $sql = "INSERT INTO schedules (course, year_level, block, schedule_date, start_time, 
                end_time, counselor, room, max_students, created_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssssii", $course, $year_level, $block, $schedule_date, 
                         $start_time, $end_time, $counselor, $room, $max_students, $user_id);
        
        if ($stmt->execute()) {
            logActivity($user_id, 'Create Schedule', "Created new schedule for $course $year_level Block $block");
            $_SESSION['success'] = "Schedule created successfully!";
            header("Location: schedules.php");
            exit();
        }
    }
    
    if (isset($_POST['update_schedule'])) {
        $id = $_POST['schedule_id'];
        $course = $_POST['course'];
        $year_level = $_POST['year_level'];
        $block = $_POST['block'];
        $schedule_date = $_POST['schedule_date'];
        $start_time = $_POST['start_time'];
        $end_time = $_POST['end_time'];
        $counselor = $_POST['counselor'];
        $room = $_POST['room'];
        $max_students = $_POST['max_students'];
        
        $sql = "UPDATE schedules SET course=?, year_level=?, block=?, schedule_date=?, 
                start_time=?, end_time=?, counselor=?, room=?, max_students=? WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssssii", $course, $year_level, $block, $schedule_date, 
                         $start_time, $end_time, $counselor, $room, $max_students, $id);
        
        if ($stmt->execute()) {
            logActivity($user_id, 'Update Schedule', "Updated schedule ID: $id");
            $_SESSION['success'] = "Schedule updated successfully!";
            header("Location: schedules.php");
            exit();
        }
    }
}

// Get schedule if editing
$edit_schedule = null;
if (isset($_GET['edit'])) {
    $schedule_id = $_GET['edit'];
    $result = $conn->query("SELECT * FROM schedules WHERE id = $schedule_id");
    $edit_schedule = $result->fetch_assoc();
}

// Get filter parameters
$filter_course = isset($_GET['course']) ? $_GET['course'] : '';
$filter_year = isset($_GET['year']) ? $_GET['year'] : '';

// Build where clause
$where = [];
if ($filter_course) {
    $where[] = "course = '$filter_course'";
}
if ($filter_year) {
    $where[] = "year_level = '$filter_year'";
}
$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Get all schedules with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$total = $conn->query("SELECT COUNT(*) as cnt FROM schedules $where_clause")->fetch_assoc()['cnt'];
$total_pages = ceil($total / $limit);

$schedules = $conn->query("SELECT s.*, 
                          (SELECT COUNT(*) FROM appointments WHERE schedule_id = s.id) as booked 
                          FROM schedules s 
                          $where_clause
                          ORDER BY s.schedule_date DESC 
                          LIMIT $offset, $limit");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Schedules - OLSHCO Guidance System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
                <a href="schedules.php" class="active">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Manage Schedules</span>
                </a>
                <a href="appointments.php">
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
                <h1>Manage Schedules</h1>
                <a href="?action=create" class="btn-add">
                    <i class="fas fa-plus"></i> Create New Schedule
                </a>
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
            
            <!-- Course Filter -->
            <div class="filters-section" style="background: white; border-radius: 15px; padding: 20px; margin-bottom: 30px;">
                <h3 style="margin-bottom: 15px; color: #800000;">Filter by Course</h3>
                <form method="GET" class="form-row">
                    <div class="form-group">
                        <label for="course">Course</label>
                        <select id="course" name="course" class="form-control">
                            <option value="">All Courses</option>
                            <option value="BSIT" <?php echo $filter_course == 'BSIT' ? 'selected' : ''; ?>>BS Information Technology</option>
                            <option value="HM" <?php echo $filter_course == 'HM' ? 'selected' : ''; ?>>Hospitality Management</option>
                            <option value="CRIM" <?php echo $filter_course == 'CRIM' ? 'selected' : ''; ?>>Criminology</option>
                            <option value="OAD" <?php echo $filter_course == 'OAD' ? 'selected' : ''; ?>>Office Administration</option>
                            <option value="EDUC" <?php echo $filter_course == 'EDUC' ? 'selected' : ''; ?>>Education</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="year">Year Level</label>
                        <select id="year" name="year" class="form-control">
                            <option value="">All Years</option>
                            <option value="1st Year" <?php echo $filter_year == '1st Year' ? 'selected' : ''; ?>>1st Year</option>
                            <option value="2nd Year" <?php echo $filter_year == '2nd Year' ? 'selected' : ''; ?>>2nd Year</option>
                            <option value="3rd Year" <?php echo $filter_year == '3rd Year' ? 'selected' : ''; ?>>3rd Year</option>
                            <option value="4th Year" <?php echo $filter_year == '4th Year' ? 'selected' : ''; ?>>4th Year</option>
                        </select>
                    </div>
                    
                    <div class="form-group" style="display: flex; align-items: flex-end;">
                        <button type="submit" class="btn-filter" style="background: #800000; color: white; padding: 12px 25px; border: none; border-radius: 8px; cursor: pointer;">
                            <i class="fas fa-filter"></i> Apply Filter
                        </button>
                        <a href="schedules.php" style="margin-left: 10px; padding: 12px 25px; background: #6c757d; color: white; text-decoration: none; border-radius: 8px;">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    </div>
                </form>
            </div>
            
            <?php if (isset($_GET['action']) && $_GET['action'] == 'create' || $edit_schedule): ?>
                <!-- Schedule Form -->
                <div class="form-container">
                    <h2><?php echo $edit_schedule ? 'Edit Schedule' : 'Create New Schedule'; ?></h2>
                    
                    <form method="POST" class="appointment-form">
                        <?php if($edit_schedule): ?>
                            <input type="hidden" name="schedule_id" value="<?php echo $edit_schedule['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="course">Course</label>
                                <select id="course" name="course" required>
                                    <option value="">Select Course</option>
                                    <option value="BSIT" <?php echo $edit_schedule && $edit_schedule['course'] == 'BSIT' ? 'selected' : ''; ?>>BS Information Technology</option>
                                    <option value="HM" <?php echo $edit_schedule && $edit_schedule['course'] == 'HM' ? 'selected' : ''; ?>>Hospitality Management</option>
                                    <option value="CRIM" <?php echo $edit_schedule && $edit_schedule['course'] == 'CRIM' ? 'selected' : ''; ?>>Criminology</option>
                                    <option value="OAD" <?php echo $edit_schedule && $edit_schedule['course'] == 'OAD' ? 'selected' : ''; ?>>Office Administration</option>
                                    <option value="EDUC" <?php echo $edit_schedule && $edit_schedule['course'] == 'EDUC' ? 'selected' : ''; ?>>Education</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="year_level">Year Level</label>
                                <select id="year_level" name="year_level" required>
                                    <option value="">Select Year</option>
                                    <option value="1st Year" <?php echo $edit_schedule && $edit_schedule['year_level'] == '1st Year' ? 'selected' : ''; ?>>1st Year</option>
                                    <option value="2nd Year" <?php echo $edit_schedule && $edit_schedule['year_level'] == '2nd Year' ? 'selected' : ''; ?>>2nd Year</option>
                                    <option value="3rd Year" <?php echo $edit_schedule && $edit_schedule['year_level'] == '3rd Year' ? 'selected' : ''; ?>>3rd Year</option>
                                    <option value="4th Year" <?php echo $edit_schedule && $edit_schedule['year_level'] == '4th Year' ? 'selected' : ''; ?>>4th Year</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="block">Block</label>
                                <select id="block" name="block" required>
                                    <option value="">Select Block</option>
                                    <option value="A" <?php echo $edit_schedule && $edit_schedule['block'] == 'A' ? 'selected' : ''; ?>>Block A</option>
                                    <option value="B" <?php echo $edit_schedule && $edit_schedule['block'] == 'B' ? 'selected' : ''; ?>>Block B</option>
                                    <option value="C" <?php echo $edit_schedule && $edit_schedule['block'] == 'C' ? 'selected' : ''; ?>>Block C</option>
                                    <option value="D" <?php echo $edit_schedule && $edit_schedule['block'] == 'D' ? 'selected' : ''; ?>>Block D</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="schedule_date">Date</label>
                                <input type="date" id="schedule_date" name="schedule_date" 
                                       value="<?php echo $edit_schedule ? $edit_schedule['schedule_date'] : ''; ?>" 
                                       min="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="start_time">Start Time</label>
                                <input type="time" id="start_time" name="start_time" 
                                       value="<?php echo $edit_schedule ? $edit_schedule['start_time'] : ''; ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="end_time">End Time</label>
                                <input type="time" id="end_time" name="end_time" 
                                       value="<?php echo $edit_schedule ? $edit_schedule['end_time'] : ''; ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="counselor">Counselor</label>
                                <input type="text" id="counselor" name="counselor" 
                                       value="<?php echo $edit_schedule ? $edit_schedule['counselor'] : 'Guidance Counselor'; ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="room">Room</label>
                                <input type="text" id="room" name="room" 
                                       value="<?php echo $edit_schedule ? $edit_schedule['room'] : 'Guidance Office'; ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="max_students">Max Students</label>
                                <input type="number" id="max_students" name="max_students" 
                                       value="<?php echo $edit_schedule ? $edit_schedule['max_students'] : '30'; ?>" 
                                       min="1" max="50" required>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" name="<?php echo $edit_schedule ? 'update_schedule' : 'create_schedule'; ?>" class="btn-submit">
                                <i class="fas fa-save"></i>
                                <?php echo $edit_schedule ? 'Update Schedule' : 'Create Schedule'; ?>
                            </button>
                            <a href="schedules.php" class="btn-cancel">Cancel</a>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
            
            <!-- Schedules List -->
            <div class="schedules-list">
                <h2 style="margin-bottom: 20px; color: #800000;">
                    Schedules 
                    <?php if($filter_course): ?>
                        for <?php echo getCourseName($filter_course); ?>
                    <?php endif; ?>
                    (<?php echo $total; ?>)
                </h2>
                
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Course</th>
                                <th>Year/Block</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Counselor</th>
                                <th>Room</th>
                                <th>Booked</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($schedules->num_rows > 0): ?>
                                <?php while($schedule = $schedules->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo getCourseName($schedule['course']); ?></td>
                                    <td><?php echo htmlspecialchars($schedule['year_level']); ?> - Block <?php echo htmlspecialchars($schedule['block']); ?></td>
                                    <td><?php echo formatDate($schedule['schedule_date']); ?></td>
                                    <td><?php echo formatTime($schedule['start_time']); ?> - <?php echo formatTime($schedule['end_time']); ?></td>
                                    <td><?php echo htmlspecialchars($schedule['counselor']); ?></td>
                                    <td><?php echo htmlspecialchars($schedule['room']); ?></td>
                                    <td><?php echo $schedule['booked'] . '/' . $schedule['max_students']; ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $schedule['status']; ?>">
                                            <?php echo ucfirst($schedule['status']); ?>
                                        </span>
                                    </td>
                                    <td class="actions">
                                        <a href="?edit=<?php echo $schedule['id']; ?>" class="btn-edit" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="appointments.php?schedule_id=<?php echo $schedule['id']; ?>" class="btn-attendance" title="View Appointments">
                                            <i class="fas fa-users"></i>
                                        </a>
                                        <form method="POST" action="dashboard.php" style="display: inline;" 
                                              onsubmit="return confirm('Are you sure you want to delete this schedule?');">
                                            <input type="hidden" name="schedule_id" value="<?php echo $schedule['id']; ?>">
                                            <button type="submit" name="delete_schedule" class="btn-delete" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" style="text-align: center; padding: 40px;">
                                        <i class="fas fa-calendar-times" style="font-size: 40px; color: #ccc; margin-bottom: 10px;"></i>
                                        <p>No schedules found</p>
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
                        <a href="?page=<?php echo $i; ?>&course=<?php echo $filter_course; ?>&year=<?php echo $filter_year; ?>" 
                           class="<?php echo $page == $i ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/script.js"></script>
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
    
    <!-- Add typing indicator styles -->
    <style>
        .typing-indicator {
            display: flex;
            gap: 5px;
            padding: 15px 20px;
            background: #f0f0f0;
            border-radius: 20px;
            width: fit-content;
        }
        
        .typing-indicator span {
            width: 8px;
            height: 8px;
            background: #800000;
            border-radius: 50%;
            display: inline-block;
            animation: typing 1.4s infinite ease-in-out;
        }
        
        .typing-indicator span:nth-child(1) {
            animation-delay: 0s;
        }
        
        .typing-indicator span:nth-child(2) {
            animation-delay: 0.2s;
        }
        
        .typing-indicator span:nth-child(3) {
            animation-delay: 0.4s;
        }
        
        @keyframes typing {
            0%, 60%, 100% {
                transform: translateY(0);
                opacity: 0.6;
            }
            30% {
                transform: translateY(-10px);
                opacity: 1;
            }
        }
        
        .chatbot-panel {
            transition: all 0.3s ease;
        }
        
        .chatbot-panel.active {
            display: block !important;
            animation: slideUp 0.3s ease;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .message {
            word-wrap: break-word;
            white-space: pre-wrap;
            line-height: 1.5;
        }
        
        .message.bot {
            background: linear-gradient(135deg, #f5f5f5, #e8e8e8);
            border-bottom-left-radius: 5px;
        }
        
        .message.user {
            background: linear-gradient(135deg, #800000, #a52a2a);
            border-bottom-right-radius: 5px;
        }
        
        .chatbot-input button {
            transition: all 0.3s ease;
        }
        
        .chatbot-input button:hover {
            transform: scale(1.1);
            background: #a52a2a;
        }
        
        .chatbot-input button:active {
            transform: scale(0.95);
        }
        
        .chatbot-toggle {
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(128,0,0,0.3);
        }
        
        .chatbot-toggle:hover {
            transform: scale(1.1) rotate(5deg);
            box-shadow: 0 5px 20px rgba(128,0,0,0.5);
        }
    </style>
</body>
</html>