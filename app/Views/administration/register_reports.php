<?php
/** administration/register_reports.php — report queue + verification intake (A-05). */
/** @var array $rows */
?>
<div class="flex between">
  <h1><?= e(t('admin.reports.title')) ?></h1>
  <span class="muted small"><?= e(t('c.results')) ?>: <?= e((string) count($rows)) ?></span>
</div>

<div class="table-wrap mt-4">
  <table class="data">
    <thead><tr>
      <th><?= e(t('admin.table.ref')) ?></th><th><?= e(t('admin.table.administration')) ?></th><th><?= e(t('admin.table.statement')) ?></th>
      <th><?= e(t('regrep.availability')) ?></th><th><?= e(t('med.verify.availability')) ?></th>
      <th><?= e(t('med.verify.note')) ?></th><th><?= e(t('c.status')) ?></th><th><?= e(t('admin.table.actions')) ?></th>
    </tr></thead>
    <tbody>
      <?php if ($rows === []): ?>
      <tr><td colspan="8"><div class="empty-state"><div class="icon"><?= icon('report') ?></div><?= e(t('dash_c.empty')) ?></div></td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
      <?php
      $verified = $r['verified_availability'] ?? null;
      $verifiedChip = $verified === 'UNAVAILABLE' ? 'chip-st-rejected'
          : ($verified === 'AVAILABLE' ? 'chip-st-verified' : 'chip-muted');
      $verifiedLabel = $verified === 'UNAVAILABLE' ? t('regrep.availability.unavailable')
          : ($verified === 'AVAILABLE' ? t('regrep.availability.available') : '—');
      ?>
      <tr>
        <td class="mono"><?= e($r['reference']) ?></td>
        <td><?= e($r['administration_name']) ?></td>
        <td><?= e(t('regrep.' . ['NO_ACCESS' => 'st1', 'ACCESS_WANTS_SUBMIT' => 'st2', 'ACCESS_WANTS_ANOTHER' => 'st3', 'EXISTING_WANTS_ADDITIONAL' => 'st4', 'PRESSURED_FOR_INFO' => 'st5', 'OTHER' => 'st6'][(string) $r['statement_type']] ?? 'st6')) ?></td>
        <td><span class="chip <?= e((string) $r['reported_availability'] === 'UNAVAILABLE' ? 'chip-st-rejected' : ((string) $r['reported_availability'] === 'AVAILABLE' ? 'chip-st-verified' : 'chip-muted')) ?>">
          <?= e($r['reported_availability'] === 'UNAVAILABLE' ? t('regrep.availability.unavailable') : ($r['reported_availability'] === 'AVAILABLE' ? t('regrep.availability.available') : t('regrep.availability.not_stated'))) ?></span></td>
        <td><span class="chip <?= e($verifiedChip) ?>"><?= e($verifiedLabel) ?></span></td>
        <td class="small"><?= e($r['note'] ?? '—') ?></td>
        <td><span class="chip <?= e(st_chip((string) $r['verification_status'])) ?>"><?= e(st_label((string) $r['verification_status'])) ?></span></td>
        <td>
          <?php if ($r['verification_status'] === 'REPORTED'): ?>
          <form method="post" action="" data-validate> <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e((string) $r['id']) ?>">
            <button class="btn btn-primary btn-sm" type="submit"><?= e(t('admin.detail.start_verification')) ?></button>
          </form>
          <?php else: ?>
          <a class="btn btn-ghost btn-sm" href="<?= e(url('med/verifications')) ?>"><?= e(t('admin.detail.open_verif')) ?></a>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
