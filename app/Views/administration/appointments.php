<?php
/**
 * administration/appointments.php — intake appointment board (DIG-06).
 * Three sections: reception requests, appointments and bookable slots.
 * All prepared lookups happen here because services are out of scope.
 */
/** @var array $requests @var array $appointments @var array $slots */
$requests = $requests ?? [];
$appointments = $appointments ?? [];
$slots = $slots ?? [];

/** @return array<int,array> */
$fetch = static function (string $sql, array $params): array {
    try {
        return \App\Core\Database::all($sql, $params);
    } catch (\Throwable) {
        return [];
    }
};

$apptByRequest = [];
foreach ($appointments as $a) {
    $apptByRequest[(int) ($a['reception_request_id'] ?? 0)][] = $a;
}
$latestAppt = static function (int $requestId) use ($apptByRequest): ?array {
    $best = null;
    foreach ($apptByRequest[$requestId] ?? [] as $a) {
        if ($best === null || (int) ($a['id'] ?? 0) > (int) ($best['id'] ?? 0)) {
            $best = $a;
        }
    }
    return $best;
};
$activeAppt = static function (int $requestId) use ($apptByRequest): ?array {
    $best = null;
    foreach ($apptByRequest[$requestId] ?? [] as $a) {
        if (!in_array((string) ($a['status'] ?? ''), ['PROPOSED', 'RESCHEDULED'], true)) {
            continue;
        }
        if ($best === null || (int) ($a['id'] ?? 0) > (int) ($best['id'] ?? 0)) {
            $best = $a;
        }
    }
    return $best;
};
$docTitle = static function (string $type): string {
    return t([
        'complaint_receipt'        => 'documents.type.complaint_receipt',
        'reception_receipt'        => 'documents.type.reception_receipt',
        'appointment_confirmation' => 'documents.type.appointment_confirmation',
    ][$type] ?? 'documents.type.unknown');
};
?>
<div class="container-fluid section">
  <div class="page-heading between">
    <div>
      <h1><?= e(t('admin.appointments.title')) ?></h1>
      <p class="muted"><?= e(t('admin.appointments.lead')) ?></p>
    </div>
    <div class="board-stats">
      <span class="stat"><span class="label"><?= e(t('admin.appointments.section.requests')) ?></span><span class="value"><?= e((string) count($requests)) ?></span></span>
      <span class="stat"><span class="label"><?= e(t('admin.appointments.section.appointments')) ?></span><span class="value"><?= e((string) count($appointments)) ?></span></span>
      <span class="stat"><span class="label"><?= e(t('admin.appointments.section.slots')) ?></span><span class="value"><?= e((string) count($slots)) ?></span></span>
    </div>
  </div>

  <?php /* ── 1. Requests ─────────────────────────────────────────────── */ ?>
  <section class="board-section" aria-labelledby="appt-requests">
    <h2 id="appt-requests"><?= e(t('admin.appointments.section.requests')) ?></h2>
    <?php if ($requests === []): ?>
    <div class="card"><div class="card-body"><div class="empty-state"><div class="icon" aria-hidden="true"><?= icon('database') ?></div><?= e(t('admin.appointments.empty.requests')) ?></div></div></div>
    <?php endif; ?>
    <?php foreach ($requests as $r): ?>
    <?php
    $rid = (int) ($r['id'] ?? 0);
    $rstatus = (string) ($r['status'] ?? 'SUBMITTED');
    $linked = (int) ($r['linked_complaint_id'] ?? 0);
    $appt = $latestAppt($rid);
    $pending = $activeAppt($rid);

    $canPropose = in_array($rstatus, ['SUBMITTED', 'UNDER_REVIEW', 'ACCEPTED', 'PROPOSED_ALTERNATIVE'], true);
    $canReschedule = in_array($rstatus, ['SCHEDULED', 'CONFIRMED'], true) && $appt !== null;
    $canConfirm = $pending !== null;
    $canComplete = $rstatus === 'CONFIRMED' && $appt !== null && ($appt['status'] ?? '') === 'CONFIRMED';
    $canReject = in_array($rstatus, ['SUBMITTED', 'UNDER_REVIEW', 'ACCEPTED', 'PROPOSED_ALTERNATIVE'], true);
    $canCancel = in_array($rstatus, ['SUBMITTED', 'UNDER_REVIEW', 'ACCEPTED', 'PROPOSED_ALTERNATIVE', 'SCHEDULED', 'CONFIRMED'], true);

    $docs = $fetch(
        'SELECT id, document_ref, document_type, version, issued_at FROM issued_documents
         WHERE entity_type = ? AND entity_id = ? AND revoked_at IS NULL ORDER BY issued_at DESC',
        ['reception_request', $rid]
    );
    $linkedDocs = $linked > 0 ? $fetch(
        'SELECT id, document_ref, document_type, version, issued_at FROM issued_documents
         WHERE entity_type = ? AND entity_id = ? AND revoked_at IS NULL ORDER BY issued_at DESC',
        ['complaint', $linked]
    ) : [];
    $voices = $linked > 0 ? $fetch(
        'SELECT v.id, v.original_name, v.duration_seconds, v.created_at, a.id AS attachment_id
         FROM voice_recordings v JOIN attachments a ON a.id = v.attachment_id
         WHERE v.entity_type = ? AND v.entity_id = ? AND v.deleted_at IS NULL AND a.deleted_at IS NULL
         ORDER BY v.created_at DESC',
        ['complaint', $linked]
    ) : [];
    ?>
    <article class="card appt-card">
      <div class="card-head between">
        <strong class="mono"><?= e((string) ($r['reference'] ?? '')) ?></strong>
        <span class="chip <?= e(st_chip($rstatus)) ?>"><?= e(st_label($rstatus)) ?></span>
        <?php if ($appt !== null): ?>
        <span class="chip chip-muted"><?= e(st_label((string) ($appt['status'] ?? ''))) ?></span>
        <?php endif; ?>
      </div>
      <div class="card-body">
        <dl class="kv">
          <dt><?= e(t('admin.table.requester')) ?></dt><dd><?= e((string) ($r['requester_name'] ?? $r['contact_full_name'] ?? '')) ?></dd>
          <dt><?= e(t('recep.subject')) ?></dt><dd><?= e((string) ($r['subject'] ?? '')) ?></dd>
          <dt><?= e(t('recep.description')) ?></dt><dd><?= e((string) ($r['description'] ?? '—')) ?></dd>
          <dt><?= e(t('recep.preferred')) ?></dt><dd><?= e((string) ($r['preferred_hint'] ?? '—')) ?></dd>
          <?php if ($appt !== null): ?>
          <dt><?= e(t('med.appointments.datetime')) ?></dt><dd><?= e((string) ($appt['scheduled_at'] ?? '')) ?> <?= e($appt['location'] !== null && $appt['location'] !== '' ? '· ' . (string) $appt['location'] : '') ?></dd>
          <?php endif; ?>
          <?php if ($linked > 0): ?>
          <dt><?= e(t('admin.appointments.linked_complaint')) ?></dt><dd class="mono"><?= e((string) $linked) ?></dd>
          <?php endif; ?>
          <?php if (!empty($r['decision_note'])): ?>
          <dt><?= e(t('admin.appointments.decision_note')) ?></dt><dd><?= e((string) $r['decision_note']) ?></dd>
          <?php endif; ?>
        </dl>

        <?php if ($docs !== [] || $linkedDocs !== []): ?>
        <div class="board-attach">
          <strong class="small"><?= e(t('admin.appointments.linked_docs')) ?></strong>
          <ul class="doc-pills">
            <?php foreach (array_merge($docs, $linkedDocs) as $d): ?>
            <li><span class="chip chip-st-received"><?= e($docTitle((string) ($d['document_type'] ?? ''))) ?></span>
              <span class="mono xsmall"><?= e((string) ($d['document_ref'] ?? '')) ?></span>
              <span class="muted xsmall">v<?= e((string) ($d['version'] ?? '1')) ?></span></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <?php endif; ?>

        <?php if ($voices !== []): ?>
        <div class="board-attach">
          <strong class="small"><?= e(t('admin.appointments.voice')) ?></strong>
          <?php foreach ($voices as $v): ?>
          <div class="voice-note">
            <audio controls preload="none" src="<?= e(url('attachment') . '&id=' . (int) ($v['attachment_id'] ?? 0)) ?>"></audio>
            <span class="muted xsmall"><?= e((string) ($v['original_name'] ?? '')) ?> · <?= e((string) ($v['created_at'] ?? '')) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if ($canPropose || $canReschedule): ?>
        <form method="post" action="<?= e(url('admin/appointments')) ?>" class="board-form mt-4" data-prevent-double data-validate>
          <?= csrf_field() ?>
          <input type="hidden" name="request_id" value="<?= e((string) $rid) ?>" data-validate>
          <div class="grid grid-3">
            <div class="field mb-0"><label for="appt-scheduled-<?= (int) $rid ?>"><?= e(t('med.appointments.datetime')) ?></label><input class="input" id="appt-scheduled-<?= (int) $rid ?>" type="datetime-local" name="scheduled_at" required></div>
            <div class="field mb-0"><label for="appt-location-<?= (int) $rid ?>"><?= e(t('med.appointments.location')) ?></label><input class="input" id="appt-location-<?= (int) $rid ?>" type="text" name="location"></div>
            <div class="field mb-0"><label>&nbsp;</label><div class="flex">
              <?php if ($canPropose): ?>
              <button class="btn btn-primary btn-sm" type="submit" name="action" value="propose" data-prevent-double><?= e(t('med.appointments.schedule')) ?></button>
              <?php endif; ?>
              <?php if ($canReschedule): ?>
              <button class="btn btn-ghost btn-sm" type="submit" name="action" value="reschedule" data-prevent-double><?= e(t('admin.appointments.action.reschedule')) ?></button>
              <?php endif; ?>
            </div></div>
          </div>
        </form>
        <?php endif; ?>

        <?php if ($canConfirm || $canComplete || $canReject || $canCancel): ?>
        <form method="post" action="<?= e(url('admin/appointments')) ?>" class="board-form board-form--inline mt-4 flex" data-prevent-double data-validate>
          <?= csrf_field() ?>
          <input type="hidden" name="request_id" value="<?= e((string) $rid) ?>" data-validate>
          <input type="hidden" name="appointment_id" value="<?= e($appt !== null ? (string) ($appt['id'] ?? '') : '') ?>">
          <?php if ($canConfirm): ?>
          <button class="btn btn-accent btn-sm" type="submit" name="action" value="confirm" data-prevent-double><?= e(t('med.appointments.confirm')) ?></button>
          <?php endif; ?>
          <?php if ($canComplete): ?>
          <button class="btn btn-ghost btn-sm" type="submit" name="action" value="complete" data-prevent-double><?= e(t('med.appointments.complete')) ?></button>
          <?php endif; ?>
          <?php if ($canReject): ?>
          <label class="sr-only" for="appt-reason-<?= (int) $rid ?>"><?= e(t('admin.appointments.reason')) ?></label>
          <input class="input input-medium" id="appt-reason-<?= (int) $rid ?>" type="text" name="note" placeholder="<?= e(t('admin.appointments.reason')) ?>" maxlength="500" data-required-for="reject">
          <button class="btn btn-danger btn-sm" type="submit" name="action" value="reject" data-prevent-double><?= e(t('admin.appointments.action.reject')) ?></button>
          <?php endif; ?>
          <?php if ($canCancel): ?>
          <label class="sr-only" for="appt-note-<?= (int) $rid ?>"><?= e(t('c.notes')) ?></label>
          <input class="input input-narrow" id="appt-note-<?= (int) $rid ?>" type="text" name="note" placeholder="<?= e(t('c.notes')) ?>" maxlength="500">
          <button class="btn btn-ghost btn-sm" type="submit" name="action" value="cancel" data-prevent-double><?= e(t('med.appointments.cancel')) ?></button>
          <?php endif; ?>
        </form>
        <?php endif; ?>
      </div>
    </article>
    <?php endforeach; ?>
  </section>

  <?php /* ── 2. Appointments ─────────────────────────────────────────── */ ?>
  <section class="board-section" aria-labelledby="appt-list">
    <h2 id="appt-list"><?= e(t('admin.appointments.section.appointments')) ?></h2>
    <div class="table-wrap">
      <table class="data">
        <thead>
          <tr>
            <th><?= e(t('admin.table.ref')) ?></th>
            <th><?= e(t('admin.table.requester')) ?></th>
            <th><?= e(t('med.appointments.datetime')) ?></th>
            <th><?= e(t('med.appointments.location')) ?></th>
            <th><?= e(t('admin.table.status')) ?></th>
            <th><?= e(t('admin.table.actions')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($appointments as $a): ?>
          <?php
          $aid = (int) ($a['id'] ?? 0);
          $aRequest = (int) ($a['reception_request_id'] ?? 0);
          $astatus = (string) ($a['status'] ?? 'PROPOSED');
          ?>
          <tr>
            <td class="mono"><?= e((string) ($a['request_ref'] ?? '')) ?></td>
            <td><?= e((string) ($a['subject'] ?? '')) ?></td>
            <td><?= e((string) ($a['scheduled_at'] ?? '')) ?></td>
            <td><?= e((string) ($a['location'] ?? '—')) ?></td>
            <td><span class="chip <?= e(st_chip($astatus)) ?>"><?= e(st_label($astatus)) ?></span></td>
            <td>
              <?php if (in_array($astatus, ['PROPOSED', 'RESCHEDULED'], true)): ?>
              <form method="post" action="<?= e(url('admin/appointments')) ?>" class="flex" data-prevent-double>
                <?= csrf_field() ?>
                <input type="hidden" name="request_id" value="<?= e((string) $aRequest) ?>">
                <input type="hidden" name="appointment_id" value="<?= e((string) $aid) ?>">
                <button class="btn btn-accent btn-sm" type="submit" name="action" value="confirm" data-prevent-double><?= e(t('med.appointments.confirm')) ?></button>
              </form>
              <?php elseif ($astatus === 'CONFIRMED'): ?>
              <form method="post" action="<?= e(url('admin/appointments')) ?>" class="flex" data-prevent-double>
                <?= csrf_field() ?>
                <input type="hidden" name="request_id" value="<?= e((string) $aRequest) ?>">
                <input type="hidden" name="appointment_id" value="<?= e((string) $aid) ?>">
                <button class="btn btn-ghost btn-sm" type="submit" name="action" value="complete" data-prevent-double><?= e(t('med.appointments.complete')) ?></button>
              </form>
              <?php else: ?>
              <span class="muted small">—</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if ($appointments === []): ?>
          <tr><td colspan="6"><div class="empty-state"><?= e(t('admin.appointments.empty.appointments')) ?></div></td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <?php /* ── 3. Slots ────────────────────────────────────────────────── */ ?>
  <section class="board-section" aria-labelledby="appt-slots">
    <h2 id="appt-slots"><?= e(t('admin.appointments.section.slots')) ?></h2>
    <div class="slot-layout">
      <div class="card">
        <div class="card-head"><h3><?= e(t('admin.appointments.slot.new')) ?></h3></div>
        <div class="card-body">
          <form method="post" action="<?= e(url('admin/appointments')) ?>" class="stack" data-prevent-double data-validate>
            <?= csrf_field() ?>
            <div class="field mb-0" data-validate><label for="slot-at"><?= e(t('med.appointments.datetime')) ?></label><input class="input" id="slot-at" type="datetime-local" name="slot_at" required></div>
            <div class="field mb-0"><label for="slot-location"><?= e(t('med.appointments.location')) ?></label><input class="input" id="slot-location" type="text" name="location"></div>
            <div class="field mb-0"><label for="slot-capacity"><?= e(t('admin.appointments.slot.capacity')) ?></label><input class="input" id="slot-capacity" type="number" name="capacity" min="1" max="50" value="1" required></div>
            <button class="btn btn-primary w-full" type="submit" name="action" value="create_slot" data-prevent-double><?= e(t('admin.appointments.action.create_slot')) ?></button>
          </form>
        </div>
      </div>
      <div class="slot-grid">
        <?php if ($slots === []): ?>
        <div class="card"><div class="card-body"><div class="empty-state"><?= e(t('admin.appointments.empty.slots')) ?></div></div></div>
        <?php endif; ?>
        <?php foreach ($slots as $s): ?>
        <article class="slot-card card">
          <strong><?= e((string) ($s['slot_at'] ?? '')) ?></strong>
          <p class="muted small mb-0"><?= e((string) ($s['location'] ?? '—')) ?></p>
          <div class="flex small muted">
            <span><?= e(t('admin.appointments.slot.capacity')) ?>: <?= e((string) ($s['capacity'] ?? '1')) ?></span>
            <span><?= e(t('admin.appointments.slot.booked')) ?>: <?= e((string) ($s['booked_count'] ?? '0')) ?></span>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
</div>
