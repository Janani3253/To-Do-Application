<?php
session_start();
require_once '../connection.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login/login.php');
    exit;
}

$stmt = $conn->prepare('SELECT task_title AS task, task_id AS taskid, start_date AS `from`, end_date AS `to`, duration, priority, status FROM tasks ORDER BY created_at DESC');
$stmt->execute();
$result = $stmt->get_result();
$tasks = [];
while ($row = $result->fetch_assoc()) {
    $tasks[] = [
        'task' => $row['task'],
        'taskid' => $row['taskid'],
        'from' => $row['from'],
        'to' => $row['to'],
        'duration' => $row['duration'],
        'priority' => $row['priority'],
        'status' => normalizeTaskStatus($row['status'])
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>To Do List</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-shell">
        <aside id="sidebar" class="sidebar">
            <div class="brand"><i class="bi bi-columns-gap fs-4"></i><span>Task Panel</span></div>
            <ul class="nav flex-column">
                <li class="nav-item"><a href="dashboard.php" class="nav-link active"><i class="bi bi-speedometer2 me-2"></i><span class="link-text">Dashboard</span></a></li>
                <li class="nav-item"><a href="addtask.php" class="nav-link"><i class="bi bi-plus-square me-2"></i><span class="link-text">Add Task</span></a></li>
                <li class="nav-item"><a href="viewtask.php" class="nav-link"><i class="bi bi-card-list me-2"></i><span class="link-text">List Task</span></a></li>
            </ul>
            <hr>
            <a href="profile.php" class="d-flex align-items-center text-decoration-none mt-3 p-2 rounded profile-link">
                <img src="../assets/profile.png" width="38" height="38" class="rounded-circle me-2">
                <div><strong id="username"><?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></strong><div class="small text-muted profile-text">Profile</div></div>
            </a>
        </aside>

        <nav class="navbar navbar-custom">
            <div class="container-fluid">
                <button class="navbar-toggler" type="button" aria-label="Toggle sidebar">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <span class="navbar-brand mx-auto fw-bold">
                    To-Do List Application
                </span>
                <div class="navbar-actions">
                    <button class="btn p-2" data-bs-toggle="modal" data-bs-target="#alerts">
                        <i class="bi bi-bell"></i>
                        <span class="badge bg-danger" id="alertscount">0</span>
                    </button>
                    <a href="../login/login.php?logout=1" class="nav-link d-flex align-items-center">
                        <i class="bi bi-box-arrow-right"></i>
                        <span class="ms-1 d-none d-sm-inline">Logout</span>
                    </a>
                </div>
            </div>
        </nav>

        <main class="main-content">
            <div class="row g-4 mb-4">
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="card stat-card bg-primary p-3">
                        <div>
                            <h6 class="text-white mb-1">Total Tasks</h6>
                            <h3 class="fw-bold text-white mb-0" id="totaltask">0</h3>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="card stat-card bg-danger p-3">
                        <div>
                            <h6 class="text-white mb-1">High Priority</h6>
                            <h3 class="fw-bold text-white mb-0" id="hightask">0</h3>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="card stat-card bg-warning p-3">
                        <div>
                            <h6 class="text-white mb-1">Medium Priority</h6>
                            <h3 class="fw-bold text-white mb-0" id="mediumtask">0</h3>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="card stat-card bg-success p-3">
                        <div>
                            <h6 class="text-white mb-1">Low Priority</h6>
                            <h3 class="fw-bold text-white mb-0" id="lowtask">0</h3>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card p-3 bg-light">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <h5 class="mb-1">Tasks Created vs Tasks Completed</h5>
                                <p class="text-muted mb-0">Monthly overview of created tasks and completed tasks.</p>
                            </div>
                        </div>
                        <canvas id="taskChart" height="140"></canvas>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <div class="modal" id="alerts">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title text-danger">Alerts</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive p-2">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Task Title</th>
                                    <th>Task ID</th>
                                    <th>Starting Date</th>
                                    <th>Ending Date</th>
                                    <th>Duration</th>
                                    <th>Information</th>
                                </tr>
                            </thead>
                            <tbody id="alertsbody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.__todoData = {
            user: {
                first_name: <?= json_encode($_SESSION['first_name']) ?>,
                last_name: <?= json_encode($_SESSION['last_name']) ?>,
                email: <?= json_encode($_SESSION['email']) ?>
            },
            tasks: <?= json_encode($tasks, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
        };
    </script>
    <script src="app.js"></script>
</body>
</html>
