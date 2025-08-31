<?php
session_start();
include "dp.php";

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user'];

// Fetch user
$user = $conn->query("SELECT * FROM users WHERE id=$user_id")->fetch_assoc();

// Fetch tasks for this user
$tasks = $conn->query("SELECT * FROM tasks WHERE user_id=$user_id ORDER BY due_date ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Dashboard - ToDo App</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <div class="container mt-5">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h2>Hello, <?= htmlspecialchars($user['name']) ?> 👋</h2>
      <a href="logout.php" class="btn btn-danger">Logout</a>
    </div>

    <!-- Add Task Form -->
    <div class="card shadow mb-4">
      <div class="card-body">
        <h4 class="mb-3">➕ Add New Task</h4>
        <form action="add_task.php" method="POST" class="row g-3">
          <div class="col-md-4">
            <input type="text" name="title" placeholder="Task Title" class="form-control" required>
          </div>
          <div class="col-md-4">
            <input type="date" name="due_date" class="form-control" required>
          </div>
          <div class="col-md-12">
            <textarea name="description" placeholder="Description (optional)" class="form-control"></textarea>
          </div>
          <input type="hidden" name="user_id" value="<?= $user_id ?>">
          <div class="col-12">
            <button class="btn btn-primary">Add Task</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Task List -->
    <div class="card shadow">
      <div class="card-body">
        <h4 class="mb-3">📋 Your Tasks</h4>
        <table class="table table-striped">
          <thead>
            <tr>
              <th>Title</th>
              <th>Due Date</th>
              <th>Status</th>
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
                  <?php if ($row['status'] == 'pending' && $row['due_date'] < date('Y-m-d')): ?>
                    <span class="badge bg-danger">Overdue</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($row['status'] == 'done'): ?>
                    <span class="badge bg-success">Done</span>
                  <?php else: ?>
                    <span class="badge bg-warning text-dark">Pending</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($row['status'] == 'pending'): ?>
                    <a href="update_task.php?id=<?= $row['id'] ?>" class="btn btn-success btn-sm">✔ Done</a>
                  <?php endif; ?>
                  <a href="delete_task.php?id=<?= $row['id'] ?>" class="btn btn-danger btn-sm">✖ Delete</a>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</body>
</html>
