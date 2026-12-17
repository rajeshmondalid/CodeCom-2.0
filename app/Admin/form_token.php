<?php
$_SESSION['admin_form_token'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
    (!is_string($_POST['admin_token'] ?? null) || !hash_equals($_SESSION['admin_form_token'], $_POST['admin_token']))) {
    http_response_code(403);
    exit('This form has expired. Reload the page and try again.');
}
