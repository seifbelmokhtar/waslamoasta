<?php
/** administration/receptions.php — reception request queue (A-04, Table 15). */
/** @var array $rows */
?>
<div class="flex between">
  <h1><?= e(t('admin.receptions.title')) ?></h1>
  <span class="muted small"><?= e(t('c.results')) ?>: <?= e((string) count($rows)) ?></span>
</div>

<div class="table-wrap mt-4">
  <table class="data">
    <thead><tr>
      <th><?= e(t('admin.table.ref')) ?></th><th><?= e(t('admin.table.requester')) ?></th><th><?= e(t('recep.subject')) ?></th>
      <th><?= e(t('recep.description')) ?></th><th><?= e(t('recep.link_complaint')) ?></th>
      <th><?= e(t('recep.preferred')) ?></th><th><?= e(t('c.status')) ?></th><th><?= e(t('admin.table.actions')) ?></th>
    </tr></thead>
    <tbody>
      <?php if ($rows === []): ?>
      <tr><td colspan="8"><div class="empty-state"><div class="icon"><?= icon('database') ?></div><?= e(t('dash_c.empty')) ?></div></td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
      <tr>
        <td class="mono"><?= e($r['reference']) ?></td>
        <td><?= e($r['requester_email'] !== null ? (string) $r['requester_email'] : (string) $r['contact_full_name']) ?></td>
        <td><?= e((string) $r['subject']) ?></td>
        <td class="small"><?= nl2br(e((string) ($r['description'] ?? '—'))) ?></td>
        <td class="mono small"><?= e($r['linked_complaint_id'] !== null ? '#' . (string) $r['linked_complaint_id'] : '—') ?></td>
        <td><?= e($r['preferred_hint'] ?? '—') ?></td>
        <td><span class="chip <?= e(st_chip((string) $r['status'])) ?>"><?= e(st_label((string) $r['status'])) ?></span></td>
        <td><a class="btn btn-ghost btn-sm" href="<?= e(url('med/appointments')) ?>"><?= e(t('c.view')) ?></a></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<div class="callout warn mt-4">B3 — <?= e(t('recep.preferred')) ?>: <?= e(t('app.pending_note')) ?></div>
