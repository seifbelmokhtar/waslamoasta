<?php
/** technical/logs_audit.php — audit log viewer (T-04, SEC-11/13). */
/** @var array $rows @var int $total,$page */
?>
<h1><?= e(t('tech.logs.title')) ?></h1>
<p class="muted small"><?= e(t('c.results')) ?>: <?= e((string) $total) ?> · page <?= e((string) $page) ?></p>

<div class="table-wrap mt-4">
  <table class="data">
    <thead><tr><th><?= e(t('tech.logs.when')) ?></th><th><?= e(t('tech.logs.actor')) ?></th><th><?= e(t('tech.logs.action')) ?></th><th><?= e(t('tech.logs.entity')) ?></th><th>IP</th></tr></thead>
    <tbody>
      <?php if ($rows === []): ?>
      <tr><td colspan="5"><div class="empty-state">—</div></td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
      <tr>
        <td class="mono"><?= e((string) $r['created_at']) ?></td>
        <td class="mono"><?= e($r['actor_email'] ?? '—') ?></td>
        <td class="mono"><?= e((string) $r['action']) ?></td>
        <td class="mono"><?= e(($r['entity_type'] ?? '—') . ':' . ($r['entity_id'] ?? '—')) ?></td>
        <td class="mono"><?= e($r['ip'] ?? '—') ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php if ($total > 100): ?>
<nav class="pagination">
  <?php for ($p = 1; $p <= (int) ceil($total / 100); $p++): ?>
  <?php if ($p === $page): ?>
  <span aria-current="page"><?= e((string) $p) ?></span>
  <?php else: ?>
  <a href="<?= e(url('tech/audit-logs') . '&page=' . $p) ?>"><?= e((string) $p) ?></a>
  <?php endif; ?>
  <?php endfor; ?>
</nav>
<?php endif; ?>
