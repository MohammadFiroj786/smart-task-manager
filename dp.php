<?php
// Detect if running on localhost or InfinityFree
if ($_SERVER['SERVER_NAME'] == "localhost") {
    // Localhost (XAMPP) settings
    $host = "localhost";     // MySQL Host
    $user = "root";          // Default XAMPP user
    $pass = "";              // Default XAMPP password (empty)
    $db   = "todo_app";      // Create this DB in phpMyAdmin
} else {
    // InfinityFree Hosting settings
    $host = "sql213.infinityfree.com";
    $user = "if0_39829579";
    $pass = "Mohammadfiroj78";   // Your InfinityFree DB password
    $db   = "if0_39829579_todo_app";
}

// Create connection
$conn = new mysqli($host, $user, $pass, $db);

// Check connection
if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

// Optional: show errors during development (disable later for production)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset("utf8mb4");
?>
