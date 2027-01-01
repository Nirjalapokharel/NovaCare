<?php
// Database configuration for Lost and Found Hub (MySQL using PDO)
// Default credentials match standard XAMPP local setup.

$db_host = '127.0.0.1';
$db_port = '3306';
$db_name = 'lost_and_found_hub';
$db_user = 'root';
$db_pass = '';

$dsn = "mysql:host=$db_host;port=$db_port;dbname=$db_name;charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    // Show a simple beginner-friendly error message instead of leaking credentials.
    die('Database connection failed. Please make sure MySQL is running and database/lost_and_found_hub.sql has been imported.');
}
