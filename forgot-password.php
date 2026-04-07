<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/email_config.php';

$error = '';
$success = '';
$step = isset($_GET['step']) ? $_GET['step'] : 'request';

// Handle OTP sending
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['send_otp'])) {
        $email = trim($_POST['email']);
        
        // Check if email exists
        $check = $conn->prepare("SELECT id, first_name, last_name FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $result = $check->get_result();
        
        if ($user = $result->fetch_assoc()) {
            // Generate 6-digit OTP
            $otp = sprintf("%06d", mt_rand(0, 999999));
            $expires = date('Y-m-d H:i:s', strtotime('+15 minutes'));
            
            // Save OTP in database
            $stmt = $conn->prepare("UPDATE users SET otp_code = ?, otp_expires = ? WHERE email = ?");
            $stmt->bind_param("sss", $otp, $expires, $email);
            $stmt->execute();
            
            // Log OTP request
            $ip = $_SERVER['REMOTE_ADDR'];
            $log_stmt = $conn->prepare("INSERT INTO password_reset_logs (user_id, email, otp_code, ip_address) VALUES (?, ?, ?, ?)");
            $log_stmt->bind_param("isss", $user['id'], $email, $otp, $ip);
            $log_stmt->execute();
            
            // Send email with OTP
            if (sendOTPEmail($email, $user['first_name'] . ' ' . $user['last_name'], $otp)) {
                $_SESSION['reset_email'] = $email;
                $_SESSION['reset_user_id'] = $user['id'];
                $success = "An OTP has been sent to your email address. Please check your inbox.";
                header("Location: forgot-password.php?step=verify&email=" . urlencode($email));
                exit();
            } else {
                $error = "Failed to send email. Please check your internet connection or contact support.";
            }
        } else {
            $error = "No account found with this email address.";
        }
    }
    
    if (isset($_POST['verify_otp'])) {
        $email = $_POST['email'];
        $otp = trim($_POST['otp']);
        
        $stmt = $conn->prepare("SELECT id, otp_code, otp_expires FROM users WHERE email = ? AND otp_code = ?");
        $stmt->bind_param("ss", $email, $otp);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($user = $result->fetch_assoc()) {
            if (strtotime($user['otp_expires']) > time()) {
                $_SESSION['reset_user_id'] = $user['id'];
                $_SESSION['reset_email'] = $email;
                header("Location: forgot-password.php?step=reset");
                exit();
            } else {
                $error = "OTP has expired. Please request a new one.";
                // Clear expired OTP
                $clear = $conn->prepare("UPDATE users SET otp_code = NULL, otp_expires = NULL WHERE email = ?");
                $clear->bind_param("s", $email);
                $clear->execute();
            }
        } else {
            $error = "Invalid OTP code. Please try again.";
        }
    }
    
    if (isset($_POST['reset_password'])) {
        $password = $_POST['password'];
        $confirm = $_POST['confirm_password'];
        $user_id = $_SESSION['reset_user_id'];
        
        if ($password !== $confirm) {
            $error = "Passwords do not match.";
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            
            // Get user details for confirmation email
            $user_stmt = $conn->prepare("SELECT email, first_name, last_name FROM users WHERE id = ?");
            $user_stmt->bind_param("i", $user_id);
            $user_stmt->execute();
            $user = $user_stmt->get_result()->fetch_assoc();
            
            $stmt = $conn->prepare("UPDATE users SET password = ?, otp_code = NULL, otp_expires = NULL WHERE id = ?");
            $stmt->bind_param("si", $hashed, $user_id);
            
            if ($stmt->execute()) {
                // Log activity
                if (function_exists('logActivity')) {
                    logActivity($user_id, 'Password Reset', 'User reset password via OTP');
                }
                
                // Mark OTP as used in logs
                $update_log = $conn->prepare("UPDATE password_reset_logs SET status = 'used' WHERE user_id = ? AND status = 'pending' ORDER BY created_at DESC LIMIT 1");
                $update_log->bind_param("i", $user_id);
                $update_log->execute();
                
                // Send confirmation email
                sendPasswordResetConfirmation($user['email'], $user['first_name'] . ' ' . $user['last_name']);
                
                // Clear session
                unset($_SESSION['reset_user_id']);
                unset($_SESSION['reset_email']);
                
                header("Location: login.php?reset=success");
                exit();
            } else {
                $error = "Failed to reset password. Please try again.";
            }
        }
    }
}

