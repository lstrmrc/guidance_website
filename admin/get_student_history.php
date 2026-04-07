<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

checkAdmin();

$student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;

if ($student_id > 0) {
    $history = $conn->query("SELECT h.*, u.first_name, u.last_name 
                             FROM student_status_history h
                             JOIN users u ON h.changed_by = u.id
                             WHERE h.student_id = $student_id
                             ORDER BY h.created_at DESC");
    
    if ($history->num_rows > 0) {
        while($row = $history->fetch_assoc()) {
            ?>
            <div class="timeline-item">
                <div class="date"><?php echo date('M d, Y h:i A', strtotime($row['created_at'])); ?></div>
                <div class="change">
                    <span class="old-status"><?php echo ucfirst(str_replace('_', ' ', $row['old_status'] ?: 'new')); ?></span>
                    <i class="fas fa-arrow-right"></i>
                    <span class="new-status"><?php echo ucfirst(str_replace('_', ' ', $row['new_status'])); ?></span>
                </div>
                <div class="changed-by">Changed by: <?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></div>
                <?php if($row['notes']): ?>
                <div class="notes">
                    <i class="fas fa-sticky-note"></i> <?php echo nl2br(htmlspecialchars($row['notes'])); ?>
                </div>
                <?php endif; ?>
            </div>
            <?php
        }
    } else {
        echo '<div style="text-align: center; padding: 30px; color: #666;"><i class="fas fa-history" style="font-size: 40px; color: #ccc; margin-bottom: 10px;"></i><p>No status history found</p></div>';
    }
}
?>