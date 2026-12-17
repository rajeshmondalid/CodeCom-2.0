<?php
session_start();
require 'Admin/config.php';
require __DIR__ . '/app/Site/certificate_attendance.php';
header('Cache-Control: no-store');

// 1. Security & Validation
if (!isset($_GET['team_id']) || !isset($_GET['role'])) {
    die("Invalid Request: Missing parameters.");
}

$team_id = filter_input(INPUT_GET, 'team_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$role = $_GET['role'];
if (!$team_id || !is_string($role)) {
    http_response_code(400);
    exit('Invalid certificate request.');
}
if (empty($_SESSION['admin_email']) && (empty($_SESSION['team_id']) || (int) $_SESSION['team_id'] !== $team_id)) {
    http_response_code(403);
    exit('Sign in with the team that owns this certificate.');
}

// 2. Fetch Team Data
$stmt = $pdo->prepare("SELECT * FROM teams WHERE id = ?");
$stmt->execute([$team_id]);
$team = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$team) {
    die("Team not found.");
}

// 3. Determine Student Name & Dept based on Role
try {
    $attendance = loadCertificateAttendance($pdo, $team_id);
} catch (PDOException $exception) {
    http_response_code(503);
    exit('Certificate attendance is temporarily unavailable.');
}
$member = certificateRoster($team, $attendance[$team_id] ?? [])[$role] ?? null;
if (!$member) {
    http_response_code(404);
    exit('No participant found for this roster slot.');
}
if ($member['status'] !== 'present') {
    http_response_code(403);
    exit(CERTIFICATE_ATTENDANCE_LABELS[$member['status']] . '.');
}
$student_name = $member['name'];
$student_dept = $member['dept'];

$cert = $pdo->query('SELECT * FROM certificate_config WHERE id = 1')->fetch(PDO::FETCH_ASSOC) ?: [];
require __DIR__ . '/app/Site/certificate_qr.php';
$certificateQr = certificateQrImage(certificateQrPayload($cert, $member, [
    'id' => $team_id,
    'name' => $team['team_name'],
    'roster' => certificateRoster($team),
], certificateExamResults($pdo)));
require __DIR__ . '/app/Site/certificate_print_page.php';
