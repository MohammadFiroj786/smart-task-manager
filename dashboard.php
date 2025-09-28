<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include "dp.php";

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

$user_id = intval($_SESSION['user']);

// Fetch user
$user = $conn->query("SELECT * FROM users WHERE id={$user_id}")->fetch_assoc();

// Counts and stats
$today = date('Y-m-d');
$reminder_count = intval($conn->query("
    SELECT COUNT(*) AS c FROM tasks
    WHERE user_id = {$user_id}
      AND status='pending'
      AND due_date <= '{$today}'
")->fetch_assoc()['c']);

$priority_filter = $_GET['priority_filter'] ?? '';
$search = trim($_GET['search'] ?? '');

$query = "SELECT * FROM tasks WHERE user_id = ?";
$params = [$user_id];
$types = "i";

if ($priority_filter) {
    $query .= " AND priority = ?";
    $types .= "s";
    $params[] = $priority_filter;
}

if ($search) {
    $query .= " AND (title LIKE CONCAT('%', ?, '%') OR description LIKE CONCAT('%', ?, '%'))";
    $types .= "ss";
    $params[] = $search;
    $params[] = $search;
}

$query .= " ORDER BY 
    CASE 
        WHEN priority = 'High' THEN 1
        WHEN priority = 'Medium' THEN 2
        WHEN priority = 'Low' THEN 3
    END, due_date ASC";

$stmt = $conn->prepare($query);
if ($stmt === false) {
    die("Prepare failed: " . htmlspecialchars($conn->error));
}
$stmt->bind_param($types, ...$params);
$stmt->execute();
$tasks = $stmt->get_result();

// Analytics counts
$pending_count = intval($conn->query("SELECT COUNT(*) AS c FROM tasks WHERE user_id={$user_id} AND status='pending'")->fetch_assoc()['c']);
$done_count    = intval($conn->query("SELECT COUNT(*) AS c FROM tasks WHERE user_id={$user_id} AND status='done'")->fetch_assoc()['c']);
$overdue_count = intval($conn->query("SELECT COUNT(*) AS c FROM tasks WHERE user_id={$user_id} AND status='pending' AND due_date < CURDATE()")->fetch_assoc()['c']);
$total_tasks   = intval($conn->query("SELECT COUNT(*) AS c FROM tasks WHERE user_id={$user_id}")->fetch_assoc()['c']);
$pending_tasks = $pending_count;
$done_tasks    = $done_count;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Dashboard - Smart ToDo App</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* CSS variables for light and dark themes */
        :root{
            --bg: #f8f9fa;
            --card-bg: #ffffff;
            --text: #212529;
            --muted: #6c757d;
            --table-striped: #f1f3f5;
            --accent: #0d6efd;
            --danger: #dc3545;
            --success: #198754;
            --warning: #ffc107;
            --card-shadow: rgba(0,0,0,0.08);
        }
        body.dark-mode{
            --bg: #0f1720;
            --card-bg: #121316;
            --text: #e6eef6;
            --muted: #aab6c2;
            --table-striped: #17181a;
            --accent: #60a5fa;
            --danger: #ff6b6b;
            --success: #36d399;
            --warning: #ffcf6b;
            --card-shadow: rgba(0,0,0,0.6);
        }

        html,body { background: var(--bg); color: var(--text); }
        .card { background: var(--card-bg); color: var(--text); box-shadow: 0 6px 18px var(--card-shadow); }
        .btn-outline-secondary { color:var(--text); border-color: rgba(255,255,255,0.08); }
        .table { color: var(--text); background: transparent; }
        .table thead th { border-bottom: 1px solid rgba(0,0,0,0.08); color: var(--muted); }
        .table-striped > tbody > tr:nth-of-type(odd) { background-color: var(--table-striped); }
        .reminder-icon { position: relative; cursor: pointer; }
        .reminder-badge { position: absolute; top: -6px; right: -6px; background: var(--danger); color: white; font-size: 12px; padding: 2px 7px; border-radius: 50%; }
        .assign-info { font-size: 12px; color: var(--muted); }
        .overdue-highlight { background-color: rgba(220,53,69,0.12) !important; }
        body.dark-mode .overdue-highlight { background-color: rgba(255,107,107,0.14) !important; }

        /* Analytics box & stats UI */
        .stats-row { display:flex; gap:12px; align-items:center; justify-content:center; margin-top:16px; flex-wrap:wrap; }
        .stat-card { min-width:140px; padding:10px 14px; border-radius:10px; background: linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0.01)); box-shadow: none; text-align:center; }
        .stat-card h5 { margin:0; font-size:18px; color:var(--text); }
        .stat-card p { margin:0; font-size:13px; color:var(--muted); }

        /* Toggle button */
        #toggleDark { min-width:130px; }

        /* Make badges more visible in dark */
        .badge { font-weight:600; }
    </style>
