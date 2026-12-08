<?php

declare(strict_types=1);

// Private config belongs outside the website document root.
// For a website in public_html, this resolves to /home/CPANELUSER/cloudycoffee-config.php.
$privatePath = getenv('COFFEE_CONFIG_PATH') ?: dirname(__DIR__, 2) . '/cloudycoffee-config.php';
$config = [];
if (is_file($privatePath)) {
    $config = require $privatePath;
    if (!is_array($config)) { http_response_code(500); exit('Invalid database configuration.'); }
}
function coffeeDbSetting(string $env, string $key, string $default, array $config): string {
    $value = getenv($env);
    return $value !== false ? $value : (string)($config[$key] ?? $default);
}
$databaseHost = coffeeDbSetting('COFFEE_DB_HOST', 'host', 'localhost', $config);
$databaseName = coffeeDbSetting('COFFEE_DB_NAME', 'name', 'cloudy_coffee', $config);
$databaseUser = coffeeDbSetting('COFFEE_DB_USER', 'user', 'root', $config);
$databasePassword = coffeeDbSetting('COFFEE_DB_PASSWORD', 'password', '', $config);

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
    error_log("Cloudy Coffee Shop: Database connection failed.");

    http_response_code(500);

    exit("Service temporarily unavailable. Please try again later.");
}
