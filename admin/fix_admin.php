<?php
// fix_admin.php - Run this to immediately fix admin login
?>
<!DOCTYPE html>
<html>
<head>
    <title>Fix Admin Login</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', Arial, sans-serif;
            background: linear-gradient(135deg, #800000 0%, #5c0000 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
        }
        
        .container {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
            max-width: 600px;
            width: 100%;
        }
        
        h1 {
            color: #800000;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .success {
            background: #d4edda;
            color: #155724;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            border-left: 4px solid #28a745;
            font-size: 16px;
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            border-left: 4px solid #dc3545;
        }
        
        .info {
            background: #d1ecf1;
            color: #0c5460;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            border-left: 4px solid #17a2b8;
        }
        
        .btn {
            background: #800000;
            color: white;
            border: none;
            padding: 15px 40px;
            border-radius: 50px;
            font-size: 18px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin: 10px 5px;
            transition: all 0.3s;
            font-weight: 600;
        }
        
        .btn:hover {
            background: #5c0000;
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(128,0,0,0.3);
        }
        
        .btn-green {
            background: #28a745;
        }
        
        .btn-green:hover {
            background: #218838;
        }
        
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .logo img {
            width: 120px;
            height: auto;
        }
        
        code {
            background: #f5f5f5;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 14px;
            display: block;
            margin: 10px 0;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        
        th, td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }
        
        th {
            background: #800000;
            color: white;
        }
        
        tr:hover {
            background: #f5f5f5;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <img src="../assets/images/olshcologo.png" alt="OLSHCO Logo">
            <h2 style="color: #800000; margin-top: 10px;">HEART SACRED</h2>
            <p style="color: #666;">College of the Gunnings • Est. 1947</p>
        </div>
        
        <h1>🔧 Fix Admin Login</h1>
        
        <?php
        // Connect to database
        $host = 'localhost';
        $user = 'root';
        $pass = '';
        $db = 'guidance_system';
        
        $conn = new mysqli($host, $user, $pass, $db);
        
        if ($conn->connect_error) {
            echo "<div class='error'>❌ Database connection failed: " . $conn->connect_error . "</div>";
            echo "<div class='info'>Please make sure MySQL is running in XAMPP</div>";
        } else {
            echo "<div class='success'>✅ Connected to database successfully!</div>";
            
            // First, disable foreign key checks temporarily
            $conn->query("SET FOREIGN_KEY_CHECKS = 0");
            
            // Check if users table exists
            $table_check = $conn->query("SHOW TABLES LIKE 'users'");
            if ($table_check->num_rows == 0) {
                echo "<div class='error'>❌ Users table doesn't exist! Running setup...</div>";
                
                // Create tables in correct order
                
                // Users table
                $sql = "CREATE TABLE IF NOT EXISTS users (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    student_id VARCHAR(50) UNIQUE,
                    email VARCHAR(100) UNIQUE NOT NULL,
                    password VARCHAR(255) NOT NULL,
                    first_name VARCHAR(50) NOT NULL,
                    last_name VARCHAR(50) NOT NULL,
                    course VARCHAR(50),
                    year_level VARCHAR(20),
                    block VARCHAR(10),
                    role ENUM('student', 'admin') DEFAULT 'student',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )";
                
                if ($conn->query($sql)) {
                    echo "<div class='success'>✅ Users table created!</div>";
                }
                
                // Schedules table
                $sql = "CREATE TABLE IF NOT EXISTS schedules (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    course VARCHAR(50) NOT NULL,
                    year_level VARCHAR(20) NOT NULL,
                    block VARCHAR(10) NOT NULL,
                    schedule_date DATE NOT NULL,
                    start_time TIME NOT NULL,
                    end_time TIME NOT NULL,
                    counselor VARCHAR(100) NOT NULL,
                    room VARCHAR(50) NOT NULL,
                    max_students INT NOT NULL DEFAULT 30,
                    status ENUM('available', 'cancelled', 'completed') DEFAULT 'available',
                    created_by INT,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
                )";
                
                if ($conn->query($sql)) {
                    echo "<div class='success'>✅ Schedules table created!</div>";
                }
                
                // Appointments table
                $sql = "CREATE TABLE IF NOT EXISTS appointments (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    student_id INT NOT NULL,
                    schedule_id INT NOT NULL,
                    status ENUM('pending', 'confirmed', 'completed', 'cancelled') DEFAULT 'pending',
                    attended BOOLEAN DEFAULT FALSE,
                    notes TEXT,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
                    FOREIGN KEY (schedule_id) REFERENCES schedules(id) ON DELETE CASCADE
                )";
                
                if ($conn->query($sql)) {
                    echo "<div class='success'>✅ Appointments table created!</div>";
                }
                
                // Master Lists table
                $sql = "CREATE TABLE IF NOT EXISTS master_lists (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    list_name VARCHAR(255) NOT NULL,
                    course VARCHAR(50),
                    year_level VARCHAR(20),
                    block VARCHAR(10),
                    schedule_id INT,
                    file_format VARCHAR(10),
                    file_path VARCHAR(255),
                    created_by INT,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
                    FOREIGN KEY (schedule_id) REFERENCES schedules(id) ON DELETE CASCADE
                )";
                
                if ($conn->query($sql)) {
                    echo "<div class='success'>✅ Master lists table created!</div>";
                }
                
                // Notifications table
                $sql = "CREATE TABLE IF NOT EXISTS notifications (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    user_id INT NOT NULL,
                    type VARCHAR(50) DEFAULT 'info',
                    message TEXT NOT NULL,
                    is_read BOOLEAN DEFAULT FALSE,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
                )";
                
                if ($conn->query($sql)) {
                    echo "<div class='success'>✅ Notifications table created!</div>";
                }
                
                // Activity logs table
                $sql = "CREATE TABLE IF NOT EXISTS activity_logs (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    user_id INT,
                    action VARCHAR(100) NOT NULL,
                    details TEXT,
                    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
                )";
                
                if ($conn->query($sql)) {
                    echo "<div class='success'>✅ Activity logs table created!</div>";
                }
            }
            
            // First, get the admin user ID if exists
            $admin_result = $conn->query("SELECT id FROM users WHERE email = 'admin@olshco.edu.ph'");
            $admin_id = null;
            
            if ($admin_result && $admin_result->num_rows > 0) {
                $admin = $admin_result->fetch_assoc();
                $admin_id = $admin['id'];
                
                echo "<div class='info'>📝 Found existing admin with ID: " . $admin_id . "</div>";
                
                // Update related records to remove foreign key constraints
                $conn->query("UPDATE schedules SET created_by = NULL WHERE created_by = " . $admin_id);
                $conn->query("UPDATE master_lists SET created_by = NULL WHERE created_by = " . $admin_id);
                $conn->query("UPDATE activity_logs SET user_id = NULL WHERE user_id = " . $admin_id);
                
                // Delete related notifications and appointments (if any)
                $conn->query("DELETE FROM notifications WHERE user_id = " . $admin_id);
                
                // Now delete the admin
                $conn->query("DELETE FROM users WHERE id = " . $admin_id);
                
                echo "<div class='success'>✅ Old admin account removed successfully!</div>";
            }
            
            // Create new admin with correct password hash
            $password = 'admin123';
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Check if admin email already exists
            $check = $conn->query("SELECT id FROM users WHERE email = 'admin@olshco.edu.ph'");
            
            if ($check && $check->num_rows > 0) {
                // Update existing admin
                $sql = "UPDATE users SET password = ?, first_name = 'System', last_name = 'Administrator', role = 'admin' WHERE email = 'admin@olshco.edu.ph'";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $hashed_password);
                
                if ($stmt->execute()) {
                    echo "<div class='success'>✅ Admin account updated successfully!</div>";
                }
            } else {
                // Insert new admin
                $sql = "INSERT INTO users (student_id, email, password, first_name, last_name, role) 
                        VALUES ('ADMIN001', 'admin@olshco.edu.ph', ?, 'System', 'Administrator', 'admin')";
                
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $hashed_password);
                
                if ($stmt->execute()) {
                    echo "<div class='success'>✅ New admin account created successfully!</div>";
                }
            }
            
            // Get the new admin ID
            $new_admin = $conn->query("SELECT id FROM users WHERE email = 'admin@olshco.edu.ph'")->fetch_assoc();
            $new_admin_id = $new_admin['id'];
            
            echo "<div style='background: #f0f0f0; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
            echo "<h3 style='color: #800000; margin-bottom: 15px;'>📋 Login Credentials:</h3>";
            echo "<p><strong>Email:</strong> <code style='background: #800000; color: white; padding: 8px 15px;'>admin@olshco.edu.ph</code></p>";
            echo "<p><strong>Password:</strong> <code style='background: #800000; color: white; padding: 8px 15px;'>admin123</code></p>";
            echo "<p><strong>Admin ID:</strong> " . $new_admin_id . "</p>";
            echo "</div>";
            
            // Verify the password works
            echo "<h3>✅ Password Verification Test:</h3>";
            if (password_verify('admin123', $hashed_password)) {
                echo "<p style='color: green;'>✓ Password 'admin123' verifies correctly!</p>";
            } else {
                echo "<p style='color: red;'>✗ Password verification failed!</p>";
            }
            
            // Show all users
            $result = $conn->query("SELECT id, student_id, email, role, first_name, last_name FROM users ORDER BY id");
            echo "<h3 style='margin-top: 30px;'>📊 Current Users in Database:</h3>";
            echo "<table>";
            echo "<tr>";
            echo "<th>ID</th>";
            echo "<th>Student ID</th>";
            echo "<th>Email</th>";
            echo "<th>Role</th>";
            echo "<th>Name</th>";
            echo "</tr>";
            
            while($row = $result->fetch_assoc()) {
                $bg = ($row['role'] == 'admin') ? "#fff3cd" : "#ffffff";
                echo "<tr style='background: $bg;'>";
                echo "<td>{$row['id']}</td>";
                echo "<td>{$row['student_id']}</td>";
                echo "<td>{$row['email']}</td>";
                echo "<td><strong>{$row['role']}</strong></td>";
                echo "<td>{$row['first_name']} {$row['last_name']}</td>";
                echo "</tr>";
            }
            echo "</table>";
            
            // Re-enable foreign key checks
            $conn->query("SET FOREIGN_KEY_CHECKS = 1");
            
            $conn->close();
        }
        ?>
        
        <div style="text-align: center; margin-top: 30px;">
            <a href="../login.php" class="btn btn-green">🔑 Go to Login Page</a>
            <a href="dashboard.php" class="btn">📊 Go to Admin Dashboard</a>
        </div>
        
        <div style="margin-top: 30px; padding: 20px; background: #f5f5f5; border-radius: 10px;">
            <h4 style="color: #800000;">📝 Instructions:</h4>
            <ol style="color: #333; line-height: 1.8;">
                <li>Click the <strong>"Go to Login Page"</strong> button above</li>
                <li>Enter:
                    <ul>
                        <li><strong>Email:</strong> admin@olshco.edu.ph</li>
                        <li><strong>Password:</strong> admin123</li>
                    </ul>
                </li>
                <li>Click <strong>"Sign In"</strong></li>
                <li>You will be redirected to the Admin Dashboard</li>
            </ol>
        </div>
    </div>
</body>
</html>