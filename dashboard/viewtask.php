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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'delete') {
        $taskId = trim($_POST['task_id'] ?? '');
        $stmt = $conn->prepare('DELETE FROM tasks WHERE task_id = ?');
        $stmt->bind_param('s', $taskId);
        $stmt->execute();
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            sendJson(['success' => true]);
        }
        header('Location: viewtask.php');
        exit;
    }

    if ($_POST['action'] === 'update_status') {
        $taskId = trim($_POST['task_id'] ?? '');
        $status = trim($_POST['status'] ?? 'Pending');
        $normalizedStatus = $status;
        if (preg_match('/^(completed|done)$/i', $status)) {
            $normalizedStatus = 'Completed';
        } elseif (preg_match('/^(in\s*process|in\s*progress|in-process|inprogress|processing)$/i', $status)) {
            $normalizedStatus = 'In Process';
        } else {
            $normalizedStatus = 'Pending';
        }
        $stmt = $conn->prepare('UPDATE tasks SET status = ? WHERE task_id = ?');
        $stmt->bind_param('ss', $normalizedStatus, $taskId);
        $stmt->execute();
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            sendJson(['success' => true]);
        }
        header('Location: viewtask.php');
        exit;
    }

    if ($_POST['action'] === 'edit') {
        $task = trim($_POST['task'] ?? '');
        $taskId = trim($_POST['taskid'] ?? '');
        $from = trim($_POST['from'] ?? '');
        $to = trim($_POST['to'] ?? '');
        $duration = trim($_POST['duration'] ?? '');
        $priority = trim($_POST['priority'] ?? 'high');
        $stmt = $conn->prepare('UPDATE tasks SET task_title = ?, task_id = ?, start_date = ?, end_date = ?, duration = ?, priority = ? WHERE task_id = ?');
        $stmt->bind_param('sssssss', $task, $taskId, $from, $to, $duration, $priority, $_POST['original_task_id']);
        $stmt->execute();
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            sendJson(['success' => true]);
        }
        header('Location: viewtask.php');
        exit;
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
                    <li class="nav-item"><a href="addtask.php" class="nav-link"><i class="bi bi-plus-square me-2"></i><span class="link-text">Add Task</span></a></li>
                    <li class="nav-item"><a href="viewtask.php" class="nav-link active"><i class="bi bi-card-list me-2"></i><span class="link-text">List Task</span></a></li>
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
            
        <!-- View Task -->
            <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
                <h3 class="text-primary mb-2 mb-md-0"><i>Tasks</i></h3>
                <a href="addtask.php" class="btn btn-light">
                    <i class="bi bi-plus-square-fill text-success"> Add Task</i>
                </a>
            </div>
            <div class="card p-3 mb-3">
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-5">
                        <label class="form-label mb-1" for="taskSearch">Search by Task Name</label>
                        <input type="text" id="taskSearch" class="form-control" placeholder="Search task name...">
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label mb-1" for="statusFilter">Filter by Progress</label>
                        <select id="statusFilter" class="form-select">
                            <option value="all">All Status</option>
                            <option value="Completed">Completed</option>
                            <option value="Pending">Pending</option>
                            <option value="In Process">In Process</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-4 d-flex gap-2">
                        <button class="btn btn-outline-secondary flex-fill" type="button" onclick="exportTasksToExcel()">Export Excel</button>
                        <button class="btn btn-outline-secondary flex-fill" type="button" onclick="exportTasksToPdf()">Export PDF</button>
                    </div>
                </div>
            </div>
            <div class="data-card p-0 content-shell">
                <div class="card-header">
                    <div>
                        <h5 class="mb-0">Tasks</h5>
                    </div>
                </div>
                <div class="table-responsive p-3">
                    <table class="table table-striped table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th>S.No</th>
                                <th>Task Title <i class="bi bi-sort-up-alt" onclick="sortTasks()"></i></th>
                                <th>Task ID <i class="bi bi-sort-up-alt" onclick="sortIds()"></i></th>
                                <th>Days Left</th>
                                <th>Status <i class="bi bi-sort-up-alt" onclick="sortStatus()"></i></th>
                                <th>Change Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="tablebody">
                            <?php foreach ($tasks as $index => $task): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($task['task']); ?></td>
                                <td><?php echo htmlspecialchars($task['taskid']); ?></td>
                                <td><?php echo htmlspecialchars($task['duration']); ?></td>
                                <td>
                                    <?php if ($task['status'] === 'Completed'): ?>
                                        <span class="badge bg-success">Completed</span>
                                    <?php elseif ($task['status'] === 'Pending'): ?>
                                        <span class="badge bg-secondary">Pending</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">In Process</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <select class="form-select form-select-sm" onchange="status('<?php echo htmlspecialchars($task['taskid']); ?>', this.value)">
                                        <option value="Completed" <?php echo $task['status'] === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                        <option value="In Process" <?php echo $task['status'] === 'In Process' ? 'selected' : ''; ?>>In Process</option>
                                        <option value="Pending" <?php echo $task['status'] === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                    </select>
                                </td>
                                <td class="d-flex gap-1">
                                    <button class="btn btn-muted" onclick="viewTask('<?php echo htmlspecialchars($task['taskid']); ?>')" data-bs-toggle="modal" data-bs-target="#viewModal">
                                        <i class="bi bi-eye-fill text-primary"></i>
                                    </button>
                                    <button class="btn btn-muted" onclick="edit('<?php echo htmlspecialchars($task['taskid']); ?>')" data-bs-toggle="modal" data-bs-target="#myModal">
                                        <i class="bi bi-pencil-square text-success"></i>
                                    </button>
                                    <button class="btn btn-muted" onclick="deleteid('<?php echo htmlspecialchars($task['taskid']); ?>')" data-bs-toggle="modal" data-bs-target="#deletemodal">
                                        <i class="bi bi-trash3-fill text-danger"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

        <!-- conformation modal -->
         <div class="modal fade" id="deletemodal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title">Conformation</h4>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p id="content"></p>
                    </div>
                    <div class="modal-footer d-flex gap-3">
                        <button type="button" class="btn" onclick="notConfirmed()"><i class="bi bi-x-circle-fill text-danger"> No</i></button>
                        <button type="button" class="btn" onclick="confirmed()"><i class="bi bi-check-circle-fill text-success"> Yes</i></button>
                    </div>
                </div>
            </div>
         </div>
         <!-- view task -->
          <div class="modal fade" id="viewModal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title text-primary"><i>Task Details</i></h4>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row mb-3">
                    <div class="col-12 col-md-3"><label for="task" class="form-label">Task title:</label></div>
                    <div class="col-12 col-md-9"><input type="text" class="form-control" id="viewTitle" placeholder="New Task title..." readonly></div>
                </div>
                <div class="row mb-3">
                    <div class="col-12 col-md-3"><label for="taskid" class="form-label">Task ID:</label></div>
                    <div class="col-12 col-md-9"><input type="text" class="form-control" id="viewId" placeholder="Task ID" readonly></div>
                </div>
                <div class="row mb-3">
                    <div class="col-12 col-md-3"><label for="date" class="form-label">Starting to Ending date:</label></div>
                    <div class="col-12 col-md-9">
                        <div class="col mb-3"><input type="date" class="form-control" id="viewFrom" readonly></div>
                        <div class="col"><input type="date" class="form-control" id="viewTo" readonly></div>
                    </div>  
                </div>
                <div class="row mb-3">
                    <div class="col-12 col-md-3"><label for="duration" class="form-label">Duration:</label></div>
                    <div class="col-12 col-md-9"><input type="text" class="form-control" id="viewDuration" placeholder="Duration" readonly></div>
                </div>
                <div class="row mb-3">
                    <div class="col-12 col-md-3"><label for="priority" class="form-label">Priority:</label></div>
                <div class="col-12 col-md-9"><input id="viewPriority" class="form-control mb-3" readonly>
                </div>
                <div class="row mb-3">
                    <div class="col-12 col-md-3"><label class="form-label">Status:</label></div>
                    <div class="col-12 col-md-9"><div id="viewStatus"></div>
                </div>
            </div><br><br>
                </div>
                    </div>
                </div>
            </div>
         </div>
        <!-- Edit task -->
        <div class="modal fade" id="myModal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title">Edit task</h4>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row mb-3">
                            <div class="col-3"><label for="task" class="form-label">Task title:</label></div>
                            <div class="col-9"><input type="text" class="form-control" id="task" name="task" placeholder="New Task title..."></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-3"><label for="taskid" class="form-label">Task ID:</label></div>
                            <div class="col-9"><input type="text" class="form-control" id="taskid" name="taskid" placeholder="Task ID"></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-3"><label for="date" class="form-label">Starting to Ending date:</label></div>
                            <div class="col-9">
                                <div class="col mb-3"><input type="date" class="form-control" id="from" name="from"></div>
                                <div class="col"><input type="date" class="form-control" id="to" name="to" onchange="durationCalculation()"></div>
                            </div>  
                        </div>
                        <div class="row mb-3">
                            <div class="col-3"><label for="duration" class="form-label">Duration:</label></div>
                            <div class="col-9"><input type="text" class="form-control" id="duration" name="duration" placeholder="Duration" readonly></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-3"><label for="priority" class="form-label">Priority:</label></div>
                            <div class="col-9"><select id="priority" name="priority" class="form-control mb-3">
                                <option value="high">High</option>
                                <option value="medium">Medium</option>
                                <option value="low">Low</option>
                            </select></div><br><br>
                        </div>
                    </div>
                    <div class="modal-footer d-flex gap-3">
                        <button type="button" class="btn btn-success" onclick="saveTask()">Save</button>
                        <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Close</button>
                    </div><br>
                </div>
            </div>
        </div>
        <div id="msg"></div>

        <!-- alerts -->
    <div class="modal" id="alerts">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <i><h4 class="modal-title text-danger">Alerts</h4></i>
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
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="app.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const filter = document.getElementById('tableFilter');
            if (!filter) return;
            filter.addEventListener('input', function () {
                const q = this.value.trim().toLowerCase();
                const tbody = document.getElementById('tablebody');
                if (!tbody) return;
                Array.from(tbody.querySelectorAll('tr')).forEach(row => {
                    const text = row.innerText.toLowerCase();
                    row.style.display = q === '' || text.includes(q) ? '' : 'none';
                });
            });
        });
    </script>
</html>
