<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../Admin/config.php';

function prompt(string $label): string
{
    fwrite(STDOUT, $label);
    return rtrim((string) fgets(STDIN), "\r\n");
}

function promptPassword(string $label): string
{
    $terminalMode = null;
    if (DIRECTORY_SEPARATOR === '/' && function_exists('shell_exec')) {
        $mode = shell_exec('stty -g 2>/dev/null');
        if (is_string($mode) && trim($mode) !== '') {
            $terminalMode = trim($mode);
        }
    }

    if ($terminalMode !== null) {
        fwrite(STDOUT, $label);
        shell_exec('stty -echo');
        try {
            $password = rtrim((string) fgets(STDIN), "\r\n");
        } finally {
            shell_exec('stty ' . escapeshellarg($terminalMode));
            fwrite(STDOUT, PHP_EOL);
        }
        return $password;
    }

    return prompt($label . ' (input may be visible): ');
}

$email = strtolower(prompt('Administrator email: '));
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
    fwrite(STDERR, "Enter a valid email address.\n");
    exit(1);
}

$password = promptPassword('New password: ');
$confirmation = promptPassword('Confirm password: ');
if (!hash_equals($password, $confirmation)) {
    fwrite(STDERR, "Passwords do not match.\n");
    exit(1);
}
if (strlen($password) < 12 || strlen($password) > 72 || strpos($password, "\0") !== false) {
    fwrite(STDERR, "Choose a password between 12 and 72 bytes.\n");
    exit(1);
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);
if (!is_string($passwordHash)) {
    fwrite(STDERR, "Could not hash the password.\n");
    exit(1);
}

try {
    $statement = $pdo->prepare('INSERT INTO admin_users (email, password_hash) VALUES (?, ?)');
    $statement->execute([$email, $passwordHash]);
} catch (PDOException $exception) {
    error_log('Admin account creation failed (SQLSTATE ' . $exception->getCode() . ').');
    fwrite(STDERR, "Could not create the administrator. Confirm migration 010 is applied and the email is not already registered.\n");
    exit(1);
}

fwrite(STDOUT, "Administrator account created. You can now sign in.\n");
