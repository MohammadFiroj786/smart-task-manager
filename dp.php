<?php
// Update credentials if needed
$conn = new mysqli("localhost", "root", "", "todo_app");
if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}
// Optional: show errors during development
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset("utf8mb4");
