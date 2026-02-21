<?php
require_once 'config.php';

// Check if user is logged in

$currentUser = null;

if ($isLoggedIn) {
    $currentUser = getCurrentUser($conn);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Attendance System - Home</title>
    <style>
        /* Your existing CSS here - unchanged */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .navbar {
            background: white;
            padding: 1rem 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        .logo {
            font-size: 1.5rem;
            font-weight: bold;
            color: #2c3e50;
        }
        .nav-links {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .nav-links a {
            text-decoration: none;
            color: #2c3e50;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            transition: background 0.3s;
        }
        .nav-links a:hover, .nav-links a.active {
            background: #667eea;
            color: white;
        }
        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .user-info span {
            color: #2c3e50;
            font-weight: 500;
        }
        .logout-btn {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-size: 0.9rem;
        }
        .logout-btn:hover {
            background: #c0392b;
        }
        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        .hero {
            background: white;
            border-radius: 20px;
            padding: 3rem;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            margin-bottom: 2rem;
        }
        .hero h1 {
            font-size: 2.5rem;
            color: #2c3e50;
            margin-bottom: 1rem;
        }
        .hero p {
            font-size: 1.2rem;
            color: #7f8c8d;
            margin-bottom: 2rem;
        }
        .features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }
        .feature-card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .feature-card:hover {
            transform: translateY(-5px);
        }
        .feature-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        .feature-card h3 {
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }
        .feature-card p {
            color: #7f8c8d;
        }
        .auth-section {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-top: 2rem;
        }
        .auth-section h2 {
            color: #2c3e50;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        .auth-form {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            justify-content: center;
        }
        .auth-form input {
            padding: 0.8rem 1.5rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            min-width: 250px;
        }
        .auth-form input:focus {
            outline: none;
            border-color: #667eea;
        }
        .auth-form button {
            padding: 0.8rem 2rem;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            cursor: pointer;
            transition: background 0.3s;
        }
        .auth-form button:hover {
            background: #5a67d8;
        }
        .auth-message {
            text-align: center;
            margin-top: 1rem;
            font-weight: bold;
        }
        .welcome-section {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-top: 2rem;
            text-align: center;
        }
        .welcome-section h2 {
            color: #2c3e50;
            margin-bottom: 1rem;
        }
        .welcome-section p {
            color: #7f8c8d;
            margin: 0.5rem 0;
        }
        .get-started {
            text-align: center;
            margin-top: 2rem;
        }
        .btn {
            display: inline-block;
            padding: 1rem 2.5rem;
            background: #2c3e50;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 1.1rem;
            transition: background 0.3s;
        }
        .btn:hover {
            background: #34495e;
        }
        .register-link {
            text-align: center;
            margin-top: 1rem;
        }
        .register-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        .register-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">📚 Student Attendance System</div>
        <div class="nav-links">
            <a href="index.php" class="active">Home</a>
            <a href="department.php">Department</a>
            <a href="rollnumber.php">Roll Number</a>
            <a href="details.php">Details</a>
            <a href="attendance.php">Attendance</a>
        </div>
        <?php if ($isLoggedIn && $currentUser): ?>
        <div class="user-info">
            <span>Welcome, <?php echo htmlspecialchars($currentUser['full_name'] ?? 'User'); ?></span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
        <?php endif; ?>
    </nav>

    <div class="container">
        <div class="hero">
            <h1>Welcome to Student Attendance Management System</h1>
            <p>Efficiently track and manage student attendance across all departments</p>
            <?php if ($isLoggedIn): ?>
            <div class="get-started">
                <a href="department.php" class="btn">Get Started →</a>
            </div>
            <?php endif; ?>
        </div>

        <div class="features">
            <div class="feature-card">
                <div class="feature-icon">🏛️</div>
                <h3>Department Selection</h3>
                <p>Choose from multiple departments like CSE, ECE, MECH, and more</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🔢</div>
                <h3>Roll Number Entry</h3>
                <p>Enter student roll numbers for personalized tracking</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">📋</div>
                <h3>Student Details</h3>
                <p>View complete student information and profile</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">📅</div>
                <h3>12-Month Attendance</h3>
                <p>Track attendance for each day across all months</p>
            </div>
        </div>

        <?php if (!$isLoggedIn): ?>
        <div class="auth-section">
            <h2>Login to Access System</h2>
            <form action="login.php" method="POST" class="auth-form">
                <input type="text" name="username" placeholder="Username" required>
                <input type="password" name="password" placeholder="Password" required>
                <button type="submit">Login</button>
            </form>
            <?php if (isset($_GET['error'])): ?>
                <div class="auth-message" style="color: #e74c3c;">❌ <?php echo htmlspecialchars($_GET['error']); ?></div>
            <?php endif; ?>
            <div class="register-link">
                Don't have an account? <a href="register.php">Register here</a>
            </div>
        </div>
        <?php else: ?>
        <div class="welcome-section">
            <h2>Your Dashboard</h2>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($currentUser['full_name'] ?? 'N/A'); ?></p>
            <p><strong>Username:</strong> <?php echo htmlspecialchars($currentUser['username'] ?? 'N/A'); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($currentUser['email'] ?? 'N/A'); ?></p>
            <p><strong>Role:</strong> <?php echo htmlspecialchars($currentUser['role'] ?? 'Student'); ?></p>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>