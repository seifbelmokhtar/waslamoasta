<?php
/**
 * citizen/tracking_result.php — tracking result (TRK-07: public data only).
 * Rendered from the record resolved by TrackingService.
 */
/** @var array<string,mixed> $record */
$statusKey = (string) ($record['status'] ?? '');
$history = $record['history'] ?? [];
$replies = $record['replies'] ?? [];
?>
<div class="container section">
  <nav class="breadcrumb"><a href="<?= e(url('home')) ?>"><?= e(t('nav.home')) ?></a> <span>/</span> <span><?= e(t('track.title')) ?></span></nav>
  <div class="result-panel">
    <div class="panel-head">
      <strong><?= e(t('c.ref')) ?>: <?= e((string) ($record['reference'] ?? '')) ?></strong>
      <span class="chip <?= e(st_chip($statusKey)) ?>"><?= e(st_label($statusKey)) ?></span>
    </div>
    <div class="card-body">
      <dl class="kv">
        <dt><?= e(t('c.date')) ?></dt><dd><?= e((string) ($record['created_at'] ?? '')) ?></dd>
        <?php if (isset($record['category_ar'])): ?>
        <dt><?= e(t('admin.table.cat')) ?></dt><dd><?= e(loc((string) $record['category_ar'], (string) $record['category_fr'])) ?></dd>
        <?php endif; ?>
        <?php if (isset($record['commune_ar']) && $record['commune_ar'] !== null): ?>
        <dt><?= e(t('admin.table.location')) ?></dt><dd><?= e(loc((string) $record['commune_ar'], (string) $record['commune_fr'])) ?></dd>
        <?php endif; ?>
        <?php if (isset($record['administration_name'])): ?>
        <dt><?= e(t('admin.table.administration')) ?></dt><dd><?= e((string) $record['administration_name']) ?></dd>
        <?php endif; ?>
        <?php if (isset($record['subject'])): ?>
        <dt><?= e(t('recep.subject')) ?></dt><dd><?= e((string) $record['subject']) ?></dd>
        <?php endif; ?>
      </dl>

      <hr class="divider">
      <h3><?= e(t('track.history')) ?></h3>
      <ul class="timeline">
        <?php foreach ($history as $h): ?>
        <li>
          <span class="when"><?= e((string) ($h['created_at'] ?? '')) ?></span> ·
          <span class="chip <?= e(st_chip((string) ($h['to_status'] ?? ''))) ?>"><?= e(st_label((string) ($h['to_status'] ?? ''))) ?></span>
        </li>
        <?php endforeach; ?>
        <?php if ($history === []): ?><li class="muted small">—</li><?php endif; ?>
      </ul>

      <h3><?= e(t('track.replies')) ?></h3>
      <div class="msg-thread">
        <?php foreach ($replies as $reply): ?>
          <?php if (isset($reply['scheduled_at'])): ?>
          <?php /* Appointment row: date / location / status only — never a response body. */ ?>
          <div class="msg msg--official">
            <div class="msg-head">
              <strong><?= e(t('side.appointments')) ?></strong>
              <span class="muted"><?= e((string) $reply['scheduled_at']) ?></span>
              <?php if (isset($reply['status'])): ?>
              <span class="chip <?= e(st_chip((string) $reply['status'])) ?>"><?= e(st_label((string) $reply['status'])) ?></span>
              <?php endif; ?>
            </div>
            <div class="msg-body">
              <?php if (isset($reply['location']) && $reply['location'] !== null && $reply['location'] !== ''): ?>
              <p class="mb-0"><?= e((string) $reply['location']) ?></p>
              <?php else: ?>
              <p class="muted small mb-0"><?= e(t('c.none')) ?></p>
              <?php endif; ?>
            </div>
          </div>
          <?php else: ?>
          <div class="msg msg--official">
            <div class="msg-head"><strong><?= e(t('med.response.title')) ?></strong><span class="muted"><?= e((string) ($reply['created_at'] ?? '')) ?></span></div>
            <div class="msg-body"><?= nl2br(e((string) ($reply['body'] ?? ''))) ?></div>
          </div>
          <?php endif; ?>
        <?php endforeach; ?>
        <?php if ($replies === []): ?><p class="muted small">—</p><?php endif; ?>
      </div>
    </div>
  </div>
</div>
