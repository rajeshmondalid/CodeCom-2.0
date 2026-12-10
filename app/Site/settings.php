<?php

function readSiteSettings(PDO $pdo, bool $requireTable = false): array
{
    $defaults = ['site_name' => 'CodeCom 26', 'registration_open' => true];
    try {
        $row = $pdo->query('SELECT site_name, registration_open FROM site_settings WHERE id = 1')
            ->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $error) {
        // Existing deployments can continue using defaults until the migration is installed.
        if (!$requireTable && (int) ($error->errorInfo[1] ?? 0) === 1146) {
            return $defaults;
        }
        throw $error;
    }

    return $row ? [
        'site_name' => $row['site_name'],
        'registration_open' => (bool) $row['registration_open'],
    ] : $defaults;
}
