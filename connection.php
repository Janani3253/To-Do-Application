<?php
$host = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'todo_db';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function normalizeTaskStatus($status) {
    $normalized = trim((string) ($status ?? ''));
    if ($normalized === '') {
        return 'Pending';
    }

    $value = strtolower($normalized);
    if (in_array($value, ['completed', 'done'], true)) {
        return 'Completed';
    }
    if (in_array($value, ['in process', 'in-process', 'inprogress', 'processing', 'in progress', 'inprogresss'], true)) {
        return 'In Process';
    }
    return 'Pending';
}

try {
    $conn = new mysqli($host, $dbUser, $dbPass);
    if ($conn->connect_error) {
        throw new Exception('Database connection failed: ' . $conn->connect_error);
    }

    $conn->query("CREATE DATABASE IF NOT EXISTS `{$dbName}`");
    $conn->select_db($dbName);
    $conn->set_charset('utf8mb4');

    $conn->query("CREATE TABLE IF NOT EXISTS `users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `first_name` VARCHAR(100) NOT NULL,
        `last_name` VARCHAR(100) NOT NULL,
        `email` VARCHAR(150) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS `tasks` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `task_title` VARCHAR(255) NOT NULL,
        `task_id` VARCHAR(100) NOT NULL,
        `start_date` DATE NOT NULL,
        `end_date` DATE NOT NULL,
        `duration` VARCHAR(50) NOT NULL,
        `priority` VARCHAR(20) NOT NULL,
        `status` VARCHAR(30) NOT NULL DEFAULT 'Pending',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $conn->query("ALTER TABLE `tasks` MODIFY COLUMN `status` VARCHAR(30) NOT NULL DEFAULT 'Pending'");
    $conn->query("UPDATE `tasks` SET `status` = 'In Process' WHERE `status` IN ('In Progress', 'In Process', 'in process', 'in-process', 'inprogress', 'processing', 'in progress', 'inprogresss')");
    $conn->query("UPDATE `tasks` SET `status` = 'Completed' WHERE `status` IN ('Completed', 'completed', 'done')");
    $conn->query("UPDATE `tasks` SET `status` = 'Pending' WHERE `status` IS NULL OR `status` = ''");
} catch (Exception $e) {
    die('Database setup error: ' . $e->getMessage());
}
?>
