<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
$files = array_merge([$root . '/README.md', $root . '/ONLINECOMPILER-JUDGE.md'], glob($root . '/docs/*.md'));
$valid = true;
foreach ($files as $file) {
    $markdown = file_get_contents($file);
    preg_match_all('~\]\(([^\s)]+)\)~', $markdown, $matches);
    foreach ($matches[1] as $link) {
        if (preg_match('~^[a-z][a-z0-9+.-]*:~i', $link)) {
            continue;
        }
        [$relative, $anchor] = array_pad(explode('#', $link, 2), 2, '');
        $target = $relative === '' ? $file : dirname($file) . '/' . rawurldecode($relative);
        if (!is_file($target)) {
            fwrite(STDERR, basename($file) . " points to a missing file: $link\n");
            $valid = false;
            continue;
        }
        if ($anchor !== '' && str_ends_with($target, '.md')) {
            preg_match_all('/^#{1,6}\s+(.+)$/m', file_get_contents($target), $headings);
            $anchors = array_map(static function (string $heading): string {
                $heading = preg_replace('/[^\p{L}\p{N} _-]/u', '', trim($heading));
                return strtolower(str_replace(' ', '-', $heading));
            }, $headings[1]);
            if (!in_array(rawurldecode($anchor), $anchors, true)) {
                fwrite(STDERR, basename($file) . " points to a missing heading: $link\n");
                $valid = false;
            }
        }
    }
}

if (!$valid) {
    exit(1);
}
echo 'Checked local links in ' . count($files) . " Markdown files.\n";
