<?php
/** mediateur/dashboard.php — oversight dashboard (M-01): real aggregates. */
/** @var array<string,int> $stats @var array $topAdmins */
?>
<h1><?= e(t('med.dash.title')) ?></h1>
<p class="muted"><?= e(t('med.dash.lead')) ?></p>

<div class="grid grid-4">
  <div class="stat stat--accent"><span class="label"><?= e(t('med.stats.total')) ?></span><span class="value"><?= e((string) $stats['total']) ?></span></div>
  <div class="stat"><span class="label"><?= e(t('med.stats.open')) ?></span><span class="value"><?= e((string) $stats['open']) ?></span></div>
  <div class="stat"><span class="label"><?= e(t('med.stats.closed')) ?></span><span class="value"><?= e((string) $stats['closed']) ?></span></div>
  <div class="stat"><span class="label"><?= e(t('med.stats.reception_requests')) ?></span><span class="value"><?= e((string) $stats['receptions']) ?></span><span class="delta"><?= e(t('med.info.title')) ?>: <?= e((string) $stats['openInfo']) ?></span></div>
</div>

<div class="grid grid-2 mt-6">
  <div class="card">
    <div class="card-head"><h2><?= e(t('med.stats.by_category')) ?></h2><a class="btn btn-ghost btn-sm" style="margin-inline-start:auto" href="<?= e(url('med/statistics')) ?>"><?= e(t('c.view')) ?></a></div>
    <div class="card-body">
      <?php if (isset($byCategory) && is_array($byCategory) && $byCategory !== []): ?>
      <div class="table-wrap"><table class="data">
        <thead><tr><th><?= e(t('admin.table.cat')) ?></th><th class="num"><?= e(t('c.total')) ?></th></tr></thead>
        <tbody><?php foreach ($byCategory as $row): ?>
          <tr><td><?= e(loc((string) $row['label_ar'], (string) $row['label_fr'])) ?></td><td class="num"><?= e((string) $row['total']) ?></td></tr>
        <?php endforeach; ?></tbody>
      </table></div>
      <?php else: ?>
      <p class="muted small"><?= e(t('dash_c.empty')) ?></p>
      <?php endif; ?>
    </div>
  </div>
  <div class="card">
    <div class="card-head"><h2><?= e(t('med.stats.top_administrations')) ?></h2></div>
    <div class="card-body">
      <div class="table-wrap"><table class="data">
        <thead><tr><th><?= e(t('admin.table.administration')) ?></th><th class="num"><?= e(t('c.total')) ?></th></tr></thead>
        <tbody>
          <?php if ($topAdmins === []): ?>
          <tr><td colspan="2" class="muted">—</td></tr>
          <?php endif; ?>
          <?php foreach (array_slice($topAdmins, 0, 6) as $r): ?>
          <tr><td><?= e($r['administration_name']) ?></td><td class="num"><?= e((string) $r['total']) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
      <p class="xsmall muted mt-2">M-07 · BR-16 ≥ <?= e((string) \App\Core\Settings::getInt('statistics.min_group_size', 5)) ?></p>
    </div>
  </div>
</div>
