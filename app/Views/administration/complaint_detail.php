<?php
/** administration/complaint_detail.php — intake detail + permitted actions (A-03..A-07). */
/** @var array<string,mixed> $record */
$status = (string) $record['status'];
?>
<nav class="breadcrumb"><a href="<?= e(url('admin/complaints')) ?>"><?= e(t('admin.complaints.title')) ?></a> <span>/</span> <span class="mono"><?= e((string) $record['reference']) ?></span></nav>
<div class="flex between">
  <h1 class="mono"><?= e((string) $record['reference']) ?></h1>
  <span class="flex">
    <span class="chip <?= e(st_chip($status)) ?>"><?= e(st_label($status)) ?></span>
    <span class="chip chip-muted"><?= e($record['is_anonymous'] ? t('admin.table.anonymous') : t('admin.table.identified')) ?></span>
  </span>
</div>

<div class="grid grid-2 mt-4">
  <div class="card">
    <div class="card-head"><h2><?= e(t('admin.detail.record')) ?></h2></div>
    <div class="card-body">
      <dl class="kv">
        <dt><?= e(t('admin.table.cat')) ?></dt><dd><?= e(loc((string) $record['category_ar'], (string) $record['category_fr'])) ?></dd>
        <dt><?= e(t('complaint.type')) ?></dt><dd><?= e($record['type_code'] === 'COMPLAINT' ? t('complaint.type.complaint') : ($record['type_code'] === 'ADDITIONAL_CONCERN' ? t('complaint.type.additional') : t('complaint.type.repeated'))) ?></dd>
        <dt><?= e(t('complaint.contact_name')) ?></dt><dd><?= e($record['contact_full_name'] ?? ($record['is_anonymous'] ? t('admin.table.anonymous') : '—')) ?></dd>
        <dt><?= e(t('complaint.contact_phone')) ?></dt><dd><?= e($record['contact_phone'] ?? '—') ?></dd>
        <dt><?= e(t('complaint.contact_email')) ?></dt><dd><?= e($record['contact_email'] ?? '—') ?></dd>
        <dt><?= e(t('admin.table.location')) ?></dt><dd><?= e(($record['commune_ar'] ?? null) !== null ? loc((string) $record['commune_ar'], (string) $record['commune_fr']) : '—') ?><?= ($record['incident_location'] ?? null) !== null ? ' · ' . e((string) $record['incident_location']) : '' ?></dd>
        <dt><?= e(t('complaint.date')) ?></dt><dd><?= e($record['occurred_on'] ?? '—') ?></dd>
        <dt><?= e(t('complaint.description')) ?></dt><dd><?= nl2br(e((string) $record['description'])) ?></dd>
      </dl>
    </div>
  </div>
  <div class="card">
    <div class="card-head"><h2><?= e(t('admin.detail.attachments')) ?></h2></div>
    <div class="card-body">
      <?php if ($record['attachments'] === []): ?><p class="muted small">—</p><?php endif; ?>
      <?php foreach ($record['attachments'] as $a): ?>
      <div class="file-item">
        <span><?= icon('file') ?></span><span><?= e((string) $a['original_name']) ?></span>
        <span class="muted xsmall" style="margin-inline-start:auto"><?= e(number_format(((int) $a['size_bytes']) / 1048576, 2)) ?> MB · <?= e((string) $a['mime']) ?></span>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('attachment') . '&id=' . (int) $a['id']) ?>"><?= e(t('c.view')) ?></a>
      </div>
      <?php endforeach; ?>
      <p class="hint mt-2">ATT-08 gateway — no filesystem paths exposed</p>
    </div>
  </div>
</div>

<div class="card mt-4">
  <div class="card-head"><h2><?= e(t('c.actions')) ?></h2></div>
  <div class="card-body">
    <div class="flex">
      <?php if ($status === 'SUBMITTED'): ?>
      <form method="post" action=""> <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e((string) $record['id']) ?>">
        <input type="hidden" name="action" value="receive">
        <button class="btn btn-primary" type="submit"><?= e(t('admin.detail.receive')) ?></button>
      </form>
      <?php endif; ?>
      <?php if (in_array($status, ['SUBMITTED', 'RECEIVED', 'NEEDS_INFORMATION'], true)): ?>
      <form method="post" action=""> <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e((string) $record['id']) ?>">
        <input type="hidden" name="action" value="start_review">
        <button class="btn btn-accent" type="submit"><?= e(t('admin.detail.start_review')) ?></button>
      </form>
      <?php endif; ?>
      <a class="btn btn-ghost" href="<?= e(url('med/review') . '&id=' . (int) $record['id']) ?>" style="margin-inline-start:auto"><?= e(t('med.review.title')) ?> →</a>
    </div>
    <form class="mt-4" method="post" action=""> <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= e((string) $record['id']) ?>">
      <input type="hidden" name="action" value="save_note">
      <div class="field">
        <label for="note"><?= e(t('admin.detail.notes')) ?></label>
        <textarea class="input" id="note" name="note" placeholder="<?= e(t('admin.detail.note_placeholder')) ?>"><?= e((string) ($record['internal_notes'] ?? '')) ?></textarea>
        <button class="btn btn-ghost btn-sm mt-2" type="submit"><?= e(t('admin.detail.save_note')) ?></button>
      </div>
      <p class="hint">BR-06 — <?= e(t('c.internal')) ?></p>
    </form>
  </div>
</div>

<div class="grid grid-2 mt-4">
  <div class="card">
    <div class="card-head"><h2><?= e(t('admin.detail.history')) ?></h2></div>
    <div class="card-body">
      <ul class="timeline">
        <?php foreach ($record['history'] as $h): ?>
        <li>
          <span class="when"><?= e((string) $h['created_at']) ?></span> ·
          <span class="chip <?= e(st_chip((string) $h['to_status'])) ?>"><?= e(st_label((string) $h['to_status'])) ?></span>
          <?php if ($h['note'] !== null): ?><span class="small muted"> — <?= e((string) $h['note']) ?></span><?php endif; ?>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
  <div class="card">
    <div class="card-head"><h2><?= e(t('track.replies')) ?></h2></div>
    <div class="card-body">
      <div class="msg-thread">
        <?php foreach ($record['responses'] as $resp): ?>
        <div class="msg <?= ((int) $resp['is_official']) === 1 ? 'msg--official' : 'msg--citizen' ?>">
          <div class="msg-head">
            <strong><?= e($resp['author_name'] ?? t('c.actor.citizen')) ?></strong>
            <span class="chip chip-muted"><?= e($resp['visibility'] === 'INTERNAL' ? t('c.internal') : t('c.public')) ?></span>
            <span class="muted"><?= e((string) $resp['created_at']) ?></span>
          </div>
          <div class="msg-body"><?= nl2br(e((string) $resp['body'])) ?></div>
        </div>
        <?php endforeach; ?>
        <?php if ($record['responses'] === []): ?><p class="muted small">—</p><?php endif; ?>
      </div>
      <?php foreach ($record['information_requests'] as $ir): ?>
      <div class="callout <?= e($ir['status'] === 'OPEN' ? 'warn' : '') ?> mt-4">
        <strong><?= e(st_label((string) $ir['status'])) ?></strong> — <?= nl2br(e((string) $ir['message'])) ?>
        <?php if ($ir['response_message'] !== null): ?><br><span class="small">→ <?= e((string) $ir['response_message']) ?></span><?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
