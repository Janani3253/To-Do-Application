<?php
session_start();
require_once '../connection.php';

function sendJson($data) {
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit;
}

if (isset($_SESSION['user_id'])) {
    header('Location: ../dashboard/dashboard.php');
    exit;
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($firstName === '' || $lastName === '' || $email === '' || $password === '') {
        $message = '<div class="alert alert-danger alert-dismissible fade show"><button type="button" class="btn-close" data-bs-dismiss="alert"></button><p><strong>Login Failed! </strong>Fields are empty.</p></div>';
    } else {
        $stmt = $conn->prepare('SELECT id, first_name, last_name, email, password FROM users WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name'] = $user['last_name'];
            $_SESSION['email'] = $user['email'];

            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                sendJson(['success' => true, 'message' => 'Login successful']);
            }

            header('Location: ../dashboard/dashboard.php');
            exit;
        }

        if ($user) {
            $message = '<div class="alert alert-danger alert-dismissible fade show"><button type="button" class="btn-close" data-bs-dismiss="alert"></button><p><strong>Login Failed!</strong> Incorrect password.</p></div>';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('INSERT INTO users (first_name, last_name, email, password) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('ssss', $firstName, $lastName, $email, $hashedPassword);
            $stmt->execute();

            $_SESSION['user_id'] = $stmt->insert_id;
            $_SESSION['first_name'] = $firstName;
            $_SESSION['last_name'] = $lastName;
            $_SESSION['email'] = $email;

            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                sendJson(['success' => true, 'message' => 'Account created and logged in']);
            }

            header('Location: ../dashboard/dashboard.php');
            exit;
        }
    }

    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        sendJson(['success' => false, 'message' => $message]);
    }
}
?>
<html>
    <head>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>To Do List</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    </head>
    <link rel="stylesheet" href="../dashboard/style.css">
    <body>
        <div class="container d-flex justify-content-center align-items-center vh-100">
            <div class="card p-4 shadow" style="width: 450px;height: 400px;">
                <i><h3 class="text-center text-primary">To-Do List Application</h3></i>
                <i><h4 class="text-center text-primary">Login</h4></i><br>
                <div class="row mb-3">
                    <div class="input-group mb-3">
                        <label for="username"><span class="input-group-text">Username</span></label>
                        <input type="text" class="form-control" placeholder="First Name" id="username" name="first_name" style="border-radius:5px ;">
                        <input type="text" class="form-control" placeholder="Last Name" id="lastname" name="last_name" style="border-radius:5px ;">
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="input-group mb-3">
                        <label for="Email"><span class="input-group-text">Email ID</span></label>
                        <input type="email" class="form-control" placeholder="Enter Email" id="email" name="email" style="border-radius:5px ;">
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="input-group mb-3">
                        <label for="Password"><span class="input-group-text">Password</span></label>
                        <input type="password" class="form-control" placeholder="Enter password" id="password" name="password" style="border-radius:5px ;">
                    </div>
                </div>
            <div class="text-center">
                <button onclick="login()" class="btn btn-primary" style="width:100px;"> Login</button>
            </div>
            <p id="loginresult" style="position: fixed; top: 20px; right: 20px; width: 300px; z-index: 9999;"><?php echo $message; ?></p>
            </div>
        </div>
        </div>
    </body>
    <script src="../dashboard/app.js"></script>
</html>
