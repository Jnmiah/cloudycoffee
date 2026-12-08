<?php

declare(strict_types=1);

// Local XAMPP database configuration.
// Replace with private hosting configuration on Namecheap.

$databaseHost = "localhost";
$databaseName = "lakers_store";
$databaseUser = "root";
$databasePassword = "";

$dsn = "mysql:host={$databaseHost};dbname={$databaseName};charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::ATTR_PERSISTENT => false,
];

try {
    $pdo = new PDO(
        $dsn,
        $databaseUser,
        $databasePassword,
        $options
    );
} catch (PDOException $exception) {
    error_log("Lakers Fan Store: Database connection failed.");

    http_response_code(500);

    exit("Service temporarily unavailable. Please try again later.");
}
