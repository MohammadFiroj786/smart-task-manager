<?php
session_start();
include "dp.php";

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user'];

// Fetch pending notifications assigned to this user
$notifications = $conn->query("
    SELECT n.id AS notif_id, n.status AS notif_status, t.*
    FROM notifications n
    JOIN tasks t ON n.task_id = t.id
    WHERE n.user_id = $user_id AND n.status='pending'
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assigned Tasks</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <h2>Tasks Assigned to You</h2>
    <?php if ($notifications->num_rows == 0): ?>
        <p class="text-muted mt-3">No tasks assigned to you at the moment.</p>
    <?php else: ?>
        <table class="table table-striped mt-3">
            <thead>
            <tr>
                <th>Title</th>
                <th>Due Date</th>
                <th>Priority</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php while($row = $notifications->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['title']) ?></td>
                    <td><?= $row['due_date'] ?></td>
                    <td>
                        <?php if ($row['priority'] == 'High'): ?>
                            <span class="badge bg-danger">High</span>
                        <?php elseif ($row['priority'] == 'Medium'): ?>
                            <span class="badge bg-warning text-dark">Medium</span>
                        <?php else: ?>
                            <span class="badge bg-success">Low</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="handle_notification.php?id=<?= $row['notif_id'] ?>&action=accept" class="btn btn-success btn-sm">✔ Accept</a>
                        <a href="handle_notification.php?id=<?= $row['notif_id'] ?>&action=reject" class="btn btn-danger btn-sm">✖ Reject</a>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <a href="dashboard.php" class="btn btn-primary mt-3">Back to Dashboard</a>
</div>
</body>
</html>
