<?php
// DAILY - database connection (PDO).
// This version uses a COPY of your database so the original data is never touched.

$host     = "localhost";
$dbname   = getenv('DAILY_DB') ?: "daily_todo_system_v2";
$username = "root";
$password = "";

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    // Strict mode: reject bad values instead of silently cutting them.
    $conn->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
    $conn->exec("SET time_zone = '" . date('P') . "'");
} catch (PDOException $e) {
    error_log('DB connection failed: ' . $e->getMessage());
    http_response_code(503);
    exit('DAILY cannot reach the database. Check that MySQL is running in XAMPP and see README.md.');
}
