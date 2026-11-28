<?php
/** technical/dashboard.php — technical console home (T-03..T-08 overview). */
/** @var bool $dbOk @var array $migrations @var string|null $backup @var int $accounts */
?>
<h1><?= e(t('tech.dash.title')) ?></h1>
<p class="muted"><?= e(t('tech.dash.lead')) ?></p>

<div class="grid grid-4">
  <div class="stat"><span class="label"><?= e(t('tech.dash.db')) ?></span><span class="value"><?= e($dbOk ? 'OK' : '✗') ?></span><span class="delta">utf8mb4</span></div>
  <div class="stat"><span class="label"><?= e(t('tech.dash.migrations')) ?></span><span class="value"><?= e((string) count($migrations)) ?></span><span class="delta"><?= e(implode(', ', array_column($migrations, 'version')) ?: '—') ?></span></div>
  <div class="stat"><span class="label"><?= e(t('side.accounts')) ?></span><span class="value"><?= e((string) $accounts) ?></span><span class="delta">users</span></div>
  <div class="stat stat--accent"><span class="label"><?= e(t('tech.backup.title')) ?></span><span class="value" style="font-size:1rem"><?= e($backup ?? '—') ?></span></div>
</div>

<div class="console mt-6" role="figure" aria-label="<?= e(t('tech.dash.up')) ?>">
<span class="c-gold">wasla@xampp</span>:<span class="c-green">~/app</span>$ status
<span class="<?= e($dbOk ? 'c-green' : 'c-red') ?>">database: <?= e($dbOk ? 'OK' : 'KO') ?></span>
<span class="c-green">migrations: <?= e((string) count($migrations)) ?></span>
</div>
