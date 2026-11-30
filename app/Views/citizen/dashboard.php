<?php
/** citizen/dashboard.php — my records (C-10, C-11): live data for the account. */
/** @var array $records {complaints,reports,receptions} @var int $unread @var array|null $stats */
$records = $records ?? ['complaints' => [], 'reports' => [], 'receptions' => []];
$stats = $stats ?? null;
if (!is_array($stats)) {
    $stats = [
        'complaints' => count($records['complaints'] ?? []),
        'reports' => count($records['reports'] ?? []),
        'receptions' => count($records['receptions'] ?? []),
    ];
    $stats['total'] = (int) $stats['complaints'] + (int) $stats['reports'] + (int) $stats['receptions'];
}
$overview = [
    ['label' => t('c.total'), 'value' => (int) ($stats['total'] ?? 0)],
    ['label' => t('dash_c.under_review'), 'value' => (int) ($stats['under_review'] ?? 0)],
    ['label' => t('dash_c.needs_information'), 'value' => (int) ($stats['needs_information'] ?? 0)],
    ['label' => t('dash_c.responded'), 'value' => (int) ($stats['responded'] ?? 0)],
    ['label' => t('dash_c.closed'), 'value' => (int) ($stats['closed'] ?? 0)],
    ['label' => t('dash_c.pending_receptions'), 'value' => (int) ($stats['pending_receptions'] ?? 0)],
    ['label' => t('home.services.register.title'), 'value' => (int) ($stats['reports'] ?? count($records['reports'] ?? []))],
    ['label' => t('dash_c.receptions'), 'value' => (int) ($stats['receptions'] ?? count($records['receptions'] ?? []))],
];
?>
<div class="container section">
  <h1><?= e(t('dash_c.welcome')) ?></h1>
  <?php if (($unread ?? 0) > 0): ?>
  <div class="callout ok"><strong><?= e(t('notif.title')) ?>: <?= e((string) $unread) ?></strong> — <a href="<?= e(url('notifications')) ?>"><?= e(t('c.view')) ?></a></div>
  <?php endif; ?>

  <h2><?= e(t('dash_c.my_records')) ?></h2>
  <div class="grid grid-4 overview">
    <?php foreach ($overview as $item): ?>
    <div class="stat">
      <span class="label"><?= e($item['label']) ?></span>
      <div class="value"><?= e((string) $item['value']) ?></div>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="table-wrap mt-4">
    <table class="data">
      <thead>
        <tr>
          <th><?= e(t('dash_c.reference')) ?></th>
          <th><?= e(t('dash_c.kind')) ?></th>
          <th><?= e(t('dash_c.status')) ?></th>
          <th><?= e(t('dash_c.submitted')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($records['complaints'] ?? [] as $r): ?>
        <tr>
          <td class="mono"><a href="<?= e(url('complaints/detail') . '&id=' . (int) $r['id']) ?>"><?= e($r['reference']) ?></a></td>
          <td><?= e(t('complaint.type.complaint')) ?></td>
          <td><span class="chip <?= e(st_chip((string) $r['status'])) ?>"><?= e(st_label((string) $r['status'])) ?></span></td>
          <td><?= e((string) $r['created_at']) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php foreach ($records['reports'] ?? [] as $r): ?>
        <tr>
          <?php /* Reports have no owner detail page: keep the reference plain. */ ?>
          <td class="mono"><?= e($r['reference']) ?> <span class="small muted"><?= e(t('dash_c.track_hint')) ?></span></td>
          <td><?= e(t('home.services.register.title')) ?></td>
          <td><span class="chip <?= e(st_chip((string) $r['status'])) ?>"><?= e(st_label((string) $r['status'])) ?></span></td>
          <td><?= e((string) $r['created_at']) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php foreach ($records['receptions'] ?? [] as $r): ?>
        <tr>
          <?php /* Reception requests have no owner detail page either. */ ?>
          <td class="mono"><?= e($r['reference']) ?> <span class="small muted"><?= e(t('dash_c.track_hint')) ?></span></td>
          <td><?= e(t('recep.title')) ?></td>
          <td><span class="chip <?= e(st_chip((string) $r['status'])) ?>"><?= e(st_label((string) $r['status'])) ?></span></td>
          <td><?= e((string) $r['created_at']) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (($records['complaints'] ?? []) === [] && ($records['reports'] ?? []) === [] && ($records['receptions'] ?? []) === []): ?>
        <tr><td colspan="4"><div class="empty-state"><div class="icon" aria-hidden="true"><?= icon('database') ?></div><?= e(t('dash_c.empty')) ?></div></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <section class="card dash-shortcuts mt-6" aria-labelledby="dash-shortcuts">
    <div class="card-head"><h2 id="dash-shortcuts"><?= e(t('dash_c.quick.title')) ?></h2></div>
    <div class="card-body">
      <div class="quick-links">
        <a class="quick-link" href="<?= e(url('documents')) ?>"><span aria-hidden="true"><?= icon('doc') ?></span><span><?= e(t('documents.nav.label')) ?></span></a>
        <a class="quick-link" href="<?= e(url('services')) ?>"><span aria-hidden="true"><?= icon('layers') ?></span><span><?= e(t('services.nav.label')) ?></span></a>
        <a class="quick-link" href="<?= e(url('complaint/submit')) ?>"><span aria-hidden="true"><?= icon('file') ?></span><span><?= e(t('complaint.title')) ?></span></a>
        <a class="quick-link" href="<?= e(url('reception')) ?>"><span aria-hidden="true"><?= icon('database') ?></span><span><?= e(t('recep.title')) ?></span></a>
        <a class="quick-link" href="<?= e(url('track/center')) ?>"><span aria-hidden="true"><?= icon('clock') ?></span><span><?= e(t('track.center.title')) ?></span></a>
        <a class="quick-link" href="<?= e(url('verify')) ?>"><span aria-hidden="true"><?= icon('shield') ?></span><span><?= e(t('verify.title')) ?></span></a>
      </div>
    </div>
  </section>
</div>
