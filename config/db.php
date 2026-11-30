<?php
// Database settings (default XAMPP values). Change $pass if your MySQL root has a password.
$host   = 'localhost';
$dbname = 'clothing_shop';
$user   = 'root';
$pass   = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed. Is MySQL running and did you import database.sql? <br>' . htmlspecialchars($e->getMessage()));
}
