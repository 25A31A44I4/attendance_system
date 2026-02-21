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
$studentData = [
    'full_name' => 'Not set',
    'roll_number' => 'Not entered',
    'department' => 'Not selected'
];

// Fetch student data from database
$query = "SELECT u.full_name, u.email, 
                 s.roll_number, s.department, s.id as student_id
          FROM users u 
          LEFT JOIN students s ON u.id = s.user_id 
          WHERE u.id = '$user_id'";

$result = mysqli_query($conn, $query);

$student_id = null;
if (mysqli_num_rows($result) > 0) {
    $user = mysqli_fetch_assoc($result);
    $studentData['full_name'] = $user['full_name'] ?? 'Not set';
    $studentData['roll_number'] = $user['roll_number'] ?? 'Not entered';
    $studentData['department'] = $user['department'] ?? 'Not selected';
    $student_id = $user['student_id'] ?? null;
}

// Months array
$months = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December'
];

// Initialize attendance data array
$attendanceData = [];
$totalPresent = 0;
$totalAbsent = 0;
$totalDays = 0;

// If student exists, fetch real attendance data
if ($student_id) {
    // Get current year
    $currentYear = date('Y');
    
    // Fetch attendance for each month
    for ($m = 1; $m <= 12; $m++) {
        $monthData = [];
        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $m, $currentYear);
        
        // Query attendance for this month
        $month_query = "SELECT DAY(date) as day, status 
                        FROM attendance 
                        WHERE student_id = '$student_id' 
                        AND MONTH(date) = '$m' 
                        AND YEAR(date) = '$currentYear'
                        ORDER BY date";
        
        $month_result = mysqli_query($conn, $month_query);
        
        // Create array with status for each day
        $attendanceByDay = [];
        while ($row = mysqli_fetch_assoc($month_result)) {
            $attendanceByDay[$row['day']] = $row['status'];
        }
        
        // Fill in all days
        for ($d = 1; $d <= $daysInMonth; $d++) {
            if (isset($attendanceByDay[$d])) {
                $status = $attendanceByDay[$d];
                $monthData[] = $status;
                
                // Count totals
                if ($status == 'present' || $status == 'late') {
                    $totalPresent++;
                } else if ($status == 'absent') {
                    $totalAbsent++;
                }
                $totalDays++;
            } else {
                $monthData[] = 'not-marked';
            }
        }
        
        $attendanceData[$m] = $monthData;
    }
} else {
    // Generate random data for demo if no student record
    for ($m = 1; $m <= 12; $m++) {
        $monthData = [];
        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $m, 2024);
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $rand = mt_rand(1, 100);
            if ($rand <= 70) {
                $monthData[] = 'present';
                $totalPresent++;
            } else if ($rand <= 90) {
                $monthData[] = 'absent';
                $totalAbsent++;
            } else {
                $monthData[] = 'not-marked';
            }
            $totalDays++;
        }
        $attendanceData[$m] = $monthData;
    }
}

// Calculate percentage
$attendancePercentage = $totalDays > 0 ? round(($totalPresent / $totalDays) * 100) : 0;

