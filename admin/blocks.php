<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

checkAdmin();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_block'])) {
    $course = $_POST['course'];
    $year_level = $_POST['year_level'];
    $block = $_POST['block'];
    
    // Check if block already exists
    $check = $conn->query("SELECT id FROM schedules WHERE course = '$course' AND year_level = '$year_level' AND block = '$block'");
    
    if ($check->num_rows == 0) {
        // Create a dummy schedule to represent the block
        $sql = "INSERT INTO schedules (course, year_level, block, schedule_date, start_time, end_time, counselor, room, max_students, status, created_by) 
                VALUES (?, ?, ?, DATE_ADD(CURDATE(), INTERVAL 7 DAY), '09:00:00', '10:00:00', 'Guidance Counselor', 'Guidance Office', 30, 'available', ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssi", $course, $year_level, $block, $_SESSION['user_id']);
        
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'Add Block', "Added block $block for $course $year_level");
            $_SESSION['success'] = "Block added successfully!";
        } else {
            $_SESSION['error'] = "Failed to add block.";
        }
    } else {
        $_SESSION['error'] = "Block already exists!";
    }
    
    header("Location: blocks.php");
    exit();
}

// Handle remove block via AJAX
if (isset($_GET['remove'])) {
    $course = $_GET['course'];
    $year_level = $_GET['year'];
    $block = $_GET['block'];
    
    // First delete related appointments
    $schedule_ids = $conn->query("SELECT id FROM schedules WHERE course = '$course' AND year_level = '$year_level' AND block = '$block'");
    while($schedule = $schedule_ids->fetch_assoc()) {
        $conn->query("DELETE FROM appointments WHERE schedule_id = " . $schedule['id']);
    }
    
    // Then delete schedules
    $sql = "DELETE FROM schedules WHERE course = ? AND year_level = ? AND block = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $course, $year_level, $block);
    
    if ($stmt->execute()) {
        logActivity($_SESSION['user_id'], 'Remove Block', "Removed block $block for $course $year_level");
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false]);
    }
    exit();
}

// Get all blocks for display
$courses = ['BSIT', 'HM', 'CRIM', 'OAD', 'EDUC'];
$course_names = [
    'BSIT' => 'BS Information Technology',
    'HM' => 'Hospitality Management',
    'CRIM' => 'Criminology',
    'OAD' => 'Office Administration',
    'EDUC' => 'Education'
];
$years = ['1st Year', '2nd Year', '3rd Year', '4th Year'];

// Get success/error messages
if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}
if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Block Management - OLSHCO Guidance System</title>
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
                <a href="blocks.php" class="active">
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
                <h1>Block Management</h1>
                <div class="date-display">
                    <i class="fas fa-calendar"></i>
                    <?php echo date('F j, Y'); ?>
                </div>
            </div>
            
            <?php if (isset($success)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <!-- Block Management Section -->
            <div class="block-management-section">
                <div class="block-management-container">
                    <div class="block-form">
                        <h3>Add New Block</h3>
                        <form method="POST" action="blocks.php" class="block-form">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="course">Course</label>
                                    <select id="course" name="course" required>
                                        <option value="">Select Course</option>
                                        <option value="BSIT">BS Information Technology</option>
                                        <option value="HM">Hospitality Management</option>
                                        <option value="CRIM">Criminology</option>
                                        <option value="OAD">Office Administration</option>
                                        <option value="EDUC">Education</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="year_level">Year Level</label>
                                    <select id="year_level" name="year_level" required>
                                        <option value="">Select Year</option>
                                        <option value="1st Year">1st Year</option>
                                        <option value="2nd Year">2nd Year</option>
                                        <option value="3rd Year">3rd Year</option>
                                        <option value="4th Year">4th Year</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="block">Block Letter</label>
                                    <input type="text" id="block" name="block" maxlength="1" 
                                           placeholder="A, B, C" required style="text-transform: uppercase;">
                                </div>
                            </div>
                            
                            <button type="submit" name="add_block" class="btn-add-block">
                                <i class="fas fa-plus"></i> Add Block
                            </button>
                        </form>
                    </div>
                    
                    <div class="current-blocks">
                        <h3>Current Block Structure</h3>
                        <div class="blocks-grid">
                            <?php foreach($courses as $course): ?>
                            <div class="course-blocks">
                                <h4><?php echo $course_names[$course]; ?></h4>
                                <?php 
                                $has_blocks = false;
                                foreach($years as $year):
                                    $blocks = $conn->query("SELECT DISTINCT block FROM schedules WHERE course = '$course' AND year_level = '$year' ORDER BY block");
                                    if($blocks && $blocks->num_rows > 0):
                                        $has_blocks = true;
                                ?>
                                <div class="year-blocks">
                                    <span class="year-label"><?php echo $year; ?>:</span>
                                    <div class="block-tags">
                                        <?php while($block = $blocks->fetch_assoc()): ?>
                                        <span class="block-tag">
                                            Block <?php echo strtoupper($block['block']); ?>
                                            <button onclick="removeBlock('<?php echo $course; ?>', '<?php echo $year; ?>', '<?php echo $block['block']; ?>')" 
                                                    class="remove-block" title="Remove Block">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </span>
                                        <?php endwhile; ?>
                                    </div>
                                </div>
                                <?php endif; endforeach; ?>
                                <?php if(!$has_blocks): ?>
                                    <p style="color: #999; font-style: italic; padding: 10px;">No blocks added yet</p>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/script.js"></script>
    <script>
        function removeBlock(course, year, block) {
            if (confirm(`Are you sure you want to remove Block ${block} from ${course} ${year}?\nThis will delete all schedules and appointments for this block.`)) {
                fetch(`blocks.php?remove=1&course=${course}&year=${year}&block=${block}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('Failed to remove block');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('An error occurred while removing the block');
                    });
            }
        }
        
        // Auto-uppercase block letter
        document.getElementById('block').addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });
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