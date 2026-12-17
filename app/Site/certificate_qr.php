<?php
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use chillerlan\QRCode\Common\EccLevel;

require_once dirname(__DIR__) . '/Exam/scoring.php';

spl_autoload_register(static function (string $class): void {
    foreach (['chillerlan\\QRCode\\' => 'php-qrcode', 'chillerlan\\Settings\\' => 'php-settings-container'] as $prefix => $package) {
        if (str_starts_with($class, $prefix)) {
            $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
            $file = dirname(__DIR__) . '/ThirdParty/' . $package . '/src/' . $relative . '.php';
            if (is_file($file)) {
                require $file;
            }
            return;
        }
    }
});

function certificateExamResults(PDO $pdo): array
{
    try {
        $exam = $pdo->query('SELECT e.id, e.title FROM exams e
            LEFT JOIN exam_published_standings p ON p.exam_id = e.id
            ORDER BY (p.exam_id IS NOT NULL) DESC, p.published_at DESC, e.id DESC
            LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        if ($exam) {
            $standings = loadExamStandings($pdo, (int) $exam['id']);
            return [
                'title' => $exam['title'],
                'official' => $standings['official'],
                'teams' => array_column($standings['teams'], null, 'id'),
            ];
        }
    } catch (PDOException | JsonException $exception) {
        error_log('Certificate QR results unavailable: ' . $exception->getCode());
    }
    return [];
}

function certificateQrPayload(array $certificate, array $member, ?array $team = null, array $results = []): string
{
    // Bound optional field lengths to keep the printed code scannable with long names.
    $field = static fn ($value, int $limit = 100): string =>
        mb_strcut(trim(str_replace(["\r", "\n"], ' ', (string) $value)), 0, $limit, 'UTF-8');
    $lines = [
        $team === null ? 'Organizer certificate' : 'Participant certificate',
        'Name: ' . $field($member['name'], 150),
        'Event: ' . $field($certificate['event_name'] ?? ''),
        'Attendance: Verified present',
    ];
    foreach (['Role' => $member['role'] ?? '', 'Department' => $member['dept'] ?? '',
        'Organizer' => $certificate['organizer_name'] ?? '',
        'Date' => $certificate['event_date'] ?? '', 'Venue' => $certificate['event_place'] ?? ''] as $label => $value) {
        if (trim((string) $value) !== '') {
            $lines[] = $label . ': ' . $field($value, 75);
        }
    }
    if ($team !== null) {
        $id = (int) $team['id'];
        $lines[] = 'Team #' . $id . ': ' . $field($team['name']);
        $lines[] = 'Roster: ' . implode(', ', array_map(static fn ($entry) => $field($entry['name'], 75), $team['roster']));
        $result = $results['teams'][$id] ?? null;
        if ($result === null) {
            $lines[] = 'Team results unavailable';
        } else {
            $lines[] = 'Exam: ' . $field($results['title'], 75) . ($results['official'] ? ' (official)' : ' (provisional)');
            $lines[] = 'Rank: ' . ($result['rank'] ?? 'Unranked');
            $lines[] = 'Points: ' . $result['score'] . ' (earned ' . $result['earned'] . ', deducted ' . $result['deducted'] . ')';
            $lines[] = 'Questions: ' . $result['solved'] . ' solved / ' . count($result['problems'] ?? []) . ' attempted';
            if (!empty($result['deducted']) && isset($result['penalties'])) {
                $penalties = $result['penalties'];
                $lines[] = 'Penalties: ' . (int) ($penalties['tab'] ?? 0) . ' tab switches, '
                    . (int) ($penalties['screenshot'] ?? 0) . ' screenshots, '
                    . (int) ($penalties['clipboard'] ?? 0) . ' copy/paste';
            }
            if (isset($result['last_solve'])) {
                $lines[] = 'Time to last solve: ' . $result['last_solve'] . ' seconds';
            }
            if (!empty($result['cancelled'])) {
                $lines[] = 'Attempt cancelled';
            }
        }
    }
    return implode("\n", $lines);
}

function certificateQrImage(string $payload): string
{
    $qr = new QRCode(new QROptions([
        'eccLevel' => EccLevel::M,
        'connectPaths' => true,
        'drawLightModules' => false,
    ]));
    return $qr->addEciDesignator(26)->addByteSegment($payload)->render();
}
