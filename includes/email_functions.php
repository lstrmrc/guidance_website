<?php
require_once 'config.php';

function sendAppointmentNotification($appointment_id, $action) {
    global $conn;
    
    $stmt = $conn->prepare("
        SELECT a.*, u.email, u.first_name, u.last_name, s.schedule_date, s.start_time, s.counselor 
        FROM appointments a
        JOIN users u ON a.student_id = u.id
        JOIN schedules s ON a.schedule_id = s.id
        WHERE a.id = ?
    ");
    $stmt->bind_param("i", $appointment_id);
    $stmt->execute();
    $apt = $stmt->get_result()->fetch_assoc();
    
    if (!$apt) return false;
    
    $subject = "Appointment " . ucfirst($action) . " - OLSHCO Guidance System";
    
    $messages = [
        'created' => "Your guidance appointment has been scheduled for " . date('F j, Y', strtotime($apt['schedule_date'])) . " at " . date('h:i A', strtotime($apt['start_time'])) . " with " . $apt['counselor'],
        'confirmed' => "Your guidance appointment has been confirmed for " . date('F j, Y', strtotime($apt['schedule_date'])) . " at " . date('h:i A', strtotime($apt['start_time'])),
        'completed' => "Your guidance appointment has been marked as completed. Thank you for visiting the guidance office!",
        'cancelled' => "Your guidance appointment has been cancelled. Please contact the guidance office if you have questions."
    ];
    
    $message = $messages[$action] ?? "Your appointment status has been updated to: " . $action;
    
    $email_message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #800000; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { padding: 30px; background: #f9f9f9; border: 1px solid #e0e0e0; }
            .appointment-details { background: white; padding: 15px; border-radius: 10px; margin: 15px 0; }
            .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Our Lady of Sacred Heart College</h2>
                <p>Guidance Scheduling and Documentation System</p>
            </div>
            <div class='content'>
                <p>Dear " . htmlspecialchars($apt['first_name'] . ' ' . $apt['last_name']) . ",</p>
                <p>{$message}</p>
                <div class='appointment-details'>
                    <h3 style='color: #800000; margin-bottom: 10px;'>Appointment Details:</h3>
                    <p><strong>Date:</strong> " . date('F j, Y', strtotime($apt['schedule_date'])) . "</p>
                    <p><strong>Time:</strong> " . date('h:i A', strtotime($apt['start_time'])) . "</p>
                    <p><strong>Counselor:</strong> " . htmlspecialchars($apt['counselor']) . "</p>
                </div>
                <p>For questions or rescheduling, please contact the guidance office.</p>
            </div>
            <div class='footer'>
                <p>OLSHCO Guidance Office | Room 201, 2nd Floor, Main Building</p>
                <p>College of the Gunnings • Heart Sacred • Est. 1947</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= 'From: OLSHCO Guidance Office <guidance@olshco.edu.ph>' . "\r\n";
    
    return mail($apt['email'], $subject, $email_message, $headers);
}

function sendPasswordResetEmail($email, $otp, $name) {
    $subject = "Password Reset OTP - OLSHCO Guidance System";
    
    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #800000; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { padding: 30px; background: #f9f9f9; border: 1px solid #e0e0e0; }
            .otp-code { font-size: 32px; font-weight: bold; color: #800000; text-align: center; padding: 20px; background: white; border-radius: 10px; margin: 20px 0; letter-spacing: 5px; }
            .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Our Lady of Sacred Heart College</h2>
                <p>Guidance Scheduling and Documentation System</p>
            </div>
            <div class='content'>
                <p>Dear " . htmlspecialchars($name) . ",</p>
                <p>We received a request to reset your password. Use the OTP code below to verify your identity:</p>
                <div class='otp-code'>{$otp}</div>
                <p>This OTP will expire in <strong>15 minutes</strong>.</p>
                <p>If you did not request this password reset, please ignore this email or contact the guidance office immediately.</p>
            </div>
            <div class='footer'>
                <p>OLSHCO Guidance Office | Room 201, 2nd Floor, Main Building</p>
                <p>College of the Gunnings • Heart Sacred • Est. 1947</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= 'From: OLSHCO Guidance Office <guidance@olshco.edu.ph>' . "\r\n";
    
    return mail($email, $subject, $message, $headers);
}
?>