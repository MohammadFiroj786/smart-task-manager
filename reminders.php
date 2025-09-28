<?php
session_start();
include "dp.php";

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user'];
$today = date('Y-m-d');

// Fetch overdue or today’s tasks
$stmt = $conn->prepare("
    SELECT * FROM tasks 
    WHERE user_id = ? 
      AND status='pending' 
      AND due_date <= ? 
    ORDER BY due_date ASC
");
$stmt->bind_param("is", $user_id, $today);
$stmt->execute();
$tasks = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reminders - Smart ToDo App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-4">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>⏰ Reminders</h2>
        <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>

    <!-- Reminder Tasks -->
    <div class="card shadow">
        <div class="card-body">
            <?php if ($tasks->num_rows > 0): ?>
                <h4 class="mb-3">Pending / Overdue Tasks</h4>
                <table class="table table-striped">
                    <thead>
                    <tr>
                        <th>Title</th>
                        <th>Due Date</th>
                        <th>Priority</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php while ($row = $tasks->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($row['title']) ?></strong><br>
                                <small><?= htmlspecialchars($row['description']) ?></small>
                            </td>
                            <td>
                                <?= $row['due_date'] ?>
                                <?php if ($row['due_date'] < $today): ?>
                                    <span class="badge bg-danger">Overdue</span>
                                <?php elseif ($row['due_date'] == $today): ?>
                                    <span class="badge bg-warning text-dark">Today</span>
                                <?php endif; ?>
                            </td>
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
                                <a href="update_task.php?id=<?= $row['id'] ?>" class="btn btn-success btn-sm">✔ Done</a>
                                <a href="delete_task.php?id=<?= $row['id'] ?>" class="btn btn-danger btn-sm">✖ Delete</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="alert alert-success text-center">
                    🎉 No reminders! You are all caught up.
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>
</body>
</html>
