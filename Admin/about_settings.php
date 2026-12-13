<?php
require dirname(__DIR__) . '/app/Admin/require_admin.php';
require_once __DIR__ . '/config.php';
require dirname(__DIR__) . '/app/Site/about_content.php';

header('Cache-Control: no-store');
$_SESSION['about_settings_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['about_settings_csrf'];
$saved = $_SESSION['about_settings_saved'] ?? false;
unset($_SESSION['about_settings_saved']);
$error = '';
$content = null;
$pageFields = [
    'title' => ['Page title', 100],
    'description' => ['Introduction', 3000],
    'website' => ['Website URL', 2048],
    'linkedin' => ['LinkedIn URL', 2048],
    'instagram' => ['Instagram URL', 2048],
    'organizers_title' => ['Organizers heading', 100],
];
$organizerFields = [
    'name' => ['Name', 100],
    'bio' => ['Bio', 1000],
    'photo' => ['Photo URL or images/ path', 2048],
    'linkedin' => ['LinkedIn URL', 2048],
    'instagram' => ['Instagram URL', 2048],
];
$organizerLimit = 24;

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && (!is_string($_POST['csrf'] ?? null) || !hash_equals($csrf, $_POST['csrf']))) {
    http_response_code(403);
    exit('Invalid About settings request.');
}

try {
    $content = readAboutContent($pdo);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $fieldValue = static function (array $data, string $key, string $label, int $limit, bool $required, bool $isUrl = false): string {
            $submitted = $data[$key] ?? '';
            $value = is_string($submitted) ? trim($submitted) : '';
            $pattern = in_array($key, ['description', 'bio'], true) ? '/\A(?:[^\p{Cc}]|[\r\n\t])*\z/u' : '/\A[^\p{Cc}]*\z/u';
            if (!is_string($submitted) || ($required && $value === '') || !preg_match($pattern, $value)
                || preg_match('/\A.{0,' . $limit . '}\z/us', $value) !== 1) {
                throw new InvalidArgumentException("$label must be " . ($required ? "1 to $limit characters." : "at most $limit characters."));
            }
            if ($isUrl && !aboutUrlIsValid($value, $key === 'photo')) {
                throw new InvalidArgumentException("$label must be a valid URL or left blank. Photo fields also accept a local images/ path.");
            }
            return $value;
        };
        $rows = $_POST['organizers'] ?? [];
        if (!is_array($rows) || count($rows) > $organizerLimit) {
            throw new InvalidArgumentException("Add up to $organizerLimit organizers.");
        }
        // Keep submitted values visible when validation fails.
        foreach ($pageFields as $key => [$label, $limit]) {
            $content[$key] = is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
        }
        $content['organizers'] = [];
        foreach ($rows as $row) {
            $organizer = [];
            foreach ($organizerFields as $key => [$label, $limit]) {
                $organizer[$key] = is_array($row) && is_string($row[$key] ?? null) ? $row[$key] : '';
            }
            $crop = is_array($row) ? ($row['photo_crop'] ?? '') : '';
            $organizer['photo_crop'] = is_string($crop) && strlen($crop) <= 200000 ? $crop : '';
            $content['organizers'][] = $organizer;
        }
        $validated = [];
        foreach ($pageFields as $key => [$label, $limit]) {
            $validated[$key] = $fieldValue($_POST, $key, $label, $limit, in_array($key, ['title', 'description', 'organizers_title'], true),
                in_array($key, ['website', 'linkedin', 'instagram'], true));
        }
        $validated['organizers'] = [];
        foreach (array_values($rows) as $index => $row) {
            if (!is_array($row)) {
                throw new InvalidArgumentException('Enter valid organizer details.');
            }
            $organizer = [];
            foreach ($organizerFields as $key => [$label, $limit]) {
                $organizer[$key] = $fieldValue($row, $key, 'Organizer ' . ($index + 1) . ' ' . strtolower($label), $limit,
                    $key === 'name', in_array($key, ['photo', 'linkedin', 'instagram'], true));
            }
            $validated['organizers'][] = $organizer;
        }
        $uploadedPhotos = [];
        try {
            foreach (array_values($rows) as $index => $row) {
                $crop = $row['photo_crop'] ?? '';
                if (!is_string($crop)) {
                    throw new InvalidArgumentException('Crop the organizer photo again before saving.');
                }
                if ($crop !== '') {
                    $path = storeAboutPhoto($crop);
                    $uploadedPhotos[] = $path;
                    $validated['organizers'][$index]['photo'] = $path;
                }
            }
            saveAboutContent($pdo, $validated);
        } catch (Throwable $exception) {
            foreach ($uploadedPhotos as $path) {
                unlink(dirname(__DIR__) . '/' . $path);
            }
            throw $exception;
        }
        $_SESSION['about_settings_saved'] = true;
        header('Location: about_settings.php', true, 303);
        exit;
    }
} catch (InvalidArgumentException $exception) {
    $error = $exception->getMessage();
} catch (PDOException | JsonException $exception) {
    error_log('About settings operation failed: ' . $exception->getCode());
    $error = $exception instanceof PDOException && (int) ($exception->errorInfo[1] ?? 0) === 1146
        ? 'Apply database/migrations/004_site_preferences.sql to enable About page editing.'
        : 'About settings could not be saved or loaded. Check the PHP error log.';
} catch (RuntimeException $exception) {
    $error = $exception->getMessage();
}

