<?php
/** citizen/complaint_detail.php — record detail with thread + history (C-10). */
/** @var array<string,mixed> $record @var array $thread @var array $history */
?>
<div class="container section">
  <nav class="breadcrumb"><a href="<?= e(url('dashboard')) ?>"><?= e(t('dash_c.my_records')) ?></a> <span>/</span> <span><?= e(t('c.title.detail')) ?></span></nav>
  <div class="flex between">
    <h1 class="mono"><?= e((string) $record['reference']) ?></h1>
    <span class="chip <?= e(st_chip((string) $record['status'])) ?>"><?= e(st_label((string) $record['status'])) ?></span>
  </div>

  <div class="card"><div class="card-body">
    <dl class="kv">
      <dt><?= e(t('complaint.date')) ?></dt><dd><?= e($record['occurred_on'] ?? '—') ?></dd>
      <dt><?= e(t('admin.table.location')) ?></dt><dd><?= e($record['incident_location'] ?? '—') ?></dd>
      <dt><?= e(t('complaint.description')) ?></dt><dd><?= nl2br(e((string) $record['description'])) ?></dd>
    </dl>
  </div></div>

  <?php
  // ATT-08: attachments are served by the authenticated download gateway.
  $attachments = $record['attachments'] ?? [];
  if (!is_array($attachments)) { $attachments = []; }
  ?>
  <h2 class="mt-6"><?= e(t('c.attachments')) ?></h2>
  <?php if ($attachments !== []): ?>
  <div class="file-list">
    <?php foreach ($attachments as $a): ?>
    <div class="file-item">
      <a href="<?= e('?r=attachment&id=' . (int) ($a['id'] ?? 0)) ?>"><?= e($a['original_name'] ?? t('c.attachment')) ?></a>
      <?php if (isset($a['size_bytes'])): ?><span class="muted xsmall"><?= e((string) $a['size_bytes']) ?> B</span><?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <?php else: ?>
  <p class="muted small"><?= e(t('c.attachments.empty')) ?></p>
  <?php endif; ?>

  <h2 class="mt-6"><?= e(t('track.replies')) ?></h2>
  <div class="msg-thread">
    <?php foreach ($thread as $m): ?>
    <div class="msg <?= ((int) $m['is_official']) === 1 ? 'msg--official' : 'msg--citizen' ?>">
      <div class="msg-head">
        <strong><?= e(((int) $m['is_official']) === 1 ? t('med.response.title') : t('c.actor.citizen')) ?></strong>
        <span class="muted"><?= e((string) $m['created_at']) ?></span>
      </div>
      <div class="msg-body"><?= nl2br(e((string) $m['body'])) ?></div>
    </div>
    <?php endforeach; ?>
    <?php if ($thread === []): ?><p class="muted small">—</p><?php endif; ?>
  </div>

  <form class="mt-4" method="post" action="<?= e(url('complaint/reply')) ?>" enctype="multipart/form-data" data-validate>
    <?= csrf_field() ?>
    <input type="hidden" name="complaint_id" value="<?= e((string) $record['id']) ?>" data-validate>
    <div class="field">
      <label for="reply"><?= e(t('c.explanation')) ?></label>
      <textarea class="input" id="reply" name="reply" required></textarea>
    </div>
    <div class="flex">
      <label class="upload-zone" data-upload-zone style="padding:var(--sp-3) var(--sp-4)">
        <input type="file" name="attachments[]" multiple hidden>
        <?= e(t('c.add_attachment')) ?>
      </label>
      <button class="btn btn-primary ms-auto" type="submit" data-prevent-double><?= e(t('c.save')) ?></button>
    </div>
    <div class="file-list"></div>
  </form>

  <h2 class="mt-6"><?= e(t('track.history')) ?></h2>
  <ul class="timeline">
    <?php foreach ($history as $h): ?>
    <li>
      <span class="when"><?= e((string) $h['created_at']) ?></span> ·
      <span class="chip <?= e(st_chip((string) $h['to_status'])) ?>"><?= e(st_label((string) $h['to_status'])) ?></span>
      <?php if ($h['note'] !== null): ?><span class="small muted"> — <?= e((string) $h['note']) ?></span><?php endif; ?>
    </li>
    <?php endforeach; ?>
  </ul>
</div>