$reset_email = isset($_GET['email']) ? $_GET['email'] : (isset($_SESSION['reset_email']) ? $_SESSION['reset_email'] : '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - OLSHCO Guidance System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .auth-box {
            max-width: 500px;
            margin: 0 auto;
        }
        
        .password-strength {
            margin-top: 5px;
            font-size: 12px;
        }
        .strength-weak { color: #dc3545; }
        .strength-medium { color: #ffc107; }
        .strength-strong { color: #28a745; }
        
        .otp-resend {
            margin-top: 15px;
            text-align: center;
        }
        .otp-resend a {
            color: #800000;
            text-decoration: none;
        }
        .otp-resend a:hover {
            text-decoration: underline;
        }
        
        .back-to-login {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #800000;
            text-decoration: none;
            margin-top: 20px;
        }
        .back-to-login:hover {
            text-decoration: underline;
        }
        
        .step-indicator {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            position: relative;
        }
        .step {
            flex: 1;
            text-align: center;
            position: relative;
            z-index: 1;
        }
        .step .circle {
            width: 40px;
            height: 40px;
            background: #e0e0e0;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: #666;
            transition: all 0.3s;
        }
        .step.active .circle {
            background: #800000;
            color: white;
        }
        .step.completed .circle {
            background: #28a745;
            color: white;
        }
        .step .label {
            font-size: 12px;
            margin-top: 8px;
            color: #666;
        }
        .step.active .label {
            color: #800000;
            font-weight: 500;
        }
        .step.completed .label {
            color: #28a745;
        }
        .step-line {
            position: absolute;
            top: 20px;
            left: 0;
            right: 0;
            height: 2px;
            background: #e0e0e0;
            z-index: 0;
        }
        
        .timer {
            font-size: 12px;
            color: #dc3545;
            margin-top: 5px;
        }
    </style>
</head>
<body class="login-page">
    <div class="auth-container">
        <div class="auth-box login-box">
            <div class="auth-left" style="display: none;"></div>
            <div class="auth-right" style="width: 100%;">
                <div class="auth-form-container">
                    <div style="text-align: center; margin-bottom: 30px;">
                        <img src="assets/images/olshcologo.png" alt="OLSHCO Logo" class="auth-logo" style="width: 80px;">
                        <h1 style="color: #800000;">Reset Password</h1>
                        <p class="auth-subtitle">Secure your account with OTP verification</p>
                    </div>
                    
                    <!-- Step Indicator -->
                    <div class="step-indicator">
                        <div class="step-line"></div>
                        <div class="step <?php echo $step == 'request' ? 'active' : ($step != 'request' ? 'completed' : ''); ?>">
                            <div class="circle">1</div>
                            <div class="label">Request OTP</div>
                        </div>
                        <div class="step <?php echo $step == 'verify' ? 'active' : ($step == 'reset' ? 'completed' : ''); ?>">
                            <div class="circle">2</div>
                            <div class="label">Verify OTP</div>
                        </div>
                        <div class="step <?php echo $step == 'reset' ? 'active' : ''; ?>">
                            <div class="circle">3</div>
                            <div class="label">Reset Password</div>
                        </div>
                    </div>
                    
                    <?php if (isset($error)): ?>
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-circle"></i>
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($success)): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            <?php echo $success; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($step == 'request'): ?>
                        <!-- Step 1: Request OTP -->
                        <form method="POST" action="" class="auth-form" id="otpRequestForm">
                            <div class="form-group">
                                <label for="email">
                                    <i class="fas fa-envelope"></i>
                                    Email Address
                                </label>
                                <input type="email" id="email" name="email" required 
                                       placeholder="Enter your registered email address" value="<?php echo htmlspecialchars($reset_email); ?>">
                                <small style="color: #666; font-size: 12px; display: block; margin-top: 5px;">
                                    We'll send a 6-digit OTP to verify your identity.
                                </small>
                            </div>
                            
                            <button type="submit" name="send_otp" class="btn-auth" id="sendOtpBtn">
                                <i class="fas fa-paper-plane"></i>
                                Send OTP
                            </button>
                        </form>
                        
                    <?php elseif ($step == 'verify'): ?>
                        <!-- Step 2: Verify OTP -->
                        <form method="POST" action="" class="auth-form" id="otpVerifyForm">
                            <input type="hidden" name="email" value="<?php echo htmlspecialchars($reset_email); ?>">
                            
                            <div class="form-group">
                                <label for="otp">
                                    <i class="fas fa-key"></i>
                                    One-Time Password (OTP)
                                </label>
                                <input type="text" id="otp" name="otp" required 
                                       placeholder="Enter 6-digit OTP" maxlength="6" pattern="[0-9]{6}" autocomplete="off">
                                <small style="color: #666; font-size: 12px; display: block; margin-top: 5px;">
                                    Enter the 6-digit code sent to <?php echo htmlspecialchars($reset_email); ?>
                                </small>
                                <div id="timer" class="timer"></div>
                            </div>
                            
                            <button type="submit" name="verify_otp" class="btn-auth">
                                <i class="fas fa-check-circle"></i>
                                Verify OTP
                            </button>
                            
                            <div class="otp-resend">
                                <p>Didn't receive the code?</p>
                                <a href="javascript:void(0);" onclick="resendOTP('<?php echo htmlspecialchars($reset_email); ?>')">Resend OTP</a>
                            </div>
                        </form>
                        
                        <script>
                            // Timer for OTP expiry (15 minutes = 900 seconds)
                            let timeLeft = 900;
                            const timerElement = document.getElementById('timer');
                            
                            function updateTimer() {
                                if (timeLeft <= 0) {
                                    timerElement.innerHTML = '<i class="fas fa-clock"></i> OTP has expired. Please request a new one.';
                                    timerElement.style.color = '#dc3545';
                                    return;
                                }
                                const minutes = Math.floor(timeLeft / 60);
                                const seconds = timeLeft % 60;
                                timerElement.innerHTML = `<i class="fas fa-hourglass-half"></i> OTP expires in: ${minutes}:${seconds.toString().padStart(2, '0')}`;
                                timeLeft--;
                                setTimeout(updateTimer, 1000);
                            }
                            updateTimer();
                            
                            function resendOTP(email) {
                                fetch('api/resend_otp.php', {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json' },
                                    body: JSON.stringify({ email: email })
                                })
                                .then(response => response.json())
                                .then(data => {
                                    if (data.success) {
                                        alert('A new OTP has been sent to your email.');
                                        timeLeft = 900;
                                        updateTimer();
                                    } else {
                                        alert('Failed to resend OTP. Please try again.');
                                    }
                                })
                                .catch(error => {
                                    console.error('Error:', error);
                                    alert('An error occurred. Please try again.');
                                });
                            }
                        </script>
                        
                    <?php elseif ($step == 'reset'): ?>
                        <!-- Step 3: Reset Password -->
                        <form method="POST" action="" class="auth-form" onsubmit="return validatePassword()">
                            <div class="form-group">
                                <label for="password">
                                    <i class="fas fa-lock"></i>
                                    New Password
                                </label>
                                <input type="password" id="password" name="password" required 
                                       placeholder="Enter new password" minlength="6">
                                <div id="passwordStrength" class="password-strength"></div>
                                <small style="color: #666; font-size: 12px;">
                                    Password must be at least 6 characters
                                </small>
                            </div>
                            
                            <div class="form-group">
                                <label for="confirm_password">
                                    <i class="fas fa-lock"></i>
                                    Confirm Password
                                </label>
                                <input type="password" id="confirm_password" name="confirm_password" required 
                                       placeholder="Confirm new password">
                            </div>
                            
                            <button type="submit" name="reset_password" class="btn-auth">
                                <i class="fas fa-save"></i>
                                Reset Password
                            </button>
                        </form>
                        
                        <script>
                            function checkPasswordStrength() {
                                const password = document.getElementById('password').value;
                                const strengthDiv = document.getElementById('passwordStrength');
                                
                                if (password.length === 0) {
                                    strengthDiv.innerHTML = '';
                                    return;
                                }
                                
                                let strength = 0;
                                if (password.length >= 6) strength++;
                                if (password.length >= 8) strength++;
                                if (/[A-Z]/.test(password)) strength++;
                                if (/[0-9]/.test(password)) strength++;
                                if (/[^A-Za-z0-9]/.test(password)) strength++;
                                
                                if (strength <= 2) {
                                    strengthDiv.innerHTML = '🔴 Weak password';
                                    strengthDiv.className = 'password-strength strength-weak';
                                } else if (strength <= 4) {
                                    strengthDiv.innerHTML = '🟡 Medium password';
                                    strengthDiv.className = 'password-strength strength-medium';
                                } else {
                                    strengthDiv.innerHTML = '🟢 Strong password';
                                    strengthDiv.className = 'password-strength strength-strong';
                                }
                            }
                            
                            function validatePassword() {
                                const password = document.getElementById('password').value;
                                const confirm = document.getElementById('confirm_password').value;
                                
                                if (password !== confirm) {
                                    alert('Passwords do not match!');
                                    return false;
                                }
                                
                                if (password.length < 6) {
                                    alert('Password must be at least 6 characters long!');
                                    return false;
                                }
                                
                                return true;
                            }
                            
                            document.getElementById('password').addEventListener('input', checkPasswordStrength);
                        </script>
                    <?php endif; ?>
                    
                    <div style="text-align: center; margin-top: 20px;">
                        <a href="login.php" class="back-to-login">
                            <i class="fas fa-arrow-left"></i> Back to Login
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="assets/js/script.js"></script>
    <script src="assets/js/chatbot.js"></script>
</body>
</html>