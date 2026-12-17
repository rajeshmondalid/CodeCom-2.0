<?php
require_once __DIR__ . '/Admin/config.php';
require __DIR__ . '/app/Volunteer/access.php';
require __DIR__ . '/app/Volunteer/certificate_attendance.php';
header('Cache-Control: no-store');

$volunteer = requireVolunteer($pdo, loginUrl: 'Admin/login.php');
session_write_close();

try {
    $status = volunteerCertificateAttendance($pdo, (int) $volunteer['id']);
    if ($status !== 'present') {
        http_response_code(403);
        exit(CERTIFICATE_ATTENDANCE_LABELS[$status] . '.');
    }
    $cert = $pdo->query('SELECT * FROM certificate_config WHERE id = 1')->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (PDOException $exception) {
    error_log('Organizer certificate unavailable: ' . $exception->getCode());
    http_response_code(503);
    exit('Organizer certificates are temporarily unavailable.');
}

$cert['title_sub'] = 'of Appreciation';
$student_name = $volunteer['full_name'];
$student_dept = $volunteer['role_name'];
$isOrganizerCertificate = true;
require __DIR__ . '/app/Site/certificate_qr.php';
$certificateQr = certificateQrImage(certificateQrPayload($cert, [
    'name' => $student_name,
    'role' => $volunteer['role_name'],
    'dept' => $volunteer['department'],
]));
require __DIR__ . '/app/Site/certificate_print_page.php';
