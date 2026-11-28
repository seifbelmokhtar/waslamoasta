<?php
/** mediateur/archive.php — archive of completed records (M-09). */
/** @var array $rows @var array<string,string> $filters */
?>
<h1><?= e(t('med.archive.title')) ?></h1>
<p class="muted"><?= e(t('med.archive.lead2')) ?></p>

<form method="get" action="" class="card mt-4"><div class="card-body">
  <input type="hidden" name="r" value="med/archive">
  <input type="hidden" name="lang" value="<?= e(\App\Core\Lang::locale()) ?>">
  <div class="filters">
    <div class="field"><label><?= e(t('c.search')) ?></label><input class="input" type="text" name="ref" value="<?= e($filters['ref'] ?? '') ?>" placeholder="WS-…"></div>
    <div class="field"><label><?= e(t('admin.filter.date_from')) ?></label><input class="input" type="date" name="from" value="<?= e($filters['from'] ?? '') ?>"></div>
    <div class="field"><label><?= e(t('admin.filter.date_to')) ?></label><input class="input" type="date" name="to" value="<?= e($filters['to'] ?? '') ?>"></div>
    <div class="field"><label>&nbsp;</label><button class="btn btn-primary" type="submit"><?= e(t('c.filter')) ?></button></div>
  </div>
</div></form>

<div class="table-wrap mt-4">
  <table class="data">
    <thead><tr><th><?= e(t('admin.table.ref')) ?></th><th><?= e(t('admin.table.cat')) ?></th><th><?= e(t('c.status')) ?></th><th><?= e(t('c.date')) ?></th><th><?= e(t('admin.table.actions')) ?></th></tr></thead>
    <tbody>
      <?php if ($rows === []): ?>
      <tr><td colspan="5"><div class="empty-state"><div class="icon"><?= icon('archive') ?></div><?= e(t('dash_c.empty')) ?></div></td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
      <tr>
        <td class="mono"><?= e($r['reference']) ?></td>
        <td><?= e(loc((string) $r['label_ar'], (string) $r['label_fr'])) ?></td>
        <td><span class="chip <?= e(st_chip((string) $r['status'])) ?>"><?= e(st_label((string) $r['status'])) ?></span></td>
        <td><?= e((string) $r['created_at']) ?></td>
        <td><a class="btn btn-ghost btn-sm" href="<?= e(url('med/review') . '&id=' . (int) $r['id']) ?>"><?= e(t('c.view')) ?></a></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
