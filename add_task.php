<?php
session_start();
include "dp.php";

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $user_id = (int)$_SESSION['user'];
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $due_date = $_POST['due_date'] ?? null;
    $priority = $_POST['priority'] ?? 'Low';
    $assign_email = trim($_POST['assign_email'] ?? '');

    $assigned_to = NULL;

    // Check if assign email exists
    if ($assign_email) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
        $stmt->bind_param("s", $assign_email);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $assigned_to = $result->fetch_assoc()['id'];
        } else {
            $_SESSION['error'] = "User with email $assign_email not found!";
            header("Location: dashboard.php");
            exit;
        }
        $stmt->close();
    }

    if ($title !== '' && $due_date) {
        $stmt = $conn->prepare("INSERT INTO tasks (title, description, due_date, user_id, priority, assigned_to) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssisi", $title, $description, $due_date, $user_id, $priority, $assigned_to);
        $stmt->execute();
        $task_id = $stmt->insert_id;
        $stmt->close();

        // Create notification if assigned
        if ($assigned_to) {
            $stmt2 = $conn->prepare("INSERT INTO notifications (task_id, user_id) VALUES (?, ?)");
            $stmt2->bind_param("ii", $task_id, $assigned_to);
            $stmt2->execute();
            $stmt2->close();
        }
    }

    header("Location: dashboard.php");
    exit;
}
?>
