<?php
/** technical/backup.php — backup trigger + download (T-06, SEC-15). */
/** @var string|null $latest @var int $size */
?>
<h1><?= e(t('tech.backup.title')) ?></h1>
<p class="muted"><?= e(t('tech.backup.lead')) ?></p>

<div class="card mt-4"><div class="card-body">
  <form method="post" action="" class="flex" data-validate> <?= csrf_field() ?>
    <button class="btn btn-primary" type="submit" name="action" value="create"><?= e(t('tech.backup.create')) ?></button>
  </form>
  <?php if ($latest !== null): ?>
  <form method="post" action="" class="flex mt-4" data-validate> <?= csrf_field() ?>
    <button class="btn btn-ghost" type="submit" name="action" value="download"><?= e(t('tech.backup.download')) ?></button>
  </form>
  <div class="console mt-4"><span class="c-green"><?= icon('check-circle') ?></span> last backup: <span class="c-gold"><?= e($latest) ?></span> (<?= e((string) $size) ?> bytes)</div>
  <?php else: ?>
  <div class="console mt-4"><span class="c-gold">—</span> (<?= e(t('c.install_pending')) ?>)</div>
  <?php endif; ?>
  <p class="hint mt-2"><?= e(t('tech.backup.restore_doc')) ?></p>
</div></div>