</head>
<body id="mainBody">
<div class="container mt-4">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Hello, <?= htmlspecialchars($user['name']) ?> 👋</h2>
        <div class="d-flex align-items-center">
            <a href="reminders.php" class="reminder-icon me-3 position-relative" title="Reminders">
                <img src="https://cdn-icons-png.flaticon.com/512/1827/1827361.png" width="28" alt="Reminders">
                <?php if ($reminder_count > 0): ?>
                    <span class="reminder-badge"><?= $reminder_count ?></span>
                <?php endif; ?>
            </a>

            <a href="notification.php" class="me-3 position-relative" title="Notifications">
                <img src="https://cdn-icons-png.flaticon.com/512/1827/1827301.png" width="28" alt="Notifications">
                <?php $notif_count = intval($conn->query("SELECT COUNT(*) AS c FROM notifications WHERE user_id={$user_id} AND status='pending'")->fetch_assoc()['c']); ?>
                <?php if ($notif_count > 0): ?>
                    <span class="reminder-badge"><?= $notif_count ?></span>
                <?php endif; ?>
            </a>

            <button id="toggleDark" class="btn btn-outline-secondary me-3">Toggle Theme</button>
            <a href="logout.php" class="btn btn-danger">Logout</a>
        </div>
    </div>

    <!-- Add Task card -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <h4 class="mb-3">➕ Add New Task</h4>
            <?php if(isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            <form action="add_task.php" method="POST" class="row g-3">
                <div class="col-md-3"><input type="text" name="title" placeholder="Task Title" class="form-control" required></div>
                <div class="col-md-2"><input type="date" name="due_date" class="form-control" required></div>
                <div class="col-md-2">
                    <select name="priority" class="form-select" required>
                        <option value="High">🔴 High</option>
                        <option value="Medium" selected>🟡 Medium</option>
                        <option value="Low">🟢 Low</option>
                    </select>
                </div>
                <div class="col-md-3"><input type="email" name="assign_email" placeholder="Assign to friend (email)" class="form-control"></div>
                <div class="col-md-12"><textarea name="description" placeholder="Description (optional)" class="form-control"></textarea></div>
                <div class="col-md-2"><button class="btn btn-primary w-100">Add Task</button></div>
            </form>
        </div>
    </div>

    <!-- Task list -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="mb-0">📋 Your Tasks</h4>
                <div class="d-flex">
                    <form method="GET" class="d-flex me-3">
                        <input type="text" name="search" class="form-control me-2" placeholder="Search tasks..." value="<?= htmlspecialchars($search) ?>">
                        <button class="btn btn-outline-primary">Search</button>
                    </form>
                    <form method="GET" class="d-flex">
                        <select name="priority_filter" class="form-select me-2">
                            <option value="">All Priorities</option>
                            <option value="High" <?= ($priority_filter === 'High') ? 'selected' : '' ?>>🔴 High</option>
                            <option value="Medium" <?= ($priority_filter === 'Medium') ? 'selected' : '' ?>>🟡 Medium</option>
                            <option value="Low" <?= ($priority_filter === 'Low') ? 'selected' : '' ?>>🟢 Low</option>
                        </select>
                        <button class="btn btn-outline-primary">Filter</button>
                    </form>
                </div>
            </div>

            <table class="table table-striped align-middle">
                <thead>
                <tr>
                    <th>Title</th>
                    <th>Due Date</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Assigned To</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php while ($row = $tasks->fetch_assoc()): 
                    $isOverdue = ($row['status']=='pending' && $row['due_date'] < date('Y-m-d'));
                ?>
                    <tr class="<?= $isOverdue ? 'overdue-highlight' : '' ?>">
                        <td>
                            <strong><?= htmlspecialchars($row['title']) ?></strong><br>
                            <small><?= htmlspecialchars($row['description']) ?></small>
                        </td>
                        <td>
                            <?= htmlspecialchars($row['due_date']) ?>
                            <?php if ($isOverdue): ?>
                                <span class="badge bg-danger ms-2">Overdue</span>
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
                            <?php if ($row['status'] == 'done'): ?>
                                <span class="badge bg-success">Done</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">Pending</span>
                            <?php endif; ?>
                        </td>
                        <td class="assign-info">
                            <?php
                            if(!empty($row['assigned_to'])){
                                $friend = $conn->query("SELECT name,email FROM users WHERE id=".intval($row['assigned_to']))->fetch_assoc();
                                echo htmlspecialchars($friend['name'])." (".htmlspecialchars($friend['email']).")";
                            } else { echo "-"; }
                            ?>
                        </td>
                        <td>
                            <?php if ($row['status'] == 'pending'): ?>
                                <a href="update_task.php?id=<?= intval($row['id']) ?>" class="btn btn-success btn-sm">✔ Done</a>
                            <?php endif; ?>
                            <a href="delete_task.php?id=<?= intval($row['id']) ?>" class="btn btn-danger btn-sm">✖ Delete</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Analytics card -->
    <div class="card shadow mb-4">
        <div class="card-body text-center">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="mb-0">📊 Analytics</h4>
                <select id="chartSelect" class="form-select" style="width:auto;">
                    <option value="status">Task Status Overview</option>
                    <option value="progress">Task Progress</option>
                </select>
            </div>

            <div style="max-width:420px; margin:0 auto;">
                <canvas id="analyticsChart"></canvas>
            </div>

            <!-- Stats below chart (Total / Done and progress bar) -->
            <div class="stats-row">
                <div class="stat-card">
                    <h5><?= $total_tasks ?></h5>
                    <p>Total Tasks</p>
                </div>
                <div class="stat-card">
                    <h5><?= $done_tasks ?></h5>
                    <p>Done</p>
                </div>
                <div style="width:100%; max-width:420px; margin-top:10px;">
                    <?php
                        $percent = ($total_tasks>0) ? round(($done_tasks/$total_tasks)*100) : 0;
                    ?>
                    <div class="d-flex justify-content-between mb-1 small">
                        <div class="text-muted">Progress</div>
                        <div class="text-muted"><?= $percent ?>%</div>
                    </div>
                    <div class="progress" style="height:12px;">
                        <div class="progress-bar" role="progressbar" style="width: <?= $percent ?>%;"
                             aria-valuenow="<?= $percent ?>" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            </div>

        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
/* Theme handling: default = dark unless user set preference */
(function(){
    const saved = localStorage.getItem('theme'); // 'dark' or 'light'
    if (saved) {
        document.body.classList.toggle('dark-mode', saved === 'dark');
    } else {
        // default to dark
        document.body.classList.add('dark-mode');
        localStorage.setItem('theme', 'dark');
    }

    // set button label
    const btn = document.getElementById('toggleDark');
    btn.textContent = document.body.classList.contains('dark-mode') ? '☀️ Light Mode' : '🌙 Dark Mode';

    btn.addEventListener('click', function(){
        document.body.classList.toggle('dark-mode');
        const isDark = document.body.classList.contains('dark-mode');
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
        btn.textContent = isDark ? '☀️ Light Mode' : '🌙 Dark Mode';
    });
})();

/* Chart setup */
const ctx = document.getElementById('analyticsChart').getContext('2d');

const chartDatasets = {
    status: {
        type: 'doughnut',
        data: {
            labels: ['Pending','Done','Overdue'],
            datasets: [{
                data: [<?= $pending_count ?>, <?= $done_count ?>, <?= $overdue_count ?>],
                backgroundColor: ['#ffc107','#28a745','#dc3545'],
                hoverOffset: 6
            }]
        },
        options: {
            responsive:true,
            plugins: { legend: { position: 'bottom' }, title: { display: true, text: 'Task Status Overview' } }
        }
    },
    progress: {
        type: 'doughnut',
        data: {
            labels: ['Done','Pending'],
            datasets: [{
                data: [<?= $done_count ?>, <?= $pending_count ?>],
                backgroundColor: ['#28a745','#ffc107'],
                hoverOffset: 6
            }]
        },
        options: {
            responsive:true,
            plugins: { legend: { position: 'bottom' }, title: { display: true, text: 'Task Progress' } }
        }
    }
};

let currentChartType = 'status';
let analyticsChart = new Chart(ctx, chartDatasets[currentChartType]);

document.getElementById('chartSelect').addEventListener('change', function(){
    const val = this.value;
    // destroy and recreate to switch datasets cleanly
    analyticsChart.destroy();
    analyticsChart = new Chart(ctx, chartDatasets[val]);
});
</script>
</body>
</html>
