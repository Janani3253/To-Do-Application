<?php
session_start();
require_once '../connection.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login/login.php');
    exit;
}

function sendJson($data) {
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $task = trim($_POST['task'] ?? '');
    $taskId = trim($_POST['taskid'] ?? '');
    $from = trim($_POST['from'] ?? '');
    $to = trim($_POST['to'] ?? '');
    $duration = trim($_POST['duration'] ?? '');
    $priority = trim($_POST['priority'] ?? 'high');

    if ($task === '' || $taskId === '' || $from === '' || $to === '' || $duration === '') {
        $message = '<div class="alert alert-danger alert-dismissible fade show"><button type="button" class="btn-close" data-bs-dismiss="alert"></button><p><strong>Failed!</strong> Fields are empty.</p></div>';
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            sendJson(['success' => false, 'message' => $message]);
        }
    } else {
        $stmt = $conn->prepare('INSERT INTO tasks (task_title, task_id, start_date, end_date, duration, priority, status) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $status = 'Pending';
        $stmt->bind_param('sssssss', $task, $taskId, $from, $to, $duration, $priority, $status);
        $stmt->execute();
        $message = '<div class="alert alert-success alert-dismissible fade show"><button type="button" class="btn-close" data-bs-dismiss="alert"></button><p><strong>Success! </strong>Task added.</p></div>';
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            sendJson(['success' => true, 'message' => $message]);
        }
    }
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
<html>
    <head>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>To Do List</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
            <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
            <link rel="stylesheet" href="style.css">
    </head>
    <body>
        <div class="app-shell">
            <aside id="sidebar" class="sidebar">
                <div class="brand"><i class="bi bi-columns-gap fs-4"></i><span>Task Panel</span></div>
                <ul class="nav flex-column">
                    <li class="nav-item"><a href="dashboard.php" class="nav-link"><i class="bi bi-speedometer2 me-2"></i><span class="link-text">Dashboard</span></a></li>
                    <li class="nav-item"><a href="addtask.php" class="nav-link active"><i class="bi bi-plus-square me-2"></i><span class="link-text">Add Task</span></a></li>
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
            
        <div class="card border-success mx-auto w-100 mt-4 p-3" style="max-width: 800px;">
            <div class="container">
                <i><h2 class="text-primary text-center">Add Task</h2></i><br>
                <div class="row mb-3">
                    <div class="col-12 col-md-3"><label for="task" class="form-label">Task title:</label></div>
                    <div class="col-12 col-md-9"><input type="text" class="form-control" id="task" name="task" placeholder="New Task title..."></div>
                </div>
                <div class="row mb-3">
                    <div class="col-12 col-md-3"><label for="taskid" class="form-label">Task ID:</label></div>
                    <div class="col-12 col-md-9"><input type="text" class="form-control" id="taskid" name="taskid" placeholder="Task ID"></div>
                </div>
                <div class="row mb-3">
                    <div class="col-12 col-md-3"><label for="date" class="form-label">Starting to Ending date:</label></div>
                    <div class="col-12 col-md-9">
                        <div class="col mb-3"><input type="date" class="form-control" id="from" name="from"></div>
                        <div class="col"><input type="date" class="form-control" id="to" name="to" onchange="durationCalculation()"></div>
                    </div>  
                </div>
                <div class="row mb-3">
                    <div class="col-12 col-md-3"><label for="duration" class="form-label">Duration:</label></div>
                    <div class="col-12 col-md-9"><input type="text" class="form-control" id="duration" name="duration" placeholder="Duration" readonly></div>
                </div>
                <div class="row mb-3">
                    <div class="col-12 col-md-3"><label for="priority" class="form-label">Priority:</label></div>
                <div class="col-12 col-md-9"><select id="priority" name="priority" class="form-control mb-3" required>
                    <option value="high">High</option>
                    <option value="medium">Medium</option>
                    <option value="low">Low</option>
                </select></div><br><br>
                </div>
                <div class="text-center">
                <button onclick="addTask()" class="btn btn-success ">Add Task</button>
                </div><br>
            </div>
        </div>
            <div id="addresult" style="position: fixed; top: 100px; right: 20px; width: 350px; z-index: 9999;"><?php echo $message; ?></div>
        </main>
    <!-- alerts -->
    <div class="modal" id="alerts">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title text-danger"><i>Alerts</i></h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div class="text-center"><div class="table-responsive p-3">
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
    </body>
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
</html>
