<?php
$localConfig = __DIR__ . '/config.local.php';
if (is_file($localConfig)) {
    require_once $localConfig;
}
$host = isset($host) ? $host : (getenv('DB_HOST') ?: 'localhost');
$db = isset($db) ? $db : (getenv('DB_NAME') ?: 'codecom');
$user = isset($user) ? $user : (getenv('DB_USER') ?: 'root');
$pass = isset($pass) ? $pass : (getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '');
if (!defined('ONLINECOMPILER_API_KEY')) {
    $apiKey = getenv('ONLINECOMPILER_API_KEY');
    define('ONLINECOMPILER_API_KEY', $apiKey === false ? '' : $apiKey);
}
try {
    $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(503);
    exit('Database unavailable.');
}
?>
