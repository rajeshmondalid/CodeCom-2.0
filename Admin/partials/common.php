<!DOCTYPE html>
<html lang="en" data-theme="light" class="shared-admin">
<head>
    <link rel="icon" type="image/webp" href="../images/codecom-logo.webp">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?=$title?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/@picocss/pico@2/css/pico.min.css"
  >
  <script src="https://unpkg.com/alpinejs" defer></script>
    <link rel="stylesheet" href="../assets/css/theme.css?v=<?= substr(hash_file('sha256', dirname(__DIR__, 2) . '/assets/css/theme.css'), 0, 12) ?>">
</head>
