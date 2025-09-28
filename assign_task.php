<?php
session_start();
include "dp.php";

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = (int)$_SESSION['user']; // assigner
    $title = trim($_POST['title']);
    $description = trim($_POST['description'] ?? '');
    $due_date = $_POST['due_date'];
    $priority = $_POST['priority'];
    $assignee_email = trim($_POST['assignee_email']);

    // Find assignee
    $assignee = $conn->query("SELECT id FROM users WHERE email='$assignee_email'")->fetch_assoc();
    if (!$assignee) {
        $_SESSION['error'] = "No user found with this email.";
        header("Location: dashboard.php");
        exit;
    }
    $assignee_id = $assignee['id'];

    // Insert task
    $stmt = $conn->prepare("INSERT INTO tasks (title, description, due_date, priority) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $title, $description, $due_date, $priority);
    $stmt->execute();
    $task_id = $stmt->insert_id;
    $stmt->close();

    // Insert notification for assignee
    $stmt2 = $conn->prepare("INSERT INTO notifications (task_id, user_id, status) VALUES (?, ?, 'pending')");
    $stmt2->bind_param("ii", $task_id, $assignee_id);
    $stmt2->execute();
    $stmt2->close();

    $_SESSION['success'] = "Task assigned successfully!";
    header("Location: dashboard.php");
    exit;
}