// Handle AJAX request for toggling attendance (if teacher)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    if ($_POST['action'] === 'toggle_attendance' && $student_id) {
        $month = intval($_POST['month']);
        $day = intval($_POST['day']);
        $status = mysqli_real_escape_string($conn, $_POST['status']);
        $currentYear = date('Y');
        
        $date = "$currentYear-$month-$day";
        
        // Check if attendance record exists
        $check_query = "SELECT id FROM attendance WHERE student_id = '$student_id' AND date = '$date'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            // Update existing
            $update_query = "UPDATE attendance SET status = '$status' WHERE student_id = '$student_id' AND date = '$date'";
            mysqli_query($conn, $update_query);
        } else {
            // Insert new
            $insert_query = "INSERT INTO attendance (student_id, date, status, marked_by) VALUES ('$student_id', '$date', '$status', '$user_id')";
            mysqli_query($conn, $insert_query);
        }
        
        echo json_encode(['success' => true]);
        exit();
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
    <title>12-Month Attendance - Attendance System</title>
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
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        .header-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        h1 {
            color: #2c3e50;
            margin-bottom: 1rem;
            text-align: center;
        }
        .student-summary {
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
            gap: 1rem;
            margin: 1.5rem 0;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 10px;
        }
        .summary-item {
            text-align: center;
        }
        .summary-label {
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        .summary-value {
            color: #2c3e50;
            font-size: 1.2rem;
            font-weight: bold;
        }
        .legend {
            display: flex;
            justify-content: center;
            gap: 2rem;
            margin: 1.5rem 0;
            flex-wrap: wrap;
        }
        .legend-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .legend-color {
            width: 20px;
            height: 20px;
            border-radius: 4px;
        }
        .present { background: #2ecc71; }
        .absent { background: #e74c3c; }
        .late { background: #f39c12; }
        .not-marked { background: #bdc3c7; }
        
        .months-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin: 2rem 0;
        }
        .month-card {
            background: white;
            border-radius: 12px;
            padding: 1.2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .month-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #f0f0f0;
        }
        .month-name {
            font-size: 1.2rem;
            font-weight: bold;
            color: #2c3e50;
        }
        .month-stats {
            font-size: 0.85rem;
            color: #7f8c8d;
        }
        .days-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 5px;
        }
        .day {
            aspect-ratio: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            font-weight: bold;
            border-radius: 4px;
            cursor: pointer;
            transition: transform 0.2s;
        }
        .day:hover {
            transform: scale(1.1);
        }
        .day.present {
            background: #2ecc71;
            color: white;
        }
        .day.absent {
            background: #e74c3c;
            color: white;
        }
        .day.late {
            background: #f39c12;
            color: white;
        }
        .day.not-marked {
            background: #bdc3c7;
            color: #2c3e50;
        }
        .summary-stats {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin: 2rem 0;
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .stat-box {
            text-align: center;
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #2c3e50;
        }
        .stat-label {
            color: #7f8c8d;
        }
        .btn-group {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin: 2rem 0;
            flex-wrap: wrap;
        }
        .btn {
            padding: 0.8rem 2rem;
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
        .btn-success {
            background: #27ae60;
            color: white;
        }
        .btn-success:hover {
            background: #2ecc71;
        }
        .role-badge {
            display: inline-block;
            padding: 0.2rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
            margin-left: 0.5rem;
        }
        .role-teacher {
            background: #e74c3c;
            color: white;
        }
        .role-student {
            background: #3498db;
            color: white;
        }
        .no-data {
            text-align: center;
            padding: 3rem;
            color: #7f8c8d;
            font-size: 1.2rem;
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
            <a href="details.php">Details</a>
            <a href="attendance.php" class="active">Attendance</a>
        </div>
        <div class="user-info">
            <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'User'); ?></span>
            <span class="role-badge <?php echo $_SESSION['role'] == 'teacher' ? 'role-teacher' : 'role-student'; ?>">
                <?php echo htmlspecialchars($_SESSION['role'] ?? 'Student'); ?>
            </span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="header-card">
            <h1>12-Month Attendance Record</h1>
            
            <div class="student-summary">
                <div class="summary-item">
                    <div class="summary-label">Student Name</div>
                    <div class="summary-value"><?php echo htmlspecialchars($studentData['full_name']); ?></div>
                </div>
                <div class="summary-item">
                    <div class="summary-label">Roll Number</div>
                    <div class="summary-value"><?php echo htmlspecialchars($studentData['roll_number']); ?></div>
                </div>
                <div class="summary-item">
                    <div class="summary-label">Department</div>
                    <div class="summary-value"><?php echo htmlspecialchars($studentData['department']); ?></div>
                </div>
            </div>

            <div class="legend">
                <div class="legend-item">
                    <div class="legend-color present"></div>
                    <span>Present</span>
                </div>
                <div class="legend-item">
                    <div class="legend-color absent"></div>
                    <span>Absent</span>
                </div>
                <div class="legend-item">
                    <div class="legend-color late"></div>
                    <span>Late</span>
                </div>
                <div class="legend-item">
                    <div class="legend-color not-marked"></div>
                    <span>Not Marked</span>
                </div>
            </div>
        </div>

        <?php if ($studentData['roll_number'] === 'Not entered'): ?>
            <div class="no-data">
                <p>⚠️ Please complete your profile first.</p>
                <p>Go to <a href="rollnumber.php">Roll Number</a> page to set up your information.</p>
            </div>
        <?php else: ?>
            <div class="months-grid" id="monthsGrid">
                <?php
                foreach ($months as $index => $monthName):
                    $monthNum = $index + 1;
                    $monthData = $attendanceData[$monthNum] ?? [];
                    $daysInMonth = count($monthData);
                    $monthPresent = 0;
                    $monthAbsent = 0;
                    
                    foreach ($monthData as $status) {
                        if ($status == 'present' || $status == 'late') $monthPresent++;
                        else if ($status == 'absent') $monthAbsent++;
                    }
                ?>
                    <div class="month-card">
                        <div class="month-header">
                            <span class="month-name"><?php echo $monthName; ?></span>
                            <span class="month-stats"><?php echo $monthPresent; ?> P / <?php echo $monthAbsent; ?> A</span>
                        </div>
                        <div class="days-grid">
                            <?php for ($d = 1; $d <= $daysInMonth; $d++): 
                                $status = $monthData[$d-1] ?? 'not-marked';
                            ?>
                                <div class="day <?php echo $status; ?>" 
                                     title="Day <?php echo $d; ?>: <?php echo ucfirst($status); ?>"
                                     data-month="<?php echo $monthNum; ?>"
                                     data-day="<?php echo $d; ?>"
                                     data-status="<?php echo $status; ?>"
                                     onclick="<?php echo ($_SESSION['role'] == 'teacher') ? 'toggleAttendance(this)' : ''; ?>">
                                    <?php echo $d; ?>
                                </div>
                            <?php endfor; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="summary-stats">
                <div class="stat-box">
                    <div class="stat-number"><?php echo $totalDays; ?></div>
                    <div class="stat-label">Total Days</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo $totalPresent; ?></div>
                    <div class="stat-label">Present</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo $totalAbsent; ?></div>
                    <div class="stat-label">Absent</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo $attendancePercentage; ?>%</div>
                    <div class="stat-label">Attendance %</div>
                </div>
            </div>
        <?php endif; ?>

        <div class="btn-group">
            <a href="details.php" class="btn btn-secondary">← Back to Details</a>
            <?php if ($_SESSION['role'] == 'teacher'): ?>
                <button class="btn btn-success" onclick="location.reload()">🔄 Refresh Data</button>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($_SESSION['role'] == 'teacher'): ?>
    <script>
        function toggleAttendance(element) {
            const month = element.dataset.month;
            const day = element.dataset.day;
            const currentStatus = element.dataset.status;
            
            // Cycle through statuses: present -> absent -> late -> not-marked
            let newStatus;
            if (currentStatus === 'present') newStatus = 'absent';
            else if (currentStatus === 'absent') newStatus = 'late';
            else if (currentStatus === 'late') newStatus = 'not-marked';
            else newStatus = 'present';
            
            // Send AJAX request to update attendance
            const formData = new FormData();
            formData.append('action', 'toggle_attendance');
            formData.append('month', month);
            formData.append('day', day);
            formData.append('status', newStatus);
            
            fetch('attendance.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update the UI
                    element.className = `day ${newStatus}`;
                    element.dataset.status = newStatus;
                    element.title = `Day ${day}: ${newStatus.charAt(0).toUpperCase() + newStatus.slice(1)}`;
                    
                    // Refresh page after short delay to update stats
                    setTimeout(() => {
                        location.reload();
                    }, 500);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to update attendance');
            });
        }
    </script>
    <?php endif; ?>
</body>
</html>