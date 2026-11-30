<?php
/** mediateur/review_detail.php — review + decision interface (M-02..M-05). */
/** @var array<string,mixed> $record */
$status = (string) $record['status'];
$canAccept = in_array($status, ['RECEIVED', 'SUBMITTED', 'NEEDS_INFORMATION'], true);
$canClose = $status === 'RESPONSE_SENT';
$canRequestInfo = in_array($status, ['RECEIVED', 'UNDER_REVIEW'], true);
?>
<nav class="breadcrumb"><a href="<?= e(url('med')) ?>"><?= e(t('med.dash.title')) ?></a> <span>/</span> <span class="mono"><?= e((string) $record['reference']) ?></span></nav>
<div class="flex between">
  <h1 class="mono"><?= e((string) $record['reference']) ?></h1>
  <span class="flex">
    <span class="chip <?= e(st_chip((string) $record['status'])) ?>"><?= e(st_label((string) $record['status'])) ?></span>
    <span class="chip chip-muted"><?= e($record['is_anonymous'] ? t('admin.table.anonymous') : t('admin.table.identified')) ?></span>
  </span>
</div>

<div class="card mt-4">
  <div class="card-head"><h2><?= e(t('admin.detail.record')) ?></h2></div>
  <div class="card-body">
    <dl class="kv">
      <dt><?= e(t('admin.table.cat')) ?></dt><dd><?= e(loc((string) $record['category_ar'], (string) $record['category_fr'])) ?></dd>
      <dt><?= e(t('complaint.type')) ?></dt><dd><?= e($record['type_code'] === 'COMPLAINT' ? t('complaint.type.complaint') : ($record['type_code'] === 'ADDITIONAL_CONCERN' ? t('complaint.type.additional') : t('complaint.type.repeated'))) ?></dd>
      <dt><?= e(t('admin.table.location')) ?></dt><dd><?= e(($record['commune_ar'] ?? null) !== null ? loc((string) $record['commune_ar'], (string) $record['commune_fr']) : '—') ?></dd>
      <dt><?= e(t('complaint.location')) ?></dt><dd><?= e($record['incident_location'] ?? '—') ?></dd>
      <dt><?= e(t('complaint.date')) ?></dt><dd><?= e($record['occurred_on'] ?? '—') ?></dd>
      <?php if (($record['is_anonymous'] ?? 0) == 0): ?>
      <dt><?= e(t('complaint.contact_name')) ?></dt><dd><?= e($record['contact_full_name'] ?? ($record['citizen_user_id'] ?? '—')) ?></dd>
      <dt><?= e(t('complaint.contact_phone')) ?></dt><dd><?= e($record['contact_phone'] ?? '—') ?></dd>
      <dt><?= e(t('complaint.contact_email')) ?></dt><dd><?= e($record['contact_email'] ?? '—') ?></dd>
      <?php endif; ?>
      <?php if (($record['response_message'] ?? null) !== null && $record['response_message'] !== ''): ?>
      <dt><?= e(t('med.info.response')) ?></dt><dd><?= nl2br(e((string) $record['response_message'])) ?></dd>
      <?php endif; ?>
      <dt><?= e(t('complaint.description')) ?></dt><dd><?= nl2br(e((string) $record['description'])) ?></dd>
    </dl>
    <h3 class="mt-4"><?= e(t('admin.detail.attachments')) ?></h3>
    <?php foreach ($record['attachments'] as $a): ?>
    <div class="file-item">
      <span><?= icon('file') ?></span><span><?= e((string) $a['original_name']) ?></span>
      <span class="muted xsmall ms-auto"><?= e(number_format(((int) $a['size_bytes']) / 1048576, 2)) ?> MB</span>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('attachment') . '&id=' . (int) $a['id']) ?>"><?= e(t('c.view')) ?></a>
    </div>
    <?php endforeach; ?>
    <?php if ($record['attachments'] === []): ?><p class="muted small">—</p><?php endif; ?>
  </div>
</div>

