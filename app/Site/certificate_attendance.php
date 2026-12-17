<?php

const CERTIFICATE_ATTENDANCE_LABELS = [
    'present' => 'Present',
    'absent' => 'Not present',
    'unverified' => 'Awaiting verification',
];

function loadCertificateAttendance(PDO $pdo, ?int $teamId = null): array
{
    $query = 'SELECT team_id, member_role, member_identity, attendance_status FROM certificate_attendance';
    $statement = $pdo->prepare($query . ($teamId === null ? '' : ' WHERE team_id = ?'));
    $statement->execute($teamId === null ? [] : [$teamId]);
    $attendance = [];
    foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $record) {
        $attendance[$record['team_id']][$record['member_role']] = $record;
    }
    return $attendance;
}

function certificateRoster(array $team, array $attendance = []): array
{
    $members = [];
    foreach (['leader' => ['ld', 'Team leader'], 'm1' => ['m1', 'Member 1'],
        'm2' => ['m2', 'Member 2'], 'm3' => ['m3', 'Member 3']] as $role => [$prefix, $label]) {
        $name = trim((string) ($team[$prefix . '_name'] ?? ''));
        if ($name === '') {
            continue;
        }
        // A replacement in the same roster slot needs its own verification.
        $phone = preg_replace('/[^0-9]/', '', (string) ($team[$prefix . '_ph'] ?? ''));
        $identity = hash('sha256', $name . "\0" . $phone);
        $record = $attendance[$role] ?? [];
        $members[$role] = [
            'name' => $name,
            'dept' => (string) ($team[$prefix . '_dept'] ?? ''),
            'role' => $label,
            'identity' => $identity,
            'status' => ($record['member_identity'] ?? '') === $identity ? $record['attendance_status'] : 'unverified',
        ];
    }
    return $members;
}

function certificateRosterVersion(array $members): string
{
    return hash('sha256', serialize(array_map(static fn ($member) => $member['identity'], $members)));
}
