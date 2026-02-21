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
$message = '';
$message_class = '';
$rollNumber = '';
$department = '';

// Get user's department from database if exists
$dept_query = "SELECT department FROM students WHERE user_id = '$user_id'";
$dept_result = mysqli_query($conn, $dept_query);
if (mysqli_num_rows($dept_result) > 0) {
    $dept_row = mysqli_fetch_assoc($dept_result);
    $department = $dept_row['department'];
}

// Get user's roll number from database if exists
$roll_query = "SELECT roll_number FROM students WHERE user_id = '$user_id'";
$roll_result = mysqli_query($conn, $roll_query);
if (mysqli_num_rows($roll_result) > 0) {
    $roll_row = mysqli_fetch_assoc($roll_result);
    $rollNumber = $roll_row['roll_number'];
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rollNumber = mysqli_real_escape_string($conn, $_POST['rollNumber']);
    $department = mysqli_real_escape_string($conn, $_POST['department']);
    
    if (empty($rollNumber)) {
        $message = 'Please enter a valid roll number';
        $message_class = 'error';
    } else {
        // Check if student record exists
        $check_query = "SELECT id FROM students WHERE user_id = '$user_id'";
        $check_result = mysqli_query($conn, $check_query);
        
        // Generate student name based on roll number or use session name
        $studentName = $_SESSION['full_name'] ?? generateStudentName($rollNumber);
        
        if (mysqli_num_rows($check_result) > 0) {
            // Update existing record
            $update_query = "UPDATE students SET roll_number = '$rollNumber', department = '$department' WHERE user_id = '$user_id'";
            if (mysqli_query($conn, $update_query)) {
                $message = "✅ Roll number $rollNumber updated successfully!";
                $message_class = 'success';
            } else {
                $message = '❌ Error updating roll number: ' . mysqli_error($conn);
                $message_class = 'error';
            }
        } else {
            // Insert new record
            $insert_query = "INSERT INTO students (user_id, roll_number, department, full_name) VALUES ('$user_id', '$rollNumber', '$department', '$studentName')";
            if (mysqli_query($conn, $insert_query)) {
                $message = "✅ Roll number $rollNumber saved successfully!";
                $message_class = 'success';
            } else {
                $message = '❌ Error saving roll number: ' . mysqli_error($conn);
                $message_class = 'error';
            }
        }
        
        // Store in session as well
        $_SESSION['rollNumber'] = $rollNumber;
        $_SESSION['studentName'] = $studentName;
    }
}

// Function to generate student name based on roll number
function generateStudentName($rollNumber) {
    $names = ['Aarav Sharma', 'Aditya Verma', 'Riya Patel', 'Arjun Singh', 'Neha Gupta', 'Rahul Kumar', 'Priya Mishra', 'Rohan Desai'];
    // Use roll number to consistently generate same name
    $index = abs(crc32($rollNumber)) % count($names);
    return $names[$index];
}

// Get department from POST or existing
$department = $_POST['department'] ?? $department;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enter Roll Number - Attendance System</title>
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
            font-size: 0.9rem;
        }
        .logout-btn:hover {
            background: #c0392b;
        }
        .container {
            max-width: 800px;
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
            margin-bottom: 0.5rem;
            text-align: center;
        }
        .subtitle {
            color: #7f8c8d;
            text-align: center;
            margin-bottom: 2rem;
        }
        .info-box {
            background: #f0f4ff;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            text-align: center;
        }
        .info-box p {
            color: #2c3e50;
            font-size: 1.1rem;
        }
        .info-box strong {
            color: #667eea;
        }
        .form-group {
            margin-bottom: 2rem;
        }
        label {
            display: block;
            margin-bottom: 0.5rem;
            color: #2c3e50;
            font-weight: bold;
            font-size: 1.1rem;
        }
        input[type="text"] {
            width: 100%;
            padding: 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1.1rem;
            transition: border-color 0.3s;
        }
        input[type="text"]:focus {
            outline: none;
            border-color: #667eea;
        }
        .btn-group {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
            margin: 2rem 0;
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
        .message {
            padding: 1rem;
            border-radius: 8px;
            text-align: center;
            font-weight: bold;
            margin-top: 1rem;
        }
        .success {
            background: #d4edda;
            color: #155724;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
        }
        .example-list {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin-top: 2rem;
        }
        .example-list h3 {
            color: #2c3e50;
            margin-bottom: 1rem;
        }
        .example-list ul {
            list-style: none;
            color: #7f8c8d;
        }
        .example-list li {
            padding: 0.3rem 0;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">📚 Student Attendance System</div>
        <div class="nav-links">
            <a href="index.php">Home</a>
            <a href="department.php">Department</a>
            <a href="rollnumber.php" class="active">Roll Number</a>
            <a href="details.php">Details</a>
            <a href="attendance.php">Attendance</a>
        </div>
        <div class="user-info">
            <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'User'); ?></span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="card">
            <h1>Enter Roll Number</h1>
            <p class="subtitle">Please enter your student roll number to continue</p>

            <div class="info-box" id="deptInfo">
                <p>Department: <strong><?php echo $department ? htmlspecialchars($department) : 'Not selected'; ?></strong></p>
            </div>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="rollNumber">Roll Number</label>
                    <input type="text" name="rollNumber" id="rollNumber" 
                           placeholder="e.g., 2024CSE001" 
                           value="<?php echo htmlspecialchars($rollNumber); ?>" required>
                </div>

                <input type="hidden" name="department" value="<?php echo htmlspecialchars($department); ?>">

                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">Save Roll Number</button>
                    <a href="department.php" class="btn btn-secondary">← Back to Department</a>
                    <a href="details.php" class="btn btn-primary">Next →</a>
                </div>
            </form>

            <?php if ($message): ?>
                <div id="message" class="message <?php echo $message_class; ?>">
                    <?php echo $message; ?>
                </div>
            <?php else: ?>
                <div id="message" class="message success">
                    Current Roll Number: <?php echo $rollNumber ? htmlspecialchars($rollNumber) : 'Not set'; ?>
                </div>
            <?php endif; ?>

            <div class="example-list">
                <h3>📝 Example Roll Numbers:</h3>
                <ul>
                    <li>2024CSE001 - Computer Science</li>
                    <li>2024ECE045 - Electronics</li>
                    <li>2024MECH078 - Mechanical</li>
                    <li>2024CIVIL092 - Civil</li>
                </ul>
            </div>
        </div>
    </div>
</body>
</html>
<?php mysqli_close($conn); ?>