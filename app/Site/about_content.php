<?php

const ABOUT_PREFERENCES_ID = 2;

function defaultAboutContent(): array
{
    return [
        'title' => 'About CodeCom',
        'description' => 'CodeCom is the portal for team registration, coding exams, results, and certificates. It was built and is maintained by HyprDevs Software Solutions.',
        'website' => 'https://hyprdevs.com',
        'linkedin' => 'https://www.linkedin.com/company/hyprdevs/',
        'instagram' => 'https://www.instagram.com/hyprdevs/',
        'organizers_title' => 'Organizers',
        'organizers' => [
            ['name' => 'Rajesh Mondal', 'bio' => 'Founder', 'photo' => 'images/rajesh.jpg', 'linkedin' => 'https://www.linkedin.com/in/rajesh-mondal26/', 'instagram' => 'https://www.instagram.com/rajesh.official143/'],
            ['name' => 'Suparno Chakraborty', 'bio' => 'CEO', 'photo' => 'images/suparno.jpg', 'linkedin' => 'https://www.linkedin.com/in/suparno-chakraborty-4671a4314/', 'instagram' => 'https://www.instagram.com/suparno5730/'],
            ['name' => 'Ratul Shee', 'bio' => 'General Manager', 'photo' => 'images/ratul.jpg', 'linkedin' => 'https://www.linkedin.com/in/ratul-shee-a75794274/', 'instagram' => 'https://www.instagram.com/ig_ratulshee/'],
            ['name' => 'Ankit Pal', 'bio' => 'Organizer', 'photo' => 'images/ankit.jpg', 'linkedin' => '', 'instagram' => 'https://www.instagram.com/ankitpal32__/'],
        ],
    ];
}

function readAboutContent(PDO $pdo): array
{
    $read = $pdo->prepare('SELECT preferences FROM site_preferences WHERE id = ?');
    $read->execute([ABOUT_PREFERENCES_ID]);
    $stored = $read->fetchColumn();
    if ($stored === false) {
        return defaultAboutContent();
    }
    $content = json_decode($stored, true, 32, JSON_THROW_ON_ERROR);
    foreach ($content['organizers'] as &$organizer) {
        if (isset($organizer['bio'])) {
            continue;
        }
        $organizer['bio'] = trim(preg_replace_callback(
            '~https?://(?:www\.)?(?<network>instagram|linkedin)\.com/(?:(?!https?://)[^\s<>"\'])+~i',
            static function (array $match) use (&$organizer): string {
                $network = strtolower($match['network']);
                $url = rtrim($match[0], '.,);');
                if (($organizer[$network] ?? '') === '' && aboutUrlIsValid($url)) {
                    $organizer[$network] = $url;
                }
                return '';
            },
            $organizer['role'] ?? ''
        ));
        unset($organizer['role']);
    }
    unset($organizer);
    return $content;
}

function saveAboutContent(PDO $pdo, array $content): void
{
    $encoded = json_encode($content, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    $save = $pdo->prepare('INSERT INTO site_preferences (id, preferences)
        VALUES (?, ?) ON DUPLICATE KEY UPDATE preferences = ?');
    $save->execute([ABOUT_PREFERENCES_ID, $encoded, $encoded]);
}

function aboutUrlIsValid(string $url, bool $allowLocalImage = false): bool
{
    if ($url === '') {
        return true;
    }
    if ($allowLocalImage && preg_match('~\Aimages/[a-z0-9_-]+\.(?:jpe?g|png|webp|gif|avif)\z~i', $url)) {
        return true;
    }
    return filter_var($url, FILTER_VALIDATE_URL) !== false
        && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['https', 'http'], true);
}

function storeAboutPhoto(string $crop): string
{
    $bytes = strlen($crop) <= 200000 ? base64_decode($crop, true) : false;
    $size = $bytes === false ? false : @getimagesizefromstring($bytes);
    if ($size === false || $size[0] !== 400 || $size[1] !== 400 || $size[2] !== IMAGETYPE_JPEG) {
        throw new InvalidArgumentException('Crop the organizer photo again before saving.');
    }
    if (!function_exists('imagecreatefromstring')) {
        throw new RuntimeException('Enable the PHP GD extension to save organizer photos.');
    }
    $photo = @imagecreatefromstring($bytes);
    if ($photo === false) {
        throw new InvalidArgumentException('The organizer photo could not be read. Choose another image.');
    }

    $path = 'images/organizer-' . bin2hex(random_bytes(16)) . '.jpg';
    $destination = dirname(__DIR__, 2) . '/' . $path;
    if (!@imagejpeg($photo, $destination, 88) || !is_file($destination) || filesize($destination) === 0) {
        if (is_file($destination)) {
            unlink($destination);
        }
        throw new RuntimeException('The organizer photo could not be saved. Check that the images folder is writable by PHP.');
    }
    return $path;
}
