<?php
// connect.php - Database connection using PDO (same as the lecture notes)
// Include this file at the top of every page that uses the database:
//     include 'includes/connect.php';

$host     = "localhost";
$user     = "root";      // XAMPP default user
$password = "";          // XAMPP default password is empty
$database = "makanak";

try {
    $conn = new PDO("mysql:host=$host;dbname=$database;charset=utf8mb4", $user, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
?>
