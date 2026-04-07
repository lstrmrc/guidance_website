<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

checkAdmin();

// Get filter parameters
$filter_type = isset($_GET['type']) ? $_GET['type'] : 'all';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$course = isset($_GET['course']) ? $_GET['course'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';

// Build query based on filters
$where = [];
if ($filter_type != 'all') {
    if ($filter_type == 'attended') {
        $where[] = "a.attended = 1";
    } else {
        $where[] = "a.status = '$filter_type'";
    }
}
if ($start_date && $end_date) {
    $where[] = "s.schedule_date BETWEEN '$start_date' AND '$end_date'";
}
if ($course) {
    $where[] = "s.course = '$course'";
}
if ($status) {
    $where[] = "a.status = '$status'";
}

$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Get report data
$sql = "SELECT a.*, u.first_name, u.last_name, u.student_id, u.course as student_course,
        u.year_level, u.block, s.course as schedule_course, s.schedule_date, 
        s.start_time, s.end_time, s.counselor, s.room
        FROM appointments a
        JOIN users u ON a.student_id = u.id
        JOIN schedules s ON a.schedule_id = s.id
        $where_clause
        ORDER BY s.schedule_date DESC";

$result = $conn->query($sql);

// Get statistics
$stats = [
    'total' => $conn->query("SELECT COUNT(*) as cnt FROM appointments")->fetch_assoc()['cnt'],
    'pending' => $conn->query("SELECT COUNT(*) as cnt FROM appointments WHERE status='pending'")->fetch_assoc()['cnt'],
    'confirmed' => $conn->query("SELECT COUNT(*) as cnt FROM appointments WHERE status='confirmed'")->fetch_assoc()['cnt'],
    'completed' => $conn->query("SELECT COUNT(*) as cnt FROM appointments WHERE status='completed'")->fetch_assoc()['cnt'],
    'attended' => $conn->query("SELECT COUNT(*) as cnt FROM appointments WHERE attended=1")->fetch_assoc()['cnt']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - OLSHCO Guidance System</title>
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
                <a href="schedules.php">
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
                <a href="reports.php" class="active">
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
                <h1>Reports & Analytics</h1>
                <div class="date-display">
                    <i class="fas fa-calendar"></i>
                    <?php echo date('F j, Y'); ?>
                </div>
            </div>
            
            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(128,0,0,0.1);">
                        <i class="fas fa-calendar-check" style="color: #800000;"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?php echo $stats['total']; ?></h3>
                        <p>Total Appointments</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(255,193,7,0.1);">
                        <i class="fas fa-clock" style="color: #ffc107;"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?php echo $stats['pending']; ?></h3>
                        <p>Pending</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(23,162,184,0.1);">
                        <i class="fas fa-check-circle" style="color: #17a2b8;"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?php echo $stats['confirmed']; ?></h3>
                        <p>Confirmed</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(40,167,69,0.1);">
                        <i class="fas fa-check-double" style="color: #28a745;"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?php echo $stats['completed']; ?></h3>
                        <p>Completed</p>
                    </div>
                </div>
            </div>
            
            <!-- Export Section -->
            <div class="export-section" style="background: white; border-radius: 15px; padding: 30px; margin-bottom: 30px;">
                <h2><i class="fas fa-download"></i> Export Reports</h2>
                <p>Select format and filters to export appointment data:</p>
                
                <div class="export-options" style="display: flex; gap: 20px; margin: 30px 0;">
                    <button onclick="exportReport('pdf')" class="export-btn pdf" style="flex: 1; padding: 30px; border: none; border-radius: 10px; cursor: pointer; background: rgba(220,53,69,0.1); color: #dc3545;">
                        <i class="fas fa-file-pdf" style="font-size: 40px; margin-bottom: 15px;"></i>
                        <h3>PDF</h3>
                        <p>Export as PDF document</p>
                    </button>
                    
                    <button onclick="exportReport('excel')" class="export-btn excel" style="flex: 1; padding: 30px; border: none; border-radius: 10px; cursor: pointer; background: rgba(40,167,69,0.1); color: #28a745;">
                        <i class="fas fa-file-excel" style="font-size: 40px; margin-bottom: 15px;"></i>
                        <h3>Excel</h3>
                        <p>Export as Excel spreadsheet</p>
                    </button>
                    
                    <button onclick="exportReport('word')" class="export-btn word" style="flex: 1; padding: 30px; border: none; border-radius: 10px; cursor: pointer; background: rgba(0,123,255,0.1); color: #007bff;">
                        <i class="fas fa-file-word" style="font-size: 40px; margin-bottom: 15px;"></i>
                        <h3>Word</h3>
                        <p>Export as Word document</p>
                    </button>
                </div>
                
                <div class="export-filters" style="background: #f9f9f9; padding: 25px; border-radius: 10px;">
                    <h3 style="margin-bottom: 20px; color: #800000;">Filter Options</h3>
                    
                    <form id="exportForm">
                        <div class="form-row" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px;">
                            <div class="form-group">
                                <label>Report Type</label>
                                <select name="filter_type" id="filter_type" class="form-control">
                                    <option value="all">All Appointments</option>
                                    <option value="pending">Pending Only</option>
                                    <option value="confirmed">Confirmed Only</option>
                                    <option value="completed">Completed Only</option>
                                    <option value="attended">Attended Only</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>Course</label>
                                <select name="course" id="filter_course" class="form-control">
                                    <option value="">All Courses</option>
                                    <option value="BSIT">BS Information Technology</option>
                                    <option value="HM">Hospitality Management</option>
                                    <option value="CRIM">Criminology</option>
                                    <option value="OAD">Office Administration</option>
                                    <option value="EDUC">Education</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status" id="filter_status" class="form-control">
                                    <option value="">All Status</option>
                                    <option value="pending">Pending</option>
                                    <option value="confirmed">Confirmed</option>
                                    <option value="completed">Completed</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px;">
                            <div class="form-group">
                                <label>Start Date</label>
                                <input type="date" name="start_date" id="start_date" value="<?php echo $start_date; ?>" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label>End Date</label>
                                <input type="date" name="end_date" id="end_date" value="<?php echo $end_date; ?>" class="form-control">
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Report Preview -->
            <div class="report-preview" style="background: white; border-radius: 15px; padding: 30px;">
                <h2><i class="fas fa-table"></i> Report Preview</h2>
                
                <div class="table-responsive" style="margin-top: 20px;">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Student</th>
                                <th>ID</th>
                                <th>Course</th>
                                <th>Year/Block</th>
                                <th>Time</th>
                                <th>Counselor</th>
                                <th>Status</th>
                                <th>Attended</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($result->num_rows > 0): ?>
                                <?php while($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo formatDate($row['schedule_date']); ?></td>
                                    <td><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['student_id']); ?></td>
                                    <td><?php echo getCourseName($row['schedule_course']); ?></td>
                                    <td><?php echo htmlspecialchars($row['year_level']); ?> - Block <?php echo htmlspecialchars($row['block']); ?></td>
                                    <td><?php echo formatTime($row['start_time']); ?></td>
                                    <td><?php echo htmlspecialchars($row['counselor']); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $row['status']; ?>">
                                            <?php echo ucfirst($row['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if($row['attended']): ?>
                                            <span style="color: #28a745;">✓ Attended</span>
                                        <?php else: ?>
                                            <span style="color: #dc3545;">✗ Not Attended</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" style="text-align: center; padding: 40px;">
                                        <i class="fas fa-folder-open" style="font-size: 40px; color: #ccc; margin-bottom: 10px;"></i>
                                        <p>No data available for the selected filters</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/script.js"></script>
    <script>
       function exportReport(format) {
    // Get filter values
    const filterType = document.getElementById('filter_type').value;
    const course = document.getElementById('filter_course').value;
    const status = document.getElementById('filter_status').value;
    const startDate = document.getElementById('start_date').value;
    const endDate = document.getElementById('end_date').value;
    
    if (format === 'pdf') {
        // Open PDF in new tab
        const params = new URLSearchParams({
            filter_type: filterType,
            course: course,
            status: status,
            start_date: startDate,
            end_date: endDate
        });
        
        window.open('../api/export_pdf.php?' + params.toString(), '_blank');
    } else if (format === 'excel' || format === 'word') {
        // For Excel and Word, use the existing export.php
        const params = new URLSearchParams({
            format: format,
            filter_type: filterType,
            course: course,
            status: status,
            start_date: startDate,
            end_date: endDate
        });
        
        const link = document.createElement('a');
        link.href = '../api/export.php?' + params.toString();
        link.download = `guidance_report_${new Date().toISOString().split('T')[0]}.${format === 'excel' ? 'xls' : 'doc'}`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
}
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