<?php
/** administration/dashboard.php — intake dashboard (A-01): real aggregates. */
/** @var array<string,int> $stats */
?>
<h1><?= e(t('admin.dash.title')) ?></h1>
<p class="muted"><?= e(t('admin.dash.lead')) ?></p>

<div class="grid grid-4">
  <div class="stat"><span class="label"><?= e(t('side.complaints')) ?></span><span class="value"><?= e((string) $stats['complaints']) ?></span><span class="delta">SUBMITTED+RECEIVED</span></div>
  <div class="stat"><span class="label"><?= e(t('side.register_reports')) ?></span><span class="value"><?= e((string) $stats['reports']) ?></span><span class="delta"><?= e(t('st.REPORTED')) ?></span></div>
  <div class="stat"><span class="label"><?= e(t('side.receptions')) ?></span><span class="value"><?= e((string) $stats['receptions']) ?></span><span class="delta"><?= e(t('st.SUBMITTED')) ?></span></div>
  <div class="stat stat--accent"><span class="label"><?= e(t('side.disclosure')) ?></span><span class="value"><?= e((string) $stats['disclosures']) ?></span><span class="delta"><?= e(t('st.SUBMITTED')) ?></span></div>
</div>

<div class="grid grid-2 mt-6">
  <div class="card">
    <div class="card-head"><h2><?= e(t('side.complaints')) ?></h2><a class="btn btn-ghost btn-sm" style="margin-inline-start:auto" href="<?= e(url('admin/complaints')) ?>"><?= e(t('c.view')) ?></a></div>
    <div class="card-body">
      <div class="table-wrap"><table class="data">
        <thead><tr><th><?= e(t('c.ref')) ?></th><th><?= e(t('c.status')) ?></th><th><?= e(t('c.date')) ?></th></tr></thead>
        <tbody>
          <?php foreach (\App\Services\AdminService::complaintList([], 6, 1)['rows'] as $r): ?>
          <tr>
            <td class="mono"><?= e($r['reference']) ?></td>
            <td><span class="chip <?= e(st_chip((string) $r['status'])) ?>"><?= e(st_label((string) $r['status'])) ?></span></td>
            <td><?= e((string) $r['created_at']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
  </div>
  <div class="card">
    <div class="card-head"><h2><?= e(t('side.receptions')) ?></h2><a class="btn btn-ghost btn-sm" style="margin-inline-start:auto" href="<?= e(url('admin/receptions')) ?>"><?= e(t('c.view')) ?></a></div>
    <div class="card-body">
      <div class="table-wrap"><table class="data">
        <thead><tr><th><?= e(t('c.ref')) ?></th><th><?= e(t('c.status')) ?></th></tr></thead>
        <tbody>
          <?php foreach (array_slice(\App\Services\AdminService::receptionList(), 0, 6) as $r): ?>
          <tr>
            <td class="mono"><?= e($r['reference']) ?></td>
            <td><span class="chip <?= e(st_chip((string) $r['status'])) ?>"><?= e(st_label((string) $r['status'])) ?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
  </div>
</div>
