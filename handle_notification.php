<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include "dp.php";

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user'];
$notif_id = (int)($_GET['id'] ?? 0);
$action = $_GET['action'] ?? '';

if ($notif_id > 0 && in_array($action, ['accept','reject'])) {

    if ($action === 'accept') {
        // Update notification status
        $conn->query("UPDATE notifications SET status='accepted' WHERE id=$notif_id AND user_id=$user_id");

        // Get task_id
        $task_row = $conn->query("SELECT task_id FROM notifications WHERE id=$notif_id")->fetch_assoc();
        if ($task_row) {
            $task_id = $task_row['task_id'];

            // Duplicate task for the accepting user
            $task = $conn->query("SELECT title, description, due_date, priority FROM tasks WHERE id=$task_id")->fetch_assoc();
            if ($task) {
                $stmt = $conn->prepare("INSERT INTO tasks (title, description, due_date, priority, user_id) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssi", $task['title'], $task['description'], $task['due_date'], $task['priority'], $user_id);
                $stmt->execute();
                $stmt->close();
            }
        }

    } elseif ($action === 'reject') {
        $conn->query("UPDATE notifications SET status='rejected' WHERE id=$notif_id AND user_id=$user_id");
    }
}

// Redirect back to notifications page
header("Location: notification.php");
exit;
