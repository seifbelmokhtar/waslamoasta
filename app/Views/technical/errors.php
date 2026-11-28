<?php
/** technical/errors.php — error monitor (T-07, SEC-16): recent security events. */
/** @var array $rows */
?>
<h1><?= e(t('tech.errors.title')) ?></h1>
<p class="muted"><?= e(t('tech.errors.lead')) ?></p>

<?php if ($rows === []): ?>
<div class="card mt-4"><div class="card-body"><div class="empty-state">—</div></div></div>
<?php else: ?>
<div class="console mt-4" role="log">
<?php foreach ($rows as $r): ?>
[<?= e((string) $r['created_at']) ?>] <?= e((string) $r['severity']) ?>.<?= e((string) $r['event_type']) ?> ip=<?= e($r['ip'] ?? '—') ?>
<?php endforeach; ?>
</div>
<?php endif; ?>
<div class="callout mt-4">SEC-16 — <?= e(t('c.error.body')) ?> · file logs: storage/logs (web-denied)</div>