$renderOrganizer = static function (string $index, array $organizer) use ($organizerFields): void {
    ?>
    <fieldset class="settings-grid about-organizer" data-organizer>
        <legend>Organizer</legend>
        <?php foreach ($organizerFields as $key => [$label, $limit]): ?>
            <label <?= $key === 'bio' ? 'class="about-full-field"' : '' ?>><?= htmlspecialchars($label) ?>
                <?php if ($key === 'bio'): ?>
                    <textarea name="organizers[<?= $index ?>][bio]" rows="3" maxlength="<?= $limit ?>"><?= htmlspecialchars($organizer[$key] ?? '') ?></textarea>
                <?php else: ?>
                    <input name="organizers[<?= $index ?>][<?= $key ?>]" maxlength="<?= $limit ?>" <?= $key === 'photo' ? 'data-photo-url' : '' ?>
                        <?= $key === 'name' ? 'required' : '' ?> value="<?= htmlspecialchars($organizer[$key] ?? '') ?>">
                <?php endif; ?>
            </label>
        <?php endforeach; ?>
        <?php $photo = $organizer['photo'] ?? ''; ?>
        <div class="about-photo-field about-full-field">
            <img data-photo-preview alt="" width="64" height="64"
                <?= $photo !== '' && aboutUrlIsValid($photo, true) ? 'src="' . htmlspecialchars(str_starts_with($photo, 'images/') ? '../' . $photo : $photo) . '"' : 'hidden' ?>>
            <div>
                <label>Upload and crop a photo
                    <input type="file" data-photo-picker accept="image/jpeg,image/png,image/webp,image/avif,image/gif">
                </label>
                <input type="hidden" data-photo-crop name="organizers[<?= $index ?>][photo_crop]" value="<?= htmlspecialchars($organizer['photo_crop'] ?? '') ?>">
                <small data-photo-status role="status"></small>
            </div>
        </div>
        <button type="button" class="site-button" data-remove-organizer>Remove organizer</button>
    </fieldset>
    <?php
};
$title = 'About page // Admin';
require __DIR__ . '/partials/common.php';
?>
<body class="settings-page">
<?php require __DIR__ . '/partials/sidebar.php'; ?>
<main class="container settings-admin">
    <nav class="settings-nav" aria-label="Admin navigation">
        <a href="settings.php">&larr; Website settings</a>
        <a href="../about.php">View About page &rarr;</a>
    </nav>
    <header><h1>About page</h1></header>
    <?php if ($saved): ?><p class="settings-feedback" role="status">About page updated.</p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="settings-feedback settings-error" role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <?php if ($content !== null): ?>
        <form method="post" class="settings-form">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
            <article class="settings-card">
                <h2>Page content</h2>
                <div class="settings-grid">
                    <?php foreach ($pageFields as $key => [$label, $limit]): ?>
                        <label <?= $key === 'description' ? 'class="about-full-field"' : '' ?>><?= htmlspecialchars($label) ?>
                            <?php if ($key === 'description'): ?>
                                <textarea name="description" rows="5" maxlength="<?= $limit ?>" required><?= htmlspecialchars($content[$key]) ?></textarea>
                            <?php else: ?>
                                <input name="<?= $key ?>" maxlength="<?= $limit ?>" <?= $limit === 100 ? 'required' : 'type="url"' ?>
                                    value="<?= htmlspecialchars($content[$key]) ?>">
                            <?php endif; ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="settings-hint">Leave a link blank to hide it.</p>
            </article>
            <article class="settings-card">
                <h2>Organizers</h2>
                <p class="settings-hint">Upload a photo to crop it, or use a photo URL or an existing images/ path.</p>
                <div id="about-organizers">
                    <?php foreach ($content['organizers'] as $index => $organizer) $renderOrganizer((string) $index, $organizer); ?>
                </div>
                <template id="about-organizer-template"><?php $renderOrganizer('__index__', []); ?></template>
                <button type="button" id="about-add-organizer" class="site-button">Add organizer</button>
            </article>
            <button type="submit" class="site-button">Save About page</button>
        </form>
        <dialog id="about-photo-dialog" class="about-photo-dialog" aria-labelledby="about-photo-title" aria-describedby="about-photo-hint">
            <div class="about-photo-header">
                <h2 id="about-photo-title">Crop organizer photo</h2>
                <p id="about-photo-hint">Drag the photo to center the person in the square.</p>
            </div>
            <div class="about-photo-workspace">
                <canvas width="400" height="400" aria-label="Square photo crop preview"></canvas>
                <div class="about-photo-controls">
                    <label>Zoom <input type="range" name="zoom" min="1" max="4" step=".01" value="1"></label>
                    <label>Horizontal position <input type="range" name="horizontal" min="0" max="100" step=".1" value="50"></label>
                    <label>Vertical position <input type="range" name="vertical" min="0" max="100" step=".1" value="50"></label>
                </div>
            </div>
            <div class="about-photo-actions">
                <button type="button" data-crop-cancel class="site-button about-photo-cancel">Cancel</button>
                <button type="button" data-crop-apply class="site-button">Use crop</button>
            </div>
        </dialog>
        <script src="../assets/js/about-photo-crop.js?v=<?= substr(hash_file('sha256', dirname(__DIR__) . '/assets/js/about-photo-crop.js'), 0, 12) ?>" defer></script>
        <script>
            const organizers = document.getElementById('about-organizers');
            const template = document.getElementById('about-organizer-template');
            const add = document.getElementById('about-add-organizer');
            const limit = <?= $organizerLimit ?>;
            let nextIndex = organizers.children.length;
            add.disabled = organizers.children.length >= limit;

            add.addEventListener('click', () => {
                if (organizers.children.length >= limit) return;
                const row = template.content.cloneNode(true);
                const inputs = row.querySelectorAll('[name]');
                for (const input of inputs) input.name = input.name.replace('__index__', String(nextIndex));
                nextIndex += 1;
                organizers.append(row);
                add.disabled = organizers.children.length >= limit;
                inputs[0].focus();
            });
            organizers.addEventListener('click', event => {
                const remove = event.target.closest('[data-remove-organizer]');
                if (!remove) return;
                remove.closest('[data-organizer]').remove();
                add.disabled = false;
                add.focus();
            });
        </script>
    <?php endif; ?>
</main>
</body>
</html>
