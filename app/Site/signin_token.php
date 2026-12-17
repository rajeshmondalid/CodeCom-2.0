<?php
header('Cache-Control: no-store');
$_SESSION['signin_token'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
    (!is_string($_POST['signin_token'] ?? null) || !hash_equals($_SESSION['signin_token'], $_POST['signin_token']))) {
    http_response_code(403);
    exit('Reload the sign-in page and try again.');
}
