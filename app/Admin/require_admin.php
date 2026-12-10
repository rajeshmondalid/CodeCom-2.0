<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (empty($_SESSION['admin_email'])) {
    http_response_code(403);
    exit('Administrator sign-in required.');
}
