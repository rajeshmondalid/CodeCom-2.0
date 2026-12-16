<?php

function sitePreferenceDefaults(): array
{
    return [
        'site_subtitle' => 'Student Portal',
        'support_whatsapp' => '917908971324',
        'support_email' => '',
        'registration_intro' => 'The team leader submits this form and uses the email and password below to sign in.',
        'registration_closed_message' => 'Already registered? You can still sign in to your team.',
        'volunteer_registration_open' => false,
        'volunteer_registration_deadline' => '',
        'volunteer_registration_colleges' => [],
        'leaderboard_enabled' => true,
        'leaderboard_refresh' => 30,
        'show_leaderboard_signals' => true,
        'show_question_verdicts' => true,
        'show_certificate_shortcut' => true,
    ];
}

function volunteerRegistrationDeadline(string $value): ?DateTimeImmutable
{
    if (!preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}\z/', $value)) {
        return null;
    }
    $deadline = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, new DateTimeZone('Asia/Kolkata'));
    return $deadline && $deadline->format('Y-m-d\TH:i') === $value ? $deadline : null;
}

function volunteerRegistrationIsOpen(array $settings): bool
{
    $value = $settings['volunteer_registration_deadline'];
    $deadline = volunteerRegistrationDeadline($value);
    return $settings['volunteer_registration_open']
        && ($value === '' || ($deadline !== null && new DateTimeImmutable('now') < $deadline));
}

function readSiteSettings(PDO $pdo, bool $requireTable = false): array
{
    $settings = ['site_name' => 'CodeCom 26', 'registration_open' => true] + sitePreferenceDefaults();
    try {
        $row = $pdo->query('SELECT site_name, registration_open FROM site_settings WHERE id = 1')
            ->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $settings['site_name'] = $row['site_name'];
            $settings['registration_open'] = (bool) $row['registration_open'];
        }
        $stored = $pdo->query('SELECT preferences FROM site_preferences WHERE id = 1')->fetchColumn();
        $preferences = $stored === false ? [] : json_decode($stored, true, 16, JSON_THROW_ON_ERROR);
        foreach (sitePreferenceDefaults() as $key => $default) {
            if (isset($preferences[$key]) && gettype($preferences[$key]) === gettype($default)) {
                $settings[$key] = $preferences[$key];
            }
        }
    } catch (PDOException $error) {
        if ($requireTable || (int) ($error->errorInfo[1] ?? 0) !== 1146) {
            throw $error;
        }
    }
    return $settings;
}

function saveSiteSettings(PDO $pdo, array $settings): void
{
    $name = $settings['site_name'];
    $registrationOpen = (int) $settings['registration_open'];
    $preferences = json_encode(array_intersect_key($settings, sitePreferenceDefaults()), JSON_THROW_ON_ERROR);
    $pdo->beginTransaction();
    try {
        $legacy = $pdo->prepare('INSERT INTO site_settings (id, site_name, registration_open)
            VALUES (1, ?, ?) ON DUPLICATE KEY UPDATE site_name = ?, registration_open = ?');
        $legacy->execute([$name, $registrationOpen, $name, $registrationOpen]);
        $save = $pdo->prepare('INSERT INTO site_preferences (id, preferences)
            VALUES (1, ?) ON DUPLICATE KEY UPDATE preferences = ?');
        $save->execute([$preferences, $preferences]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}
