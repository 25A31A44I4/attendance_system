<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root'); // XAMPP default username
define('DB_PASS', ''); // XAMPP default password is empty
define('DB_NAME', 'attendance_system');

// First connect without database
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Create database if it doesn't exist
$sql = "CREATE DATABASE IF NOT EXISTS " . DB_NAME;
if (mysqli_query($conn, $sql)) {
    // Now connect with database
    mysqli_close($conn);
    $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
} else {
    die("Error creating database: " . mysqli_error($conn));
}

// Check connection with database
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Set charset
mysqli_set_charset($conn, "utf8mb4");

// Start session if not started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>