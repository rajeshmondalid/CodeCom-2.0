<?php
define('ONLINECOMPILER_API_KEY', '32194bbc6257460bb1c29e527bb91770');

$host = 'localhost';
$db = 'codecom';
$user = 'root';
$pass = '';
try {
    $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    error_log("Connection failed: " . $e->getMessage());
    http_response_code(503);
    exit("Database unavailable.");
}
?>