<div class="card mt-4">
  <div class="card-head"><h2><?= e(t('med.review.decision')) ?></h2></div>
  <div class="card-body">
    <?php if ($canAccept): ?>
    <form method="post" action=""> <?= csrf_field() ?>
      <input type="hidden" name="complaint_id" value="<?= e((string) $record['id']) ?>">
      <input type="hidden" name="action" value="accept">
      <button class="btn btn-primary" type="submit"><?= e(t('med.review.accept')) ?></button>
    </form>
    <?php endif; ?>
    <form method="post" action="" class="mt-4" data-validate> <?= csrf_field() ?>
      <input type="hidden" name="complaint_id" value="<?= e((string) $record['id']) ?>">
      <input type="hidden" name="action" value="reject">
      <div class="field">
        <label for="reject"><?= e(t('med.review.reject_reason')) ?></label>
        <textarea class="input" id="reject" name="reject_reason" required></textarea>
      </div>
      <button class="btn btn-danger" type="submit"><?= e(t('med.review.reject')) ?></button>
    </form>
    <?php if ($canClose): ?>
    <form method="post" action="" class="mt-4"> <?= csrf_field() ?>
      <input type="hidden" name="complaint_id" value="<?= e((string) $record['id']) ?>">
      <input type="hidden" name="action" value="close">
      <button class="btn btn-ghost" type="submit"><?= e(t('st.CLOSED')) ?></button>
    </form>
    <?php endif; ?>
    <p class="hint mt-2">M-03/BR-06</p>
  </div>
</div>

<div class="grid grid-2 mt-4">
  <div class="card">
    <div class="card-head"><h2><?= e(t('med.response.title')) ?></h2></div>
    <div class="card-body">
      <form method="post" action="" data-validate> <?= csrf_field() ?>
        <input type="hidden" name="complaint_id" value="<?= e((string) $record['id']) ?>">
        <input type="hidden" name="action" value="respond">
        <div class="field">
          <label for="resp"><?= e(t('med.response.body')) ?></label>
          <textarea class="input" id="resp" name="body" required></textarea>
        </div>
        <div class="field">
          <label><?= e(t('med.response.visibility')) ?></label>
          <div class="radio-row">
            <label><input type="radio" name="visibility" value="CITIZEN" checked> <?= e(t('med.response.vis.citizen')) ?></label>
            <label><input type="radio" name="visibility" value="INTERNAL"> <?= e(t('med.response.vis.internal')) ?></label>
          </div>
        </div>
        <button class="btn btn-primary" type="submit"><?= e(t('med.response.send')) ?></button>
      </form>
    </div>
  </div>
  <div class="card">
    <div class="card-head"><h2><?= e(t('med.info.title')) ?></h2></div>
    <div class="card-body">
      <?php foreach ($record['information_requests'] as $ir): ?>
      <div class="callout <?= e($ir['status'] === 'OPEN' ? 'warn' : '') ?>">
        <strong><?= e(st_label((string) $ir['status'])) ?></strong> — <?= nl2br(e((string) $ir['message'])) ?>
        <?php if ($ir['status'] === 'OPEN'): ?>
        <form method="post" action="" class="flex mt-2" data-validate> <?= csrf_field() ?>
          <input type="hidden" name="complaint_id" value="<?= e((string) $record['id']) ?>">
          <input type="hidden" name="request_id" value="<?= e((string) $ir['id']) ?>">
          <input type="hidden" name="action" value="info_cancel">
          <input class="input input-medium" type="text" name="cancel_reason" placeholder="<?= e(t('med.info.cancel_reason')) ?>">
          <button class="btn btn-ghost btn-sm" type="submit"><?= e(t('med.info.cancel')) ?></button>
        </form>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
      <?php if ($canRequestInfo): ?>
      <form method="post" action="" data-validate> <?= csrf_field() ?>
        <input type="hidden" name="complaint_id" value="<?= e((string) $record['id']) ?>">
        <input type="hidden" name="action" value="info_request">
        <div class="field">
          <label for="info"><?= e(t('med.info.message')) ?></label>
          <textarea class="input" id="info" name="message" required></textarea>
        </div>
        <div class="field">
          <label for="dl"><?= e(t('med.info.deadline')) ?></label>
          <input class="input" id="dl" name="deadline" type="date">
        </div>
        <button class="btn btn-primary" type="submit"><?= e(t('med.info.create')) ?></button>
      </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="card mt-4">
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
    <h3 class="mt-4"><?= e(t('track.replies')) ?></h3>
    <div class="msg-thread">
      <?php foreach ($record['responses'] as $resp): ?>
      <div class="msg <?= e(((int) $resp['is_official']) === 1 ? 'msg--official' : 'msg--citizen') ?>">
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
  </div>
</div>
