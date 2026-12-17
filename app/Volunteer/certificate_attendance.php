<?php
require_once dirname(__DIR__) . '/Site/certificate_attendance.php';

function volunteerCertificateAttendance(PDO $pdo, int $volunteerId): string
{
    $statement = $pdo->prepare(
        'SELECT attendance_status FROM volunteer_certificate_attendance WHERE volunteer_id = ?'
    );
    $statement->execute([$volunteerId]);
    return $statement->fetchColumn() ?: 'unverified';
}
