<?php
require_once 'includes/config.php';

// Redirect to appropriate dashboard if already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin') {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: student/dashboard.php");
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OLSHCO Guidance System - College of the Gunnings</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="index-page">
    <div class="index-container">
        <!-- Hero Section -->
        <div class="hero-section">
            <div class="hero-content">
                <div class="logo-container">
                    <img src="assets/images/olshcologo.png" alt="OLSHCO Logo" class="school-logo-main">
                </div>
                
                <h1>Our Lady of Sacred Heart College</h1>
                <h2>Guidance Scheduling and Documentation System</h2>
                <p class="motto">"Heart Sacred" • College of the Gunnings • Est. 1947</p>
                
                <div class="cta-buttons">
                    <a href="login.php" class="btn-primary">
                        <i class="fas fa-sign-in-alt"></i>
                        Login
                    </a>
                    <a href="register.php" class="btn-secondary">
                        <i class="fas fa-user-plus"></i>
                        Register
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Features Section -->
        <div class="features-section">
            <h2>System Features</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <h3>Automated Scheduling</h3>
                    <p>Easy appointment scheduling with course, year, and block selection</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-bell"></i>
                    </div>
                    <h3>Email Notifications</h3>
                    <p>Get instant notifications for appointments and updates</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-robot"></i>
                    </div>
                    <h3>Guidance Chatbot</h3>
                    <p>24/7 assistance for room placement, schedules, and counselor availability</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-file-export"></i>
                    </div>
                    <h3>Documentation System</h3>
                    <p>Export reports to PDF, Excel, or Word format</p>
                </div>
            </div>
        </div>
        
        <!-- Quick Info Section -->
        <div class="info-section">
            <div class="info-box">
                <i class="fas fa-door-open"></i>
                <h4>Guidance Office</h4>
                <p>Room 201, 2nd Floor, Main Building</p>
            </div>
            
            <div class="info-box">
                <i class="fas fa-clock"></i>
                <h4>Office Hours</h4>
                <p>Monday - Friday: 8:00 AM - 5:00 PM</p>
                <p>Lunch Break: 12:00 NN - 1:00 PM</p>
            </div>
            
            <div class="info-box">
                <i class="fas fa-user-tie"></i>
                <h4>Counselors Available</h4>
                <p>During office hours by appointment</p>
            </div>
        </div>
        
        <!-- Footer -->
        <footer class="index-footer">
            <p>&copy; <?php echo date('Y'); ?> Our Lady of Sacred Heart College. All rights reserved.</p>
            <p>College of the Gunnings • Heart Sacred • Est. 1947</p>
        </footer>
    </div>
    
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
                    Hello! Welcome to OLSHCO Guidance System. How can I help you today?
                </div>
            </div>
            <div class="chatbot-input">
                <input type="text" id="chatInput" placeholder="Type your question...">
                <button onclick="sendMessage()"><i class="fas fa-paper-plane"></i></button>
            </div>
        </div>
    </div>
    
    <script src="assets/js/script.js"></script>
</body>
</html>