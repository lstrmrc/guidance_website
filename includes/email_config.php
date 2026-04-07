<?php
// Email configuration using PHPMailer with Gmail SMTP
// First, download PHPMailer from: https://github.com/PHPMailer/PHPMailer
// Place the src folder in includes/phpmailer/

require_once __DIR__ . '/phpmailer/src/Exception.php';
require_once __DIR__ . '/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/phpmailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Gmail SMTP Configuration
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com'); // Replace with your Gmail
define('SMTP_PASS', 'your-app-password'); // Replace with App Password
define('SMTP_FROM', 'your-email@gmail.com');
define('SMTP_FROM_NAME', 'OLSHCO Guidance Office');

function sendOTPEmail($to, $name, $otp) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        
        // Recipients
        $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
        $mail->addAddress($to, $name);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Password Reset OTP - OLSHCO Guidance System';
        
        // Email body
        $mail->Body = "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: 'Poppins', Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #800000 0%, #5c0000 100%); color: white; padding: 30px; text-align: center; border-radius: 15px 15px 0 0; }
                .header h1 { margin: 0; font-size: 24px; }
                .header p { margin: 5px 0 0; opacity: 0.9; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 15px 15px; }
                .otp-box { background: white; border: 2px solid #800000; border-radius: 10px; padding: 20px; text-align: center; margin: 25px 0; }
                .otp-code { font-size: 36px; font-weight: bold; color: #800000; letter-spacing: 8px; font-family: monospace; }
                .expiry { color: #dc3545; font-size: 12px; margin-top: 10px; }
                .footer { text-align: center; padding: 20px; font-size: 12px; color: #666; border-top: 1px solid #e0e0e0; margin-top: 20px; }
                .button { display: inline-block; padding: 12px 30px; background: #800000; color: white; text-decoration: none; border-radius: 5px; margin-top: 15px; }
                .warning { background: #fff3cd; border-left: 4px solid #ffc107; padding: 12px; margin: 15px 0; font-size: 13px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Our Lady of Sacred Heart College</h1>
                    <p>Guidance Scheduling and Documentation System</p>
                </div>
                <div class='content'>
                    <h2>Hello " . htmlspecialchars($name) . ",</h2>
                    <p>We received a request to reset your password for your OLSHCO Guidance System account.</p>
                    <div class='otp-box'>
                        <p style='margin-bottom: 10px;'>Your One-Time Password (OTP) is:</p>
                        <div class='otp-code'>{$otp}</div>
                        <p class='expiry'>⏰ This OTP will expire in <strong>15 minutes</strong></p>
                    </div>
                    <div class='warning'>
                        <strong>⚠️ Security Note:</strong> Never share this OTP with anyone. If you didn't request this, please ignore this email or contact the guidance office immediately.
                    </div>
                    <p style='text-align: center; margin-top: 20px;'>
                        <a href='http://localhost/guidance_system/forgot-password.php' class='button'>Reset Password</a>
                    </p>
                </div>
                <div class='footer'>
                    <p>OLSHCO Guidance Office | Room 201, 2nd Floor, Main Building</p>
                    <p>College of the Gunnings • Heart Sacred • Est. 1947</p>
                    <p>© " . date('Y') . " Our Lady of Sacred Heart College. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        $mail->AltBody = "Hello " . $name . ",\n\nYour OTP for password reset is: " . $otp . "\n\nThis OTP will expire in 15 minutes.\n\nIf you didn't request this, please ignore this email.\n\nOLSHCO Guidance Office";
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mail Error: " . $mail->ErrorInfo);
        return false;
    }
}

function sendPasswordResetConfirmation($to, $name) {
    $mail = new PHPMailer(true);
    
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        
        $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
        $mail->addAddress($to, $name);
        
        $mail->isHTML(true);
        $mail->Subject = 'Password Successfully Reset - OLSHCO Guidance System';
        
        $mail->Body = "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: 'Poppins', Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #800000 0%, #5c0000 100%); color: white; padding: 30px; text-align: center; border-radius: 15px 15px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 15px 15px; }
                .success-box { background: #d4edda; border: 2px solid #28a745; border-radius: 10px; padding: 20px; text-align: center; margin: 25px 0; }
                .button { display: inline-block; padding: 12px 30px; background: #800000; color: white; text-decoration: none; border-radius: 5px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Our Lady of Sacred Heart College</h1>
                    <p>Guidance Scheduling and Documentation System</p>
                </div>
                <div class='content'>
                    <h2>Hello " . htmlspecialchars($name) . ",</h2>
                    <div class='success-box'>
                        <p style='font-size: 24px; margin: 0;'>✓ Password Successfully Reset</p>
                    </div>
                    <p>Your password has been successfully changed. You can now log in with your new password.</p>
                    <p style='text-align: center; margin-top: 20px;'>
                        <a href='http://localhost/guidance_system/login.php' class='button'>Login to Your Account</a>
                    </p>
                    <p>If you did not perform this action, please contact the guidance office immediately.</p>
                </div>
                <div class='footer'>
                    <p>OLSHCO Guidance Office | Room 201, 2nd Floor, Main Building</p>
                    <p>© " . date('Y') . " Our Lady of Sacred Heart College. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mail Error: " . $mail->ErrorInfo);
        return false;
    }
}
?>