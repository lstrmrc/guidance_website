<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php'; // Add this line to include functions

checkAdmin();

// Get filter parameters
$filter_type = isset($_GET['filter_type']) ? $_GET['filter_type'] : 'all';
$course = isset($_GET['course']) ? $_GET['course'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Build query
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

// Get data
$sql = "SELECT a.*, u.first_name, u.last_name, u.student_id, s.course as schedule_course, 
        u.year_level, u.block, s.schedule_date, s.start_time, s.counselor, s.room,
        a.status as appointment_status, a.attended
        FROM appointments a
        JOIN users u ON a.student_id = u.id
        JOIN schedules s ON a.schedule_id = s.id
        $where_clause
        ORDER BY s.schedule_date DESC";

$result = $conn->query($sql);

// Get course name function (in case functions.php doesn't have it)
if (!function_exists('getCourseName')) {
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
}

// HTML content for PDF
header('Content-Type: text/html');
header('Content-Disposition: inline; filename="guidance_report_' . date('Y-m-d') . '.html"');

// Add print CSS for PDF-like output
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Guidance Report - OLSHCO</title>
    <style>
        @media print {
            body {
                font-family: Arial, sans-serif;
                margin: 0;
                padding: 20px;
            }
            .page-break {
                page-break-before: always;
            }
            .no-print {
                display: none;
            }
        }
        
        body {
            font-family: 'Poppins', Arial, sans-serif;
            margin: 0;
            padding: 20px;
            color: #333;
        }
        
        .report-container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 3px solid #800000;
        }
        
        .header h1 {
            color: #800000;
            margin-bottom: 5px;
            font-size: 28px;
        }
        
        .header h2 {
            font-size: 18px;
            color: #666;
            margin-bottom: 5px;
        }
        
        .header .motto {
            color: #800000;
            font-style: italic;
            font-size: 14px;
        }
        
        .logo {
            width: 80px;
            height: auto;
            margin-bottom: 15px;
        }
        
        .filter-info {
            background: #f5f5f5;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #800000;
        }
        
        .filter-info p {
            margin: 5px 0;
            font-size: 13px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        
        th {
            background: #800000;
            color: white;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            font-size: 13px;
        }
        
        td {
            padding: 10px;
            border-bottom: 1px solid #e0e0e0;
            font-size: 12px;
        }
        
        tr:nth-child(even) {
            background: #f9f9f9;
        }
        
        .status-badge {
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-confirmed {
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
        
        .summary {
            margin-top: 30px;
            padding: 20px;
            background: #f9f9f9;
            border-radius: 8px;
            border-top: 2px solid #800000;
        }
        
        .summary h3 {
            color: #800000;
            margin-bottom: 15px;
        }
        
        .summary-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }
        
        .stat-box {
            text-align: center;
            padding: 15px;
            background: white;
            border-radius: 8px;
        }
        
        .stat-number {
            font-size: 28px;
            font-weight: bold;
            color: #800000;
        }
        
        .stat-label {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        
        .footer {
            margin-top: 40px;
            text-align: center;
            padding: 20px;
            font-size: 11px;
            color: #666;
            border-top: 1px solid #e0e0e0;
        }
        
        .print-button {
            background: #800000;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            margin-bottom: 20px;
        }
        
        .print-button:hover {
            background: #5c0000;
        }
        
        @media print {
            .print-button {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="report-container">
        <button class="print-button no-print" onclick="window.print();">
            <i class="fas fa-print"></i> Print / Save as PDF
        </button>
        
        <div class="header">
            <img src="../assets/images/olshcologo.png" alt="OLSHCO Logo" class="logo">
            <h1>Our Lady of Sacred Heart College</h1>
            <h2>Guidance Scheduling and Documentation System</h2>
            <div class="motto">College of the Gunnings • Heart Sacred • Est. 1947</div>
        </div>
        
        <div class="filter-info">
            <p><strong>Report Type:</strong> Guidance Appointment Report</p>
            <p><strong>Period:</strong> <?php echo date('F j, Y', strtotime($start_date)); ?> to <?php echo date('F j, Y', strtotime($end_date)); ?></p>
            <p><strong>Generated:</strong> <?php echo date('F j, Y h:i A'); ?></p>
            <p><strong>Generated by:</strong> <?php echo isset($_SESSION['name']) ? htmlspecialchars($_SESSION['name']) : 'Administrator'; ?></p>
            <?php if($filter_type != 'all'): ?>
                <p><strong>Filter:</strong> <?php echo ucfirst($filter_type); ?></p>
            <?php endif; ?>
            <?php if($course): ?>
                <p><strong>Course:</strong> <?php echo getCourseName($course); ?></p>
            <?php endif; ?>
        </div>
        
         <?php if($result && $result->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Student Name</th>
                    <th>Student ID</th>
                    <th>Course</th>
                    <th>Year/Block</th>
                    <th>Time</th>
                    <th>Counselor</th>
                    <th>Status</th>
                    <th>Attended</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $total = 0;
                $attended_count = 0;
                while($row = $result->fetch_assoc()): 
                    $total++;
                    if($row['attended']) $attended_count++;
                ?>
                <tr>
                    <td><?php echo date('M d, Y', strtotime($row['schedule_date'])); ?></td>
                    <td><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['student_id']); ?></td>
                    <td><?php echo getCourseName($row['schedule_course']); ?></td>
                    <td><?php echo $row['year_level'] . ' - Block ' . $row['block']; ?></td>
                    <td><?php echo date('h:i A', strtotime($row['start_time'])); ?></td>
                    <td><?php echo htmlspecialchars($row['counselor']); ?></td>
                    <td>
                        <span class="status-badge status-<?php echo $row['appointment_status']; ?>">
                            <?php echo ucfirst($row['appointment_status']); ?>
                        </span>
                    </td>
                    <td>
                        <?php if($row['attended']): ?>
                            <span style="color: #28a745;">✓ Yes</span>
                        <?php else: ?>
                            <span style="color: #dc3545;">✗ No</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        
        <div class="summary">
            <h3>Summary Statistics</h3>
            <div class="summary-stats">
                <div class="stat-box">
                    <div class="stat-number"><?php echo $total; ?></div>
                    <div class="stat-label">Total Appointments</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo $attended_count; ?></div>
                    <div class="stat-label">Attended</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo $total > 0 ? round(($attended_count / $total) * 100, 2) : 0; ?>%</div>
                    <div class="stat-label">Attendance Rate</div>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div style="text-align: center; padding: 60px; background: #f9f9f9; border-radius: 8px;">
            <i class="fas fa-folder-open" style="font-size: 60px; color: #ccc; margin-bottom: 20px;"></i>
            <h3>No Data Available</h3>
            <p>No appointments found for the selected filters.</p>
        </div>
        <?php endif; ?>
        
        <div class="footer">
            <p>This report was generated by the OLSHCO Guidance Scheduling and Documentation System</p>
            <p>Guidance Office • Room 201, 2nd Floor, Main Building</p>
            <p>© <?php echo date('Y'); ?> Our Lady of Sacred Heart College. All rights reserved.</p>
        </div>
    </div>
    
    <script>
        // Optional: Auto-open print dialog
        // Uncomment the line below if you want the print dialog to open automatically
        // setTimeout(function() { window.print(); }, 500);
    </script>
</body>
</html>
<?php
// Log the activity
if (function_exists('logActivity')) {
    logActivity($_SESSION['user_id'], 'Export Report', "Exported PDF report with filter: $filter_type");
}
?>