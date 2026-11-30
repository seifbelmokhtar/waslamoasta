<?php
/** technical/permissions.php — role-to-space mapping editor (T-02, ADR-0004, D4). */
/** @var array $map rows of {role, space, allowed} */
$allowedMap = [];
foreach ($map as $m) {
    $allowedMap[$m['role'] . ':' . $m['space']] = (int) $m['allowed'] === 1;
}
$roles = ['citizen', 'mediateur', 'technical_admin'];
$spaces = ['citizen', 'administration', 'mediateur', 'technical_admin'];
$roleLabels = [
    'citizen' => t('c.actor.citizen'),
    'mediateur' => t('tech.accounts.role.med'),
    'technical_admin' => t('tech.accounts.role.tech'),
];
?>
<h1><?= e(t('tech.permissions.title')) ?></h1>
<p class="muted small">ADR-0004 — <?= e(t('c.install_pending')) ?></p>

<form method="post" action="" data-validate> <?= csrf_field() ?>
<div class="table-wrap mt-4">
  <table class="data">
    <thead><tr>
      <th><?= e(t('tech.accounts.role')) ?></th>
      <?php foreach ($spaces as $s): ?><th class="mono"><?= e($s) ?></th><?php endforeach; ?>
    </tr></thead>
    <tbody>
      <?php foreach ($roles as $role): ?>
      <tr>
        <td><?= e($roleLabels[$role] ?? $role) ?> <span class="xsmall muted mono"><?= e($role) ?></span></td>
        <?php foreach ($spaces as $s): ?>
        <td><input type="checkbox" name="map[<?= e($role) ?>][<?= e($s) ?>]" value="1"
                   <?= ($allowedMap[$role . ':' . $s] ?? false) ? 'checked' : '' ?>
                   aria-label="<?= e($role . ' / ' . $s) ?>"></td>
        <?php endforeach; ?>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<div class="flex end mt-4"><button class="btn btn-primary" type="submit"><?= e(t('tech.settings.save')) ?></button></div>
</form>
<div class="callout mt-4">D4 — <?= e(t('app.pending_note')) ?>: deny-by-default (SEC-08)</div>
