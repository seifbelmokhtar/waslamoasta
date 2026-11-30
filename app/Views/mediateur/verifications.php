<?php
/** mediateur/verifications.php — verification outcomes (M-10, BR-04). */
/** @var array $rows */
?>
<h1><?= e(t('med.verifications.title')) ?></h1>
<div class="table-wrap mt-4">
  <table class="data">
    <thead><tr>
      <th><?= e(t('admin.table.ref')) ?></th><th><?= e(t('admin.table.administration')) ?></th>
      <th><?= e(t('regrep.availability')) ?></th><th><?= e(t('med.verify.availability')) ?></th>
      <th><?= e(t('med.verify.note')) ?></th><th><?= e(t('c.status')) ?></th><th><?= e(t('med.verify.title')) ?></th>
    </tr></thead>
    <tbody>
      <?php if ($rows === []): ?>
      <tr><td colspan="7"><div class="empty-state"><div class="icon"><?= icon('check-circle') ?></div><?= e(t('dash_c.empty')) ?></div></td></tr>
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
        <td><span class="chip <?= e((string) $r['reported_availability'] === 'UNAVAILABLE' ? 'chip-st-rejected' : ((string) $r['reported_availability'] === 'AVAILABLE' ? 'chip-st-verified' : 'chip-muted')) ?>">
          <?= e($r['reported_availability'] === 'UNAVAILABLE' ? t('regrep.availability.unavailable') : ($r['reported_availability'] === 'AVAILABLE' ? t('regrep.availability.available') : t('regrep.availability.not_stated'))) ?></span></td>
        <td><span class="chip <?= e($verifiedChip) ?>"><?= e($verifiedLabel) ?></span></td>
        <td class="small"><?= e($r['note'] ?? '—') ?></td>
        <td><span class="chip <?= e(st_chip((string) $r['verification_status'])) ?>"><?= e(st_label((string) $r['verification_status'])) ?></span></td>
        <td>
          <?php if ($r['verification_status'] === 'UNDER_VERIFICATION'): ?>
          <form method="post" action="" class="flex" data-validate> <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e((string) $r['id']) ?>">
            <input type="hidden" name="status" value="VERIFIED">
            <select class="input" name="verified_availability" required style="max-inline-size:11rem">
              <option value="UNAVAILABLE"><?= e(t('regrep.availability.unavailable')) ?></option>
              <option value="AVAILABLE"><?= e(t('regrep.availability.available')) ?></option>
            </select>
            <button class="btn btn-primary btn-sm" type="submit"><?= e(t('med.verify.set_verified')) ?></button>
          </form>
          <form method="post" action="" class="flex mt-2" data-validate> <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e((string) $r['id']) ?>">
            <input type="hidden" name="status" value="UNCONFIRMED">
            <input class="input input-medium" type="text" name="note" placeholder="<?= e(t('med.verify.note')) ?>">
            <button class="btn btn-ghost btn-sm" type="submit"><?= e(t('med.verify.set_unconfirmed')) ?></button>
          </form>
          <?php else: ?>
          <span class="muted small">—</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<div class="callout mt-4">BR-04: <?= e(t('med.verify.availability')) ?> — <?= e(t('c.install_pending')) ?></div>
