<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

checkAdmin();

$format = isset($_GET['format']) ? $_GET['format'] : 'pdf';
$filter_type = isset($_GET['filter_type']) ? $_GET['filter_type'] : 'all';
$course = isset($_GET['course']) ? $_GET['course'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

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

// Get data
$sql = "SELECT a.*, u.first_name, u.last_name, u.student_id, u.course as student_course,
        u.year_level, u.block, s.course as schedule_course, s.schedule_date, 
        s.start_time, s.end_time, s.counselor, s.room
        FROM appointments a
        JOIN users u ON a.student_id = u.id
        JOIN schedules s ON a.schedule_id = s.id
        $where_clause
        ORDER BY s.schedule_date DESC";

$result = $conn->query($sql);

// Get school info
$school_name = "Our Lady of Sacred Heart College";
$school_address = "College of the Gunnings";
$report_title = "Guidance Appointment Report";
$date_range = date('F j, Y', strtotime($start_date)) . " to " . date('F j, Y', strtotime($end_date));

switch($format) {
    case 'excel':
        // Excel export
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="guidance_report_' . date('Y-m-d') . '.xls"');
        
        echo "<html>";
        echo "<head>";
        echo "<meta charset='UTF-8'>";
        echo "<style>";
        echo "th { background: #800000; color: white; padding: 10px; }";
        echo "td { padding: 8px; border-bottom: 1px solid #ccc; }";
        echo "</style>";
        echo "</head>";
        echo "<body>";
        echo "<h2 style='color: #800000;'>$school_name</h2>";
        echo "<h3>$report_title</h3>";
        echo "<p>Period: $date_range</p>";
        echo "<p>Generated: " . date('F j, Y h:i A') . "</p>";
        echo "<hr>";
        
        echo "<table border='1' cellpadding='5' cellspacing='0'>";
        echo "<thead>";
        echo "<tr>";
        echo "<th>Date</th>";
        echo "<th>Student Name</th>";
        echo "<th>Student ID</th>";
        echo "<th>Course</th>";
        echo "<th>Year/Block</th>";
        echo "<th>Time</th>";
        echo "<th>Counselor</th>";
        echo "<th>Room</th>";
        echo "<th>Status</th>";
        echo "<th>Attended</th>";
        echo "</tr>";
        echo "</thead>";
        echo "<tbody>";
        
        while($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . formatDate($row['schedule_date']) . "</td>";
            echo "<td>" . e($row['first_name'] . ' ' . $row['last_name']) . "</td>";
            echo "<td>" . e($row['student_id']) . "</td>";
            echo "<td>" . getCourseName($row['schedule_course']) . "</td>";
            echo "<td>" . e($row['year_level']) . " - Block " . e($row['block']) . "</td>";
            echo "<td>" . formatTime($row['start_time']) . "</td>";
            echo "<td>" . e($row['counselor']) . "</td>";
            echo "<td>" . e($row['room']) . "</td>";
            echo "<td>" . ucfirst($row['status']) . "</td>";
            echo "<td>" . ($row['attended'] ? 'Yes' : 'No') . "</td>";
            echo "</tr>";
        }
        
        echo "</tbody>";
        echo "</table>";
        
        // Summary
        $result->data_seek(0);
        $total = $result->num_rows;
        $attended = 0;
        while($row = $result->fetch_assoc()) {
            if($row['attended']) $attended++;
        }
        
        echo "<br><br>";
        echo "<h3>Summary</h3>";
        echo "<p>Total Records: $total</p>";
        echo "<p>Attended: $attended</p>";
        echo "<p>Attendance Rate: " . round(($attended/$total)*100, 2) . "%</p>";
        
        echo "</body>";
        echo "</html>";
        break;
        
    case 'word':
        // Word export
        header('Content-Type: application/msword');
        header('Content-Disposition: attachment; filename="guidance_report_' . date('Y-m-d') . '.doc"');
        
        echo "<html>";
        echo "<head>";
        echo "<meta charset='UTF-8'>";
        echo "<style>";
        echo "body { font-family: Arial, sans-serif; }";
        echo ".header { text-align: center; margin-bottom: 30px; }";
        echo ".header h1 { color: #800000; }";
        echo "table { width: 100%; border-collapse: collapse; }";
        echo "th { background: #800000; color: white; padding: 12px; }";
        echo "td { padding: 10px; border-bottom: 1px solid #ddd; }";
        echo ".summary { margin-top: 30px; padding: 20px; background: #f5f5f5; }";
        echo "</style>";
        echo "</head>";
        echo "<body>";
        
        echo "<div class='header'>";
        echo "<h1>$school_name</h1>";
        echo "<h2>$report_title</h2>";
        echo "<p>Period: $date_range</p>";
        echo "<p>Generated: " . date('F j, Y h:i A') . "</p>";
        echo "</div>";
        
        echo "<table>";
        echo "<thead>";
        echo "<tr>";
        echo "<th>Date</th>";
        echo "<th>Student</th>";
        echo "<th>ID</th>";
        echo "<th>Course</th>";
        echo "<th>Year/Block</th>";
        echo "<th>Time</th>";
        echo "<th>Counselor</th>";
        echo "<th>Status</th>";
        echo "</tr>";
        echo "</thead>";
        echo "<tbody>";
        
        while($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . formatDate($row['schedule_date']) . "</td>";
            echo "<td>" . e($row['first_name'] . ' ' . $row['last_name']) . "</td>";
            echo "<td>" . e($row['student_id']) . "</td>";
            echo "<td>" . getCourseName($row['schedule_course']) . "</td>";
            echo "<td>" . e($row['year_level']) . " - Block " . e($row['block']) . "</td>";
            echo "<td>" . formatTime($row['start_time']) . "</td>";
            echo "<td>" . e($row['counselor']) . "</td>";
            echo "<td>" . ucfirst($row['status']) . "</td>";
            echo "</tr>";
        }
        
        echo "</tbody>";
        echo "</table>";
        
        echo "<div class='summary'>";
        echo "<h3>Summary Statistics</h3>";
        echo "<p>Total Appointments: " . $result->num_rows . "</p>";
        echo "</div>";
        
        echo "</body>";
        echo "</html>";
        break;
        
    case 'pdf':
    default:
        // For PDF, we'll generate HTML and use a library in production
        // For now, we'll create an HTML file that can be printed to PDF
        header('Content-Type: text/html');
        header('Content-Disposition: attachment; filename="guidance_report_' . date('Y-m-d') . '.html"');
        
        echo "<!DOCTYPE html>";
        echo "<html>";
        echo "<head>";
        echo "<meta charset='UTF-8'>";
        echo "<title>Guidance Report</title>";
        echo "<style>";
        echo "@media print { body { font-family: Arial, sans-serif; } }";
        echo ".report-container { max-width: 1200px; margin: 0 auto; padding: 20px; }";
        echo ".header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #800000; padding-bottom: 20px; }";
        echo ".header h1 { color: #800000; margin-bottom: 5px; }";
        echo ".header .motto { color: #666; font-style: italic; }";
        echo ".filter-info { background: #f5f5f5; padding: 15px; border-radius: 5px; margin-bottom: 20px; }";
        echo "table { width: 100%; border-collapse: collapse; margin-top: 20px; }";
        echo "th { background: #800000; color: white; padding: 12px; text-align: left; }";
        echo "td { padding: 10px; border-bottom: 1px solid #ddd; }";
        echo "tr:nth-child(even) { background: #f9f9f9; }";
        echo ".status-badge { padding: 3px 8px; border-radius: 3px; font-size: 12px; }";
        echo ".status-pending { background: #fff3cd; color: #856404; }";
        echo ".status-confirmed { background: #d1ecf1; color: #0c5460; }";
        echo ".status-completed { background: #d4edda; color: #155724; }";
        echo ".footer { margin-top: 30px; text-align: center; color: #666; font-size: 12px; border-top: 1px solid #ddd; padding-top: 20px; }";
        echo "</style>";
        echo "</head>";
        echo "<body>";
        echo "<div class='report-container'>";
        
        echo "<div class='header'>";
        echo "<h1>$school_name</h1>";
        echo "<h2>$report_title</h2>";
        echo "<p class='motto'>College of the Gunnings • Heart Sacred • Est. 1947</p>";
        echo "</div>";
        
        echo "<div class='filter-info'>";
        echo "<p><strong>Period:</strong> $date_range</p>";
        echo "<p><strong>Filter:</strong> " . ucfirst($filter_type) . " appointments</p>";
        echo "<p><strong>Generated:</strong> " . date('F j, Y h:i A') . "</p>";
        echo "<p><strong>Generated by:</strong> " . e($_SESSION['name']) . "</p>";
        echo "</div>";
        
        echo "<table>";
        echo "<thead>";
        echo "<tr>";
        echo "<th>Date</th>";
        echo "<th>Student</th>";
        echo "<th>ID</th>";
        echo "<th>Course</th>";
        echo "<th>Year/Block</th>";
        echo "<th>Time</th>";
        echo "<th>Counselor</th>";
        echo "<th>Room</th>";
        echo "<th>Status</th>";
        echo "<th>Attended</th>";
        echo "</tr>";
        echo "</thead>";
        echo "<tbody>";
        
        $attended_count = 0;
        while($row = $result->fetch_assoc()) {
            if($row['attended']) $attended_count++;
            echo "<tr>";
            echo "<td>" . formatDate($row['schedule_date']) . "</td>";
            echo "<td>" . e($row['first_name'] . ' ' . $row['last_name']) . "</td>";
            echo "<td>" . e($row['student_id']) . "</td>";
            echo "<td>" . getCourseName($row['schedule_course']) . "</td>";
            echo "<td>" . e($row['year_level']) . " - Block " . e($row['block']) . "</td>";
            echo "<td>" . formatTime($row['start_time']) . "</td>";
            echo "<td>" . e($row['counselor']) . "</td>";
            echo "<td>" . e($row['room']) . "</td>";
            echo "<td><span class='status-badge status-" . $row['status'] . "'>" . ucfirst($row['status']) . "</span></td>";
            echo "<td>" . ($row['attended'] ? '✓' : '✗') . "</td>";
            echo "</tr>";
        }
        
        echo "</tbody>";
        echo "</table>";
        
        // Summary
        $total = $result->num_rows;
        echo "<div style='margin-top: 30px; padding: 20px; background: #f5f5f5; border-radius: 5px;'>";
        echo "<h3 style='color: #800000;'>Summary Statistics</h3>";
        echo "<div style='display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px;'>";
        echo "<div><strong>Total Records:</strong> $total</div>";
        echo "<div><strong>Attended:</strong> $attended_count</div>";
        echo "<div><strong>Attendance Rate:</strong> " . round(($attended_count/$total)*100, 2) . "%</div>";
        echo "</div>";
        echo "</div>";
        
        echo "<div class='footer'>";
        echo "<p>This report was generated by the OLSHCO Guidance System</p>";
        echo "<p>© " . date('Y') . " Our Lady of Sacred Heart College. All rights reserved.</p>";
        echo "</div>";
        
        echo "</div>";
        echo "</body>";
        echo "</html>";
        break;
}

logActivity($_SESSION['user_id'], 'Export Report', "Exported $format report with filter: $filter_type");
?>