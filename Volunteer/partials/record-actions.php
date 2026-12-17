<?php foreach (array_intersect($visibleRecordActions ?? ['edit', 'delete'], $volunteer['grants'][$feature]) as $recordAction): ?>
    <a class="teams-button <?= $recordAction === 'edit' ? 'teams-primary' : 'teams-danger' ?>" href="record.php?name=<?= urlencode($feature) ?>&amp;id=<?= $recordId ?>&amp;action=<?= $recordAction ?>"><?= ucfirst($recordAction) ?></a>
<?php endforeach; ?>
