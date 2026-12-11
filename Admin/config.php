<?php
// Keep host-specific credentials outside version control.
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}
$host = getenv('CODECOM_DB_HOST') ?: ($host ?? 'localhost');
$db = getenv('CODECOM_DB_NAME') ?: ($db ?? 'codecom');
$user = getenv('CODECOM_DB_USER') ?: ($user ?? '');
$pass = getenv('CODECOM_DB_PASSWORD') !== false ? getenv('CODECOM_DB_PASSWORD') : ($pass ?? '');
if (!defined('ONLINECOMPILER_API_KEY')) {
    define('ONLINECOMPILER_API_KEY', getenv('ONLINECOMPILER_API_KEY') ?: '');
}
try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
} catch (PDOException $e) {
    error_log('CodeCom database connection failed.');
    http_response_code(503);
    exit('Database temporarily unavailable.');
}
