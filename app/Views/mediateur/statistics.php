<?php
/** mediateur/statistics.php — analytical statistics only (M-08, BR-16). */
/** @var array $counters,$byCategory,$byCommune,$byMonth,$topAdmins,$reception */
?>
<h1><?= e(t('med.stats.title')) ?></h1>
<p class="muted"><?= e(t('med.stats.lead')) ?></p>

<div class="grid grid-4">
  <div class="stat stat--accent"><span class="label"><?= e(t('med.stats.total')) ?></span><span class="value"><?= e((string) $counters['total']) ?></span></div>
  <div class="stat"><span class="label"><?= e(t('med.stats.open')) ?></span><span class="value"><?= e((string) $counters['open']) ?></span></div>
  <div class="stat"><span class="label"><?= e(t('med.stats.closed')) ?></span><span class="value"><?= e((string) $counters['closed']) ?></span></div>
  <div class="stat"><span class="label"><?= e(t('side.register_reports')) ?></span><span class="value"><?= e((string) $counters['reports']) ?></span></div>
</div>

<div class="grid grid-2 mt-6">
  <div class="card"><div class="card-head"><h2><?= e(t('med.stats.by_category')) ?></h2></div>
    <div class="card-body">
      <?php if ($byCategory === []): ?><div class="chart-frame"><?= e(t('c.install_pending')) ?></div><?php else: ?>
      <div class="table-wrap"><table class="data">
        <thead><tr><th><?= e(t('admin.table.cat')) ?></th><th class="num"><?= e(t('c.total')) ?></th></tr></thead>
        <tbody><?php foreach ($byCategory as $r): ?>
          <tr><td><?= e(loc((string) $r['label_ar'], (string) $r['label_fr'])) ?></td><td class="num"><?= e((string) $r['total']) ?></td></tr>
        <?php endforeach; ?></tbody>
      </table></div>
      <?php endif; ?>
    </div></div>
  <div class="card"><div class="card-head"><h2><?= e(t('med.stats.by_month')) ?></h2></div>
    <div class="card-body">
      <div class="table-wrap"><table class="data">
        <thead><tr><th><?= e(t('c.date')) ?></th><th class="num"><?= e(t('c.total')) ?></th></tr></thead>
        <tbody><?php foreach ($byMonth as $r): ?>
          <tr><td class="mono"><?= e((string) $r['month']) ?></td><td class="num"><?= e((string) $r['total']) ?></td></tr>
        <?php endforeach; ?></tbody>
      </table></div>
    </div></div>
  <div class="card"><div class="card-head"><h2><?= e(t('med.stats.by_location')) ?></h2></div>
    <div class="card-body">
      <?php if ($byCommune === []): ?><div class="chart-frame">BR-16</div><?php else: ?>
      <div class="table-wrap"><table class="data">
        <thead><tr><th><?= e(t('admin.table.location')) ?></th><th class="num"><?= e(t('c.total')) ?></th></tr></thead>
        <tbody><?php foreach ($byCommune as $r): ?>
          <tr><td><?= e(loc((string) $r['label_ar'], (string) $r['label_fr'])) ?></td><td class="num"><?= e((string) $r['total']) ?></td></tr>
        <?php endforeach; ?></tbody>
      </table></div>
      <?php endif; ?>
    </div></div>
  <div class="card"><div class="card-head"><h2><?= e(t('med.stats.top_administrations')) ?></h2></div>
    <div class="card-body">
      <?php if ($topAdmins === []): ?><div class="chart-frame">—</div><?php else: ?>
      <div class="table-wrap"><table class="data">
        <thead><tr><th><?= e(t('admin.table.administration')) ?></th><th class="num"><?= e(t('c.total')) ?></th></tr></thead>
        <tbody><?php foreach ($topAdmins as $r): ?>
          <tr><td><?= e((string) $r['label_ar']) ?></td><td class="num"><?= e((string) $r['total']) ?></td></tr>
        <?php endforeach; ?></tbody>
      </table></div>
      <?php endif; ?>
    </div></div>
</div>
<?php if (isset($reception) && is_array($reception) && $reception !== []): ?>
<div class="card mt-6"><div class="card-head"><h2><?= e(t('med.stats.reception_requests')) ?></h2></div>
  <div class="card-body"><div class="table-wrap"><table class="data">
    <thead><tr><th><?= e(t('c.status')) ?></th><th class="num"><?= e(t('c.total')) ?></th></tr></thead>
    <tbody><?php foreach ($reception as $row): ?>
      <tr><td><span class="chip <?= e(st_chip((string) $row['status'])) ?>"><?= e(st_label((string) $row['status'])) ?></span></td><td class="num"><?= e((string) $row['total']) ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div></div>
</div>
<?php endif; ?>
<p class="xsmall muted mt-2">BR-16 · min group = <?= e((string) \App\Core\Settings::getInt('statistics.min_group_size', 5)) ?></p>
