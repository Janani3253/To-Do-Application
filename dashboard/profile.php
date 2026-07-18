<?php
session_start();
require_once '../connection.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login/login.php');
    exit;
}
?>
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
            <div class="card shadow p-4 mx-auto" style="max-width:450px;margin-top:20px;">
                <div class="text-center">
                    <img src="../assets/profile.png" class="rounded-circle mb-3" width="100" height="100">
                        <h3 class="text-primary">Profile</h3>
                    <hr>
                </div>
                <p><strong>First Name:</strong> <span id="first-name"><?php echo htmlspecialchars($_SESSION['first_name']); ?></span></p>
                <p><strong>Last Name:</strong> <span id="last-name"><?php echo htmlspecialchars($_SESSION['last_name']); ?></span></p>
                <p><strong>Email:</strong> <span id="pro-email"><?php echo htmlspecialchars($_SESSION['email']); ?></span></p>
                <p><strong>Password:</strong> <span id="pro-password">********</span></p>
            </div>
        </main>
    <script src="app.js"></script>
</body>
</html>
