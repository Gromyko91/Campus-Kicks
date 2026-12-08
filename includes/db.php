<?php

$host = '127.0.0.1';
$database = 'kyalo_shop';
$username = 'root';
$password = ''; // Default for a fresh local XAMPP installation.

$dsn = "mysql:host=$host;dbname=$database;charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    error_log($e->getMessage());

    http_response_code(500);
    exit('Database connection failed. Check your local database settings.');
}