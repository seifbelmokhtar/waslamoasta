<?php
/** technical/logs_security.php — security events (T-05, SEC-12). */
/** @var array $rows @var int $total,$page */
?>
<h1><?= e(t('tech.secl.title')) ?></h1>
<p class="muted small"><?= e(t('c.results')) ?>: <?= e((string) $total) ?> · page <?= e((string) $page) ?></p>

<div class="table-wrap mt-4">
  <table class="data">
    <thead><tr><th><?= e(t('tech.logs.when')) ?></th><th><?= e(t('tech.logs.action')) ?></th><th><?= e(t('tech.logs.severity')) ?></th><th>IP</th><th><?= e(t('tech.logs.actor')) ?></th></tr></thead>
    <tbody>
      <?php if ($rows === []): ?>
      <tr><td colspan="5"><div class="empty-state">—</div></td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
      <tr>
        <td class="mono"><?= e((string) $r['created_at']) ?></td>
        <td class="mono"><?= e((string) $r['event_type']) ?></td>
        <td><span class="chip <?= e($r['severity'] === 'critical' ? 'chip-st-rejected' : ($r['severity'] === 'warning' ? 'chip-st-submitted' : 'chip-muted')) ?>"><?= e($r['severity'] === 'critical' ? t('tech.sev.critical') : ($r['severity'] === 'warning' ? t('tech.sev.warning') : t('tech.sev.info'))) ?></span></td>
        <td class="mono"><?= e($r['ip'] ?? '—') ?></td>
        <td class="mono"><?= e($r['user_email'] ?? '—') ?></td>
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
  <a href="<?= e(url('tech/security-logs') . '&page=' . $p) ?>"><?= e((string) $p) ?></a>
  <?php endif; ?>
  <?php endfor; ?>
</nav>
<?php endif; ?>
