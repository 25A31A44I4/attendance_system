<?php
session_start();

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

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$warning = '';
$studentData = [
    'full_name' => 'Not set',
    'roll_number' => 'Not entered',
    'department' => 'Not selected',
    'email' => '',
    'contact' => '+91 98765 43210',
    'batch' => '2024-2028',
    'year' => '3rd Year',
    'semester' => '6th Semester'
];

// Fetch student data from database
$query = "SELECT u.full_name, u.email, u.role, 
                 s.roll_number, s.department, s.year, s.semester, s.contact
          FROM users u 
          LEFT JOIN students s ON u.id = s.user_id 
          WHERE u.id = '$user_id'";

$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) > 0) {
    $user = mysqli_fetch_assoc($result);
    
    $studentData['full_name'] = $user['full_name'] ?? 'Not set';
    $studentData['roll_number'] = $user['roll_number'] ?? 'Not entered';
    $studentData['department'] = $user['department'] ?? 'Not selected';
    $studentData['email'] = $user['email'] ?? '';
    $studentData['contact'] = $user['contact'] ?? '+91 98765 43210';
    $studentData['year'] = $user['year'] ?? '3rd Year';
    $studentData['semester'] = $user['semester'] ?? '6th Semester';
    
    // Generate email from roll number if not set
    if (empty($studentData['email']) && $studentData['roll_number'] !== 'Not entered') {
        $studentData['email'] = strtolower($studentData['roll_number']) . '@student.college.edu';
    }
    
    // Check for missing required data
    if (empty($user['department']) || empty($user['roll_number'])) {
        $warning = '⚠️ Please complete all required information';
    }
}

// Calculate attendance statistics (you can modify this based on your attendance table)
$attendance_query = "SELECT 
                        COUNT(*) as total_days,
                        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days
                     FROM attendance 
                     WHERE student_id = (SELECT id FROM students WHERE user_id = '$user_id')";

$attendance_result = mysqli_query($conn, $attendance_query);
$attendance_stats = mysqli_fetch_assoc($attendance_result);

$total_days = $attendance_stats['total_days'] ?? 0;
$present_days = $attendance_stats['present_days'] ?? 0;
$attendance_percentage = $total_days > 0 ? round(($present_days / $total_days) * 100) : 85; // Default 85% if no data
$absent_percentage = 100 - $attendance_percentage;

// Close connection
mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Details - Attendance System</title>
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
        }
        .logout-btn:hover {
            background: #c0392b;
        }
        .container {
            max-width: 900px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        .card {
            background: white;
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        h1 {
            color: #2c3e50;
            margin-bottom: 2rem;
            text-align: center;
        }
        .warning {
            background: #fff3cd;
            color: #856404;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            text-align: center;
        }
        .warning a {
            color: #2c3e50;
            font-weight: bold;
            text-decoration: none;
        }
        .warning a:hover {
            text-decoration: underline;
        }
        .profile-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .profile-icon {
            font-size: 5rem;
            margin-bottom: 1rem;
        }
        .details-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin: 2rem 0;
        }
        .detail-item {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 10px;
        }
        .detail-item.full-width {
            grid-column: span 2;
        }
        .detail-label {
            font-size: 0.9rem;
            color: #7f8c8d;
            margin-bottom: 0.3rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .detail-value {
            font-size: 1.3rem;
            color: #2c3e50;
            font-weight: bold;
        }
        .progress-section {
            margin: 2rem 0;
        }
        .progress-title {
            font-size: 1.1rem;
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }
        .progress-bar {
            background: #e0e0e0;
            height: 10px;
            border-radius: 5px;
            overflow: hidden;
        }
        .progress-fill {
            background: #667eea;
            height: 100%;
            width: <?php echo $attendance_percentage; ?>%;
            border-radius: 5px;
        }
        .progress-stats {
            display: flex;
            justify-content: space-between;
            margin-top: 0.5rem;
            color: #7f8c8d;
        }
        .btn-group {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
            flex-wrap: wrap;
        }
        .btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary {
            background: #667eea;
            color: white;
        }
        .btn-primary:hover {
            background: #5a67d8;
        }
        .btn-secondary {
            background: #2c3e50;
            color: white;
        }
        .btn-secondary:hover {
            background: #34495e;
        }
        .missing-data {
            color: #e74c3c;
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">📚 Student Attendance System</div>
        <div class="nav-links">
            <a href="index.php">Home</a>
            <a href="department.php">Department</a>
            <a href="rollnumber.php">Roll Number</a>
            <a href="details.php" class="active">Details</a>
            <a href="attendance.php">Attendance</a>
        </div>
        <div class="user-info">
            <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'User'); ?></span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="card">
            <h1>Student Details</h1>

            <?php if ($warning): ?>
                <div class="warning">
                    <?php echo $warning; ?>
                    <?php if ($studentData['department'] === 'Not selected'): ?>
                        <br>➡️ Please <a href="department.php">select a department</a>
                    <?php endif; ?>
                    <?php if ($studentData['roll_number'] === 'Not entered'): ?>
                        <br>➡️ Please <a href="rollnumber.php">enter your roll number</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="profile-header">
                <div class="profile-icon">👨‍🎓</div>
            </div>

            <div class="details-grid">
                <div class="detail-item">
                    <div class="detail-label">Full Name</div>
                    <div class="detail-value"><?php echo htmlspecialchars($studentData['full_name']); ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Roll Number</div>
                    <div class="detail-value"><?php echo htmlspecialchars($studentData['roll_number']); ?></div>
                    <?php if ($studentData['roll_number'] === 'Not entered'): ?>
                        <div class="missing-data">⚠️ Not set</div>
                    <?php endif; ?>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Department</div>
                    <div class="detail-value"><?php echo htmlspecialchars($studentData['department']); ?></div>
                    <?php if ($studentData['department'] === 'Not selected'): ?>
                        <div class="missing-data">⚠️ Not set</div>
                    <?php endif; ?>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Year</div>
                    <div class="detail-value"><?php echo htmlspecialchars($studentData['year']); ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Semester</div>
                    <div class="detail-value"><?php echo htmlspecialchars($studentData['semester']); ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Email</div>
                    <div class="detail-value"><?php echo htmlspecialchars($studentData['email']); ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Contact</div>
                    <div class="detail-value"><?php echo htmlspecialchars($studentData['contact']); ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Batch</div>
                    <div class="detail-value"><?php echo htmlspecialchars($studentData['batch']); ?></div>
                </div>
            </div>

            <div class="progress-section">
                <div class="progress-title">Overall Attendance</div>
                <div class="progress-bar">
                    <div class="progress-fill"></div>
                </div>
                <div class="progress-stats">
                    <span><?php echo $attendance_percentage; ?>% Present</span>
                    <span><?php echo $absent_percentage; ?>% Absent</span>
                </div>
            </div>

            <div class="btn-group">
                <a href="rollnumber.php" class="btn btn-secondary">← Edit Roll Number</a>
                <a href="attendance.php" class="btn btn-primary">View Full Attendance →</a>
            </div>
        </div>
    </div>
</body>
</html>