<?php
/** administration/complaints.php — complaint queue with combined filters (A-02). */
/** @var array<string,mixed> $filters @var int $page,$pages,$total @var array $rows */
$dictionaries = \App\Services\ComplaintService::dictionaries();
$typeLabel = static fn (string $code): string => match ($code) {
    'ADDITIONAL_CONCERN' => t('complaint.type.additional'),
    'REPEATED_COMPLAINT' => t('complaint.type.repeated'),
    default => t('complaint.type.complaint'),
};
// Keep every active filter (and the locale) in pagination links.
$pageParams = array_filter(
    $filters,
    static fn ($v): bool => $v !== '' && $v !== null
);
?>
<div class="flex between">
  <h1><?= e(t('admin.complaints.title')) ?></h1>
  <span class="muted small"><?= e(t('c.results')) ?>: <?= e((string) $total) ?></span>
</div>

<form method="get" action="" class="card mb-4"><div class="card-body">
  <input type="hidden" name="r" value="admin/complaints">
  <input type="hidden" name="lang" value="<?= e(\App\Core\Lang::locale()) ?>">
  <div class="filters">
    <div class="field"><label><?= e(t('admin.filter.status')) ?></label>
      <select class="input" name="status"><option value="">—</option>
        <?php foreach (['SUBMITTED','RECEIVED','UNDER_REVIEW','NEEDS_INFORMATION','RESPONSE_SENT','CLOSED','REJECTED'] as $s): ?>
        <option value="<?= e($s) ?>" <?= ($filters['status'] ?? '') === $s ? 'selected' : '' ?>><?= e(st_label($s)) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div class="field"><label><?= e(t('admin.filter.type')) ?></label>
      <select class="input" name="type"><option value="">—</option>
        <?php foreach (['COMPLAINT','ADDITIONAL_CONCERN','REPEATED_COMPLAINT'] as $s): ?>
        <option value="<?= e($s) ?>" <?= ($filters['type'] ?? '') === $s ? 'selected' : '' ?>><?= e($typeLabel($s)) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div class="field"><label><?= e(t('admin.filter.category')) ?></label>
      <select class="input" name="category"><option value="">—</option>
        <?php foreach ($dictionaries['categories'] as $c): ?>
        <option value="<?= e((string) $c['id']) ?>" <?= ($filters['category'] ?? '') === (string) $c['id'] ? 'selected' : '' ?>><?= e(loc((string) $c['label_ar'], (string) $c['label_fr'])) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div class="field"><label><?= e(t('admin.filter.location')) ?></label>
      <select class="input" name="commune"><option value="">—</option>
        <?php foreach ($dictionaries['communes'] as $c): ?>
        <option value="<?= e((string) $c['id']) ?>" <?= ($filters['commune'] ?? '') === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['code'] . ' ' . loc($c['name_ar'], $c['name_fr'])) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div class="field"><label for="filter-from"><?= e(t('admin.filter.date_from')) ?></label><input class="input" id="filter-from" type="date" name="from" value="<?= e($filters['from'] ?? '') ?>"></div>
    <div class="field"><label for="filter-to"><?= e(t('admin.filter.date_to')) ?></label><input class="input" id="filter-to" type="date" name="to" value="<?= e($filters['to'] ?? '') ?>"></div>
    <div class="field"><label for="filter-q"><?= e(t('admin.filter.keyword')) ?></label><input class="input" id="filter-q" type="text" name="q" value="<?= e($filters['q'] ?? '') ?>"></div>
    <div class="field"><label for="filter-ref"><?= e(t('admin.filter.reference')) ?></label><input class="input" id="filter-ref" type="text" name="ref" value="<?= e($filters['ref'] ?? '') ?>" placeholder="WS-…"></div>
    <div class="field flex"><button class="btn btn-primary" type="submit"><?= e(t('admin.apply')) ?></button>
      <a class="btn btn-ghost" href="<?= e(url('admin/complaints')) ?>"><?= e(t('admin.reset')) ?></a></div>
  </div>
</div></form>

<div class="table-wrap">
  <table class="data">
    <thead><tr>
      <th><?= e(t('admin.table.ref')) ?></th><th><?= e(t('admin.table.type')) ?></th><th><?= e(t('admin.table.cat')) ?></th>
      <th><?= e(t('admin.table.location')) ?></th><th><?= e(t('admin.table.date')) ?></th><th><?= e(t('admin.table.status')) ?></th><th><?= e(t('admin.table.actions')) ?></th>
    </tr></thead>
    <tbody>
      <?php if ($rows === []): ?>
      <tr><td colspan="7"><div class="empty-state"><div class="icon"><?= icon('database') ?></div><?= e(t('dash_c.empty')) ?></div></td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
      <tr>
        <td class="mono"><?= e($r['reference']) ?></td>
        <td><?= e($typeLabel((string) ($r['type_code'] ?? 'COMPLAINT'))) ?></td>
        <td><?= e(loc((string) $r['category_ar'], (string) $r['category_fr'])) ?></td>
        <td><?= e($r['commune_ar'] !== null ? loc((string) $r['commune_ar'], (string) $r['commune_fr']) : '—') ?></td>
        <td><?= e((string) $r['created_at']) ?></td>
        <td><span class="chip <?= e(st_chip((string) $r['status'])) ?>"><?= e(st_label((string) $r['status'])) ?></span></td>
        <td><a class="btn btn-ghost btn-sm" href="<?= e(url('admin/complaint') . '&id=' . (int) $r['id']) ?>"><?= e(t('c.view')) ?></a></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php if ($pages > 1): ?>
<nav class="pagination" aria-label="<?= e(t('c.page')) ?>">
  <?php for ($p = 1; $p <= min($pages, 10); $p++): ?>
  <?php if ($p === $page): ?>
  <span aria-current="page"><?= e((string) $p) ?></span>
  <?php else: ?>
  <a href="<?= e('?' . http_build_query(array_merge($pageParams, [
      'r' => 'admin/complaints',
      'lang' => \App\Core\Lang::locale(),
      'page' => $p,
  ]), '', '&')) ?>"><?= e((string) $p) ?></a>
  <?php endif; ?>
  <?php endfor; ?>
</nav>
<?php endif; ?>
