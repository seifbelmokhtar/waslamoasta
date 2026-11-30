<?php
/** mediateur/appointments.php — appointment decisions (M-06, BR-11, B3 pending). */
/** @var array $rows */
?>
<h1><?= e(t('med.appointments.title')) ?></h1>
<?php if ($rows === []): ?>
<div class="card mt-4"><div class="card-body"><div class="empty-state"><div class="icon"><?= icon('calendar') ?></div><?= e(t('dash_c.empty')) ?></div></div></div>
<?php endif; ?>
<?php foreach ($rows as $r): ?>
<?php
$requestStatus = (string) $r['request_status'];
$appointmentStatus = $r['appointment_status'] ?? null;
$canPropose = in_array($requestStatus, ['SUBMITTED', 'UNDER_REVIEW', 'ACCEPTED', 'PROPOSED_ALTERNATIVE'], true);
$canConfirm = $canPropose && in_array($appointmentStatus, ['PROPOSED', 'RESCHEDULED'], true);
$canComplete = in_array($requestStatus, ['CONFIRMED', 'SCHEDULED'], true) && $appointmentStatus === 'CONFIRMED';
$canCancel = in_array($requestStatus, ['SUBMITTED', 'UNDER_REVIEW', 'ACCEPTED', 'PROPOSED_ALTERNATIVE', 'SCHEDULED', 'CONFIRMED'], true);
?>
<div class="card mt-4">
  <div class="card-head">
    <strong class="mono"><?= e($r['reference']) ?></strong>
    <span class="chip <?= e(st_chip($requestStatus)) ?>"><?= e(st_label($requestStatus)) ?></span>
    <?php if ($r['appointment_id'] !== null): ?>
    <span class="chip chip-muted"><?= e($appointmentStatus !== null ? st_label((string) $appointmentStatus) : '—') ?></span>
    <?php endif; ?>
  </div>
  <div class="card-body">
    <dl class="kv mb-4">
      <dt><?= e(t('admin.table.requester')) ?></dt><dd><?= e((string) $r['contact_full_name']) ?></dd>
      <dt><?= e(t('recep.subject')) ?></dt><dd><?= e((string) $r['subject']) ?></dd>
      <dt><?= e(t('recep.preferred')) ?></dt><dd><?= e($r['preferred_hint'] ?? '—') ?></dd>
      <?php if ($r['scheduled_at'] !== null): ?>
      <dt><?= e(t('med.appointments.datetime')) ?></dt><dd><?= e((string) $r['scheduled_at']) ?><?= e($r['location'] !== null ? ' · ' . ((string) $r['location']) : '') ?></dd>
      <?php endif; ?>
    </dl>
    <?php if ($canPropose): ?>
    <form method="post" action="" data-validate> <?= csrf_field() ?>
      <input type="hidden" name="request_id" value="<?= e((string) $r['id']) ?>">
      <div class="grid grid-3">
        <div class="field"><label for="med-appt-scheduled-<?= (int) $r['id'] ?>"><?= e(t('med.appointments.datetime')) ?></label><input class="input" id="med-appt-scheduled-<?= (int) $r['id'] ?>" type="datetime-local" name="scheduled_at" required></div>
        <div class="field"><label for="med-appt-location-<?= (int) $r['id'] ?>"><?= e(t('med.appointments.location')) ?></label><input class="input" id="med-appt-location-<?= (int) $r['id'] ?>" type="text" name="location"></div>
        <div class="field"><label>&nbsp;</label><div class="flex">
          <button class="btn btn-primary" type="submit" name="action" value="propose"><?= e(t('med.appointments.schedule')) ?></button>
        </div></div>
      </div>
    </form>
    <?php endif; ?>
    <?php if ($canConfirm || $canComplete || $canCancel): ?>
    <form method="post" action="" class="flex mt-4" data-validate> <?= csrf_field() ?>
      <input type="hidden" name="request_id" value="<?= e((string) $r['id']) ?>">
      <input type="hidden" name="appointment_id" value="<?= e((string) ($r['appointment_id'] ?? '')) ?>">
      <?php if ($canConfirm): ?>
      <button class="btn btn-accent" type="submit" name="action" value="confirm"><?= e(t('med.appointments.confirm')) ?></button>
      <?php endif; ?>
      <?php if ($canComplete): ?>
      <button class="btn btn-ghost" type="submit" name="action" value="complete"><?= e(t('med.appointments.complete')) ?></button>
      <?php endif; ?>
      <?php if ($canCancel): ?>
      <label class="sr-only" for="med-note-<?= (int) $r['id'] ?>"><?= e(t('c.notes')) ?></label>
      <input class="input input-narrow" id="med-note-<?= (int) $r['id'] ?>" type="text" name="note" placeholder="<?= e(t('c.notes')) ?>">
      <button class="btn btn-danger" type="submit" name="action" value="cancel"><?= e(t('med.appointments.cancel')) ?></button>
      <?php endif; ?>
    </form>
    <?php endif; ?>
    <p class="hint mt-2">BR-11 — <?= e(t('c.install_pending')) ?> · B3: <?= e(t('app.pending_note')) ?></p>
  </div>
</div>
<?php endforeach; ?>
