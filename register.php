<?php
require_once 'includes/config.php';

// Course structure data
$course_structure = [
    'BSIT' => [
        '1st Year' => ['A', 'B', 'C', 'D'],
        '2nd Year' => ['A', 'B'],
        '3rd Year' => ['A', 'B'],
        '4th Year' => ['A', 'B']
    ],
    'HM' => [
        '1st Year' => ['A', 'B'],
        '2nd Year' => ['A', 'B'],
        '3rd Year' => ['A', 'B'],
        '4th Year' => ['A', 'B']
    ],
    'CRIM' => [
        '1st Year' => ['A', 'B'],
        '2nd Year' => ['A', 'B'],
        '3rd Year' => ['A', 'B'],
        '4th Year' => ['A', 'B']
    ],
    'OAD' => [
        '1st Year' => ['A'],
        '2nd Year' => ['A'],
        '3rd Year' => [],
        '4th Year' => ['A']
    ],
    'EDUC' => [
        '1st Year' => ['A', 'B'],
        '2nd Year' => ['A'],
        '3rd Year' => ['A', 'B', 'C'],
        '4th Year' => ['A', 'B', 'C']
    ]
];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_id = $_POST['student_id'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $course = $_POST['course'];
    $year_level = $_POST['year_level'];
    $block = $_POST['block'];
    
    // Check if student_id or email already exists
    $check = $conn->query("SELECT * FROM users WHERE student_id = '$student_id' OR email = '$email'");
    if ($check->num_rows > 0) {
        $error = "Student ID or Email already exists";
    } else {
        $sql = "INSERT INTO users (student_id, email, password, first_name, last_name, course, year_level, block) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssss", $student_id, $email, $password, $first_name, $last_name, $course, $year_level, $block);
        
        if ($stmt->execute()) {
            header("Location: login.php?registered=1");
            exit();
        } else {
            $error = "Registration failed. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - OLSHCO Guidance System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Additional styles for better dropdown visibility */
        select.form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s;
            background-color: white;
            cursor: pointer;
        }
        
        select.form-control:focus {
            outline: none;
            border-color: #800000;
            box-shadow: 0 0 0 3px rgba(128,0,0,0.1);
        }
        
        select.form-control option {
            padding: 10px;
            font-size: 14px;
        }
        
        .form-group {
            margin-bottom: 20px;
            position: relative;
        }
        
        .error-message {
            color: #dc3545;
            font-size: 12px;
            margin-top: 5px;
            display: none;
        }
        
        select:invalid + .error-message,
        select:required:invalid + .error-message {
            display: block;
        }
    </style>
</head>
<body class="register-page">
    <div class="auth-container">
        <div class="auth-box register-box">
            <div class="auth-left">
                <div class="auth-overlay"></div>
                <div class="auth-content">
                    <img src="assets/images/olshcologo.png" alt="OLSHCO Logo" class="auth-logo">
                    <h2>Join OLSHCO!</h2>
                    <p>Create your account to access guidance services and schedule appointments.</p>
                    <div class="auth-features">
                        <div class="auth-feature">
                            <i class="fas fa-check-circle"></i>
                            <span>Book guidance appointments</span>
                        </div>
                        <div class="auth-feature">
                            <i class="fas fa-check-circle"></i>
                            <span>Receive email notifications</span>
                        </div>
                        <div class="auth-feature">
                            <i class="fas fa-check-circle"></i>
                            <span>Track your appointment history</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="auth-right">
                <div class="auth-form-container">
                    <h1>Create Account</h1>
                    <p class="auth-subtitle">Fill in your details to get started.</p>
                    
                    <?php if (isset($error)): ?>
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-circle"></i>
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" class="auth-form" id="registerForm" onsubmit="return validateForm()">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="first_name">First Name</label>
                                <input type="text" id="first_name" name="first_name" required 
                                       placeholder="First name" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="last_name">Last Name</label>
                                <input type="text" id="last_name" name="last_name" required 
                                       placeholder="Last name" class="form-control">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="student_id">Student ID</label>
                            <input type="text" id="student_id" name="student_id" required 
                                   placeholder="e.g., 2024-0001" class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" required 
                                   placeholder="Enter your email" class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="password">Password</label>
                            <input type="password" id="password" name="password" required 
                                   placeholder="Create a password" minlength="6" class="form-control">
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="course">Course</label>
                                <select id="course" name="course" required class="form-control" onchange="updateYearLevels()">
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
                                <select id="year_level" name="year_level" required class="form-control" onchange="updateBlocks()">
                                    <option value="">Select Year</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="block">Block</label>
                                <select id="block" name="block" required class="form-control">
                                    <option value="">Select Block</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group terms">
                            <input type="checkbox" id="agree" required>
                            <label for="agree">I agree to the terms and conditions</label>
                        </div>
                        
                        <button type="submit" class="btn-auth">
                            <i class="fas fa-user-plus"></i>
                            Create Account
                        </button>
                    </form>
                    
                    <div class="auth-footer">
                        <p>Already have an account? <a href="login.php">Sign in</a></p>
                        <a href="index.php" class="back-home">
                            <i class="fas fa-arrow-left"></i> Back to Home
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Course structure data
        const courseStructure = {
            'BSIT': {
                '1st Year': ['A', 'B', 'C', 'D'],
                '2nd Year': ['A', 'B'],
                '3rd Year': ['A', 'B'],
                '4th Year': ['A', 'B']
            },
            'HM': {
                '1st Year': ['A', 'B'],
                '2nd Year': ['A', 'B'],
                '3rd Year': ['A', 'B'],
                '4th Year': ['A', 'B']
            },
            'CRIM': {
                '1st Year': ['A', 'B'],
                '2nd Year': ['A', 'B'],
                '3rd Year': ['A', 'B'],
                '4th Year': ['A', 'B']
            },
            'OAD': {
                '1st Year': ['A'],
                '2nd Year': ['A'],
                '3rd Year': [],
                '4th Year': ['A']
            },
            'EDUC': {
                '1st Year': ['A', 'B'],
                '2nd Year': ['A'],
                '3rd Year': ['A', 'B', 'C'],
                '4th Year': ['A', 'B', 'C']
            }
        };

        // Function to update year levels based on selected course
        function updateYearLevels() {
            const courseSelect = document.getElementById('course');
            const yearSelect = document.getElementById('year_level');
            const blockSelect = document.getElementById('block');
            
            // Clear existing options
            yearSelect.innerHTML = '<option value="">Select Year</option>';
            blockSelect.innerHTML = '<option value="">Select Block</option>';
            
            const selectedCourse = courseSelect.value;
            
            if (selectedCourse && courseStructure[selectedCourse]) {
                const years = Object.keys(courseStructure[selectedCourse]);
                
                years.forEach(year => {
                    // Only show years that have blocks
                    if (courseStructure[selectedCourse][year].length > 0) {
                        const option = document.createElement('option');
                        option.value = year;
                        option.textContent = year;
                        yearSelect.appendChild(option);
                    }
                });
                
                // Enable year select
                yearSelect.disabled = false;
            } else {
                yearSelect.disabled = true;
                blockSelect.disabled = true;
            }
        }

        // Function to update blocks based on selected course and year
        function updateBlocks() {
            const courseSelect = document.getElementById('course');
            const yearSelect = document.getElementById('year_level');
            const blockSelect = document.getElementById('block');
            
            // Clear existing options
            blockSelect.innerHTML = '<option value="">Select Block</option>';
            
            const selectedCourse = courseSelect.value;
            const selectedYear = yearSelect.value;
            
            if (selectedCourse && selectedYear && 
                courseStructure[selectedCourse] && 
                courseStructure[selectedCourse][selectedYear]) {
                
                const blocks = courseStructure[selectedCourse][selectedYear];
                
                blocks.forEach(block => {
                    const option = document.createElement('option');
                    option.value = block;
                    option.textContent = 'Block ' + block;
                    blockSelect.appendChild(option);
                });
                
                // Enable block select
                blockSelect.disabled = false;
            } else {
                blockSelect.disabled = true;
            }
        }

        // Form validation
        function validateForm() {
            const course = document.getElementById('course').value;
            const year = document.getElementById('year_level').value;
            const block = document.getElementById('block').value;
            const agree = document.getElementById('agree').checked;
            
            if (!course) {
                alert('Please select a course');
                return false;
            }
            
            if (!year) {
                alert('Please select a year level');
                return false;
            }
            
            if (!block) {
                alert('Please select a block');
                return false;
            }
            
            if (!agree) {
                alert('Please agree to the terms and conditions');
                return false;
            }
            
            return true;
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Disable year and block selects initially
            document.getElementById('year_level').disabled = true;
            document.getElementById('block').disabled = true;
            
            // Add event listener to course select for real-time updates
            document.getElementById('course').addEventListener('change', function() {
                updateYearLevels();
            });
            
            document.getElementById('year_level').addEventListener('change', function() {
                updateBlocks();
            });
        });
    </script>
</body>
</html>