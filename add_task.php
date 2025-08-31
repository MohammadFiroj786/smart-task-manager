<?php
session_start();
require_once "dashboard.php";

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $user_id = (int)$_SESSION['user'];
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $due_date = $_POST['due_date'] ?? null;

    if ($title !== '' && $due_date) {
        $stmt = $conn->prepare("INSERT INTO tasks (title, description, due_date, user_id) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("sssi", $title, $description, $due_date, $user_id);
        $stmt->execute();
        $stmt->close();
    }
}

header("Location: dashboard.php");
exit;
