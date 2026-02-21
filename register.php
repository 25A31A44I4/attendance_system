<?php
session_start();

// If already logged in, redirect to home page
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Database configuration
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'attendance_system';

// Create connection
$conn = mysqli_connect($host, $user, $pass, $dbname);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Initialize variables
$error = '';
$success = '';
$formData = [
    'fullname' => '',
    'username' => '',
    'email' => '',
    'role' => 'student'
];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get and sanitize form data
    $formData['fullname'] = mysqli_real_escape_string($conn, trim($_POST['fullname']));
    $formData['username'] = mysqli_real_escape_string($conn, trim($_POST['username']));
    $formData['email'] = mysqli_real_escape_string($conn, trim($_POST['email']));
    $formData['role'] = mysqli_real_escape_string($conn, $_POST['role']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validation
    if (empty($formData['fullname']) || empty($formData['username']) || empty($formData['email']) || empty($password)) {
        $error = 'All fields are required';
    } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $formData['username'])) {
        $error = 'Username can only contain letters, numbers, and underscores';
    } else {
        // Check if username or email already exists
        $check_query = "SELECT id FROM users WHERE username = '{$formData['username']}' OR email = '{$formData['email']}'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            $error = 'Username or email already exists';
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user into database
            $insert_query = "INSERT INTO users (username, email, password, full_name, role) 
                            VALUES ('{$formData['username']}', '{$formData['email']}', '$hashed_password', '{$formData['fullname']}', '{$formData['role']}')";
            
            if (mysqli_query($conn, $insert_query)) {
                $success = 'Registration successful! You can now login.';
                
                // Get the new user ID
                $new_user_id = mysqli_insert_id($conn);
                
                // If role is student, create a student record
                if ($formData['role'] === 'student') {
                    $student_insert = "INSERT INTO students (user_id, full_name) VALUES ('$new_user_id', '{$formData['fullname']}')";
                    mysqli_query($conn, $student_insert);
                }
                
                // Clear form data on success
                $formData = ['fullname' => '', 'username' => '', 'email' => '', 'role' => 'student'];
                
                // Redirect to login page after 2 seconds
                header("refresh:2;url=login.php?registered=success");
            } else {
                $error = 'Registration failed: ' . mysqli_error($conn);
            }
        }
    }
}

// Close connection
mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Student Attendance System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .register-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            width: 90%;
            max-width: 500px;
            padding: 40px;
        }
        h2 {
            color: #2c3e50;
            text-align: center;
            margin-bottom: 30px;
            font-size: 28px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 500;
        }
        input, select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        input:focus, select:focus {
            outline: none;
            border-color: #667eea;
        }
        .btn {
            width: 100%;
            padding: 14px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
            margin-top: 10px;
        }
        .btn:hover {
            background: #5a67d8;
        }
        .login-link {
            text-align: center;
            margin-top: 20px;
            color: #7f8c8d;
        }
        .login-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        .login-link a:hover {
            text-decoration: underline;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        .success {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        .password-hint {
            font-size: 12px;
            color: #7f8c8d;
            margin-top: 5px;
        }
        .back-home {
            text-align: center;
            margin-top: 15px;
        }
        .back-home a {
            color: #7f8c8d;
            text-decoration: none;
            font-size: 14px;
        }
        .back-home a:hover {
            color: #2c3e50;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <h2>📝 Create Account</h2>
        
        <?php if ($error): ?>
            <div class="error">❌ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="success">✅ <?php echo htmlspecialchars($success); ?> Redirecting to login...</div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="fullname" required placeholder="Enter your full name"
                       value="<?php echo htmlspecialchars($formData['fullname']); ?>">
            </div>

            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required placeholder="Choose a username"
                       value="<?php echo htmlspecialchars($formData['username']); ?>">
                <div class="password-hint">Letters, numbers, and underscores only</div>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required placeholder="Enter your email"
                       value="<?php echo htmlspecialchars($formData['email']); ?>">
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Create a password">
                <div class="password-hint">Minimum 6 characters</div>
            </div>

            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" required placeholder="Confirm your password">
            </div>

            <div class="form-group">
                <label>Role</label>
                <select name="role">
                    <option value="student" <?php echo $formData['role'] == 'student' ? 'selected' : ''; ?>>Student</option>
                    <option value="teacher" <?php echo $formData['role'] == 'teacher' ? 'selected' : ''; ?>>Teacher</option>
                </select>
            </div>

            <button type="submit" class="btn">Register</button>
        </form>

        <div class="login-link">
            Already have an account? <a href="login.php">Login here</a>
        </div>
        
        <div class="back-home">
            <a href="index.php">← Back to Home</a>
        </div>
    </div>
</body>
</html>