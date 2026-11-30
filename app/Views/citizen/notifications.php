<?php
/** citizen/notifications.php — account notifications (NTF-02/03): live rows. */
/** @var array $rows */
?>
<div class="container section">
  <h1><?= e(t('notif.title')) ?></h1>
  <div class="card">
    <?php if ($rows === []): ?>
    <div class="empty-state"><div class="icon"><?= icon('bell') ?></div><?= e(t('notif.empty')) ?></div>
    <?php endif; ?>
    <?php foreach ($rows as $r): ?>
    <?php
    $rawType = (string) ($r['type'] ?? '');
    $typeLabel = t('notif.type.' . $rawType);
    // Missing dictionary entry: fall back to the stored type, never a marker.
    if ($typeLabel === '⟦notif.type.' . $rawType . '⟧') {
        $typeLabel = $rawType !== '' ? $rawType : t('notif.title');
    }
    $payload = json_decode((string) ($r['payload'] ?? ''), true);
    if (!is_array($payload)) { $payload = []; }
    $complaintId = isset($payload['complaint_id']) ? (int) $payload['complaint_id'] : 0;
    ?>
    <div class="notif <?= e($r['read_at'] === null ? 'unread' : '') ?>">
      <span class="dot" aria-hidden="true"></span>
      <div class="flex between w-full">
        <div>
          <strong><?= e($typeLabel) ?></strong>
          <?php if (isset($payload['status'])): ?>
          <?php
          $statusLabel = st_label((string) $payload['status']);
          if ($statusLabel === '⟦st.' . $payload['status'] . '⟧') { $statusLabel = (string) $payload['status']; }
          ?>
          <p class="small muted mb-0"><?= e($statusLabel) ?></p>
          <?php endif; ?>
          <?php if (isset($payload['reference'])): ?>
          <p class="small muted mb-0 mono"><?= e(t('c.ref')) ?>: <?= e((string) $payload['reference']) ?></p>
          <?php elseif ($complaintId > 0): ?>
          <p class="small muted mb-0 mono"><?= e(t('c.ref')) ?> #<?= e((string) $complaintId) ?></p>
          <?php endif; ?>
          <?php if ($complaintId > 0): ?>
          <a class="small" href="<?= e(url('complaints/detail') . '&id=' . $complaintId) ?>"><?= e(t('c.view')) ?></a>
          <?php endif; ?>
        </div>
        <span class="muted xsmall"><?= e((string) ($r['created_at'] ?? '')) ?></span>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php if ($rows !== []): ?>
  <form class="flex end mt-4" method="post" action="" data-prevent-double data-validate> <?= csrf_field() ?>
    <button class="btn btn-ghost btn-sm" type="submit" data-prevent-double><?= e(t('notif.mark_read')) ?></button>
  </form>
  <?php endif; ?>
</div>
