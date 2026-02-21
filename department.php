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
$current_dept = '';

// Fetch current department from database
$query = "SELECT department FROM students WHERE user_id = '$user_id'";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);
    $current_dept = $row['department'] ?? '';
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['department'])) {
    $department = mysqli_real_escape_string($conn, $_POST['department']);
    
    if (empty($department)) {
        $message = 'Please select a department';
        $message_class = 'error';
    } else {
        // Check if student record exists
        $check_query = "SELECT id FROM students WHERE user_id = '$user_id'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            // Update existing record
            $update_query = "UPDATE students SET department = '$department' WHERE user_id = '$user_id'";
            if (mysqli_query($conn, $update_query)) {
                $message = "✅ Department $department selected successfully!";
                $message_class = 'success';
                $current_dept = $department;
            } else {
                $message = '❌ Error updating department: ' . mysqli_error($conn);
                $message_class = 'error';
            }
        } else {
            // Insert new record with user_id and department
            $insert_query = "INSERT INTO students (user_id, department) VALUES ('$user_id', '$department')";
            if (mysqli_query($conn, $insert_query)) {
                $message = "✅ Department $department selected successfully!";
                $message_class = 'success';
                $current_dept = $department;
            } else {
                $message = '❌ Error saving department: ' . mysqli_error($conn);
                $message_class = 'error';
            }
        }
        
        // Store in session as well
        $_SESSION['department'] = $department;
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
    <title>Select Department - Attendance System</title>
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
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        .header {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            text-align: center;
            margin-bottom: 2rem;
        }
        .header h1 {
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }
        .header p {
            color: #7f8c8d;
        }
        .message {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            text-align: center;
        }
        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .dept-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            margin: 2rem 0;
        }
        .dept-card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            border: 3px solid transparent;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .dept-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }
        .dept-card.selected {
            border-color: #667eea;
            background: #f0f4ff;
        }
        .dept-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        .dept-card h3 {
            font-size: 1.5rem;
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }
        .dept-card p {
            color: #7f8c8d;
        }
        .info-bar {
            background: white;
            border-radius: 10px;
            padding: 1rem 2rem;
            margin: 2rem 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .selected-info {
            font-size: 1.1rem;
            color: #2c3e50;
        }
        .selected-info span {
            font-weight: bold;
            color: #667eea;
        }
        .btn {
            padding: 0.8rem 2rem;
            background: #2c3e50;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            cursor: pointer;
            transition: background 0.3s;
            text-decoration: none;
            display: inline-block;
            margin-left: 0.5rem;
        }
        .btn:hover {
            background: #34495e;
        }
        .btn-primary {
            background: #667eea;
        }
        .btn-primary:hover {
            background: #5a67d8;
        }
        .btn:disabled {
            background: #bdc3c7;
            cursor: not-allowed;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">📚 Student Attendance System</div>
        <div class="nav-links">
            <a href="index.php">Home</a>
            <a href="department.php" class="active">Department</a>
            <a href="rollnumber.php">Roll Number</a>
            <a href="details.php">Details</a>
            <a href="attendance.php">Attendance</a>
        </div>
        <div class="user-info">
            <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'User'); ?></span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="header">
            <h1>Select Your Department</h1>
            <p>Choose your department to proceed with attendance tracking</p>
        </div>

        <?php if ($message): ?>
            <div class="message <?php echo $message_class; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" id="deptForm">
            <div class="dept-grid">
                <?php
                $departments = [
                    'CSE' => ['icon' => '💻', 'name' => 'Computer Science & Engineering'],
                    'ECE' => ['icon' => '📡', 'name' => 'Electronics & Communication'],
                    'MECH' => ['icon' => '🔧', 'name' => 'Mechanical Engineering'],
                    'CIVIL' => ['icon' => '🏗️', 'name' => 'Civil Engineering'],
                    'EEE' => ['icon' => '⚡', 'name' => 'Electrical & Electronics'],
                    'IT' => ['icon' => '🌐', 'name' => 'Information Technology']
                ];
                
                foreach ($departments as $code => $dept): 
                    $selected_class = ($current_dept == $code) ? 'selected' : '';
                ?>
                    <div class="dept-card <?php echo $selected_class; ?>" onclick="selectDepartment('<?php echo $code; ?>')">
                        <div class="dept-icon"><?php echo $dept['icon']; ?></div>
                        <h3><?php echo $code; ?></h3>
                        <p><?php echo $dept['name']; ?></p>
                    </div>
                <?php endforeach; ?>
            </div>

            <input type="hidden" name="department" id="selectedDept" value="<?php echo htmlspecialchars($current_dept); ?>">

            <div class="info-bar">
                <div class="selected-info" id="selectedDeptDisplay">
                    📌 Selected: <span><?php echo $current_dept ? htmlspecialchars($current_dept) : 'None'; ?></span>
                </div>
                <div>
                    <button type="submit" class="btn btn-primary">Save Department</button>
                    <a href="rollnumber.php" class="btn">Continue to Roll Number →</a>
                </div>
            </div>
        </form>
    </div>

    <script>
        function selectDepartment(dept) {
            // Remove selected class from all cards
            document.querySelectorAll('.dept-card').forEach(card => {
                card.classList.remove('selected');
            });
            
            // Add selected class to clicked card
            event.currentTarget.classList.add('selected');
            
            // Update hidden input
            document.getElementById('selectedDept').value = dept;
            
            // Update display
            document.getElementById('selectedDeptDisplay').innerHTML = `📌 Selected: <span>${dept}</span>`;
        }

        // Form validation
        document.getElementById('deptForm').addEventListener('submit', function(e) {
            const selectedDept = document.getElementById('selectedDept').value;
            if (!selectedDept) {
                e.preventDefault();
                alert('Please select a department first!');
            }
        });
    </script>
</body>
</html>