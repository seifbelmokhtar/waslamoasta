<?php
/**
 * sidebar.php — institutional navigation. One nav, three themes (N-03).
 * Expects: $space, $routeKey. Link badges are intentional (no hardcoded counts).
 */
$groups = [
    'administration' => [
        null => [
            ['admin', 'admin.dash.title', 'grid'],
        ],
        t('side.complaints') => [
            ['admin/complaints', 'side.complaints', 'doc'],
            ['admin/reports', 'side.register_reports', 'report'],
            ['admin/receptions', 'side.receptions', 'database'],
            ['admin/appointments', 'side.appointments', 'calendar'],
            ['admin/disclosure', 'side.disclosure', 'message'],
        ],
    ],
    'mediateur' => [
        null => [
            ['med', 'med.dash.title', 'grid'],
        ],
        t('side.complaints') => [
            ['med/complaints', 'side.complaints', 'doc'],
            ['med/verifications', 'side.verifications', 'check-circle'],
            ['med/appointments', 'side.appointments', 'calendar'],
        ],
        t('side.statistics') => [
            ['med/statistics', 'side.statistics', 'chart'],
            ['med/archive', 'side.archive', 'archive'],
        ],
    ],
    'technical' => [
        null => [
            ['tech', 'tech.dash.title', 'grid'],
        ],
        t('side.accounts') => [
            ['tech/accounts', 'side.accounts', 'user'],
            ['tech/permissions', 'side.permissions', 'key'],
            ['tech/settings', 'side.settings', 'settings'],
        ],
        t('side.audit_logs') => [
            ['tech/audit-logs', 'side.audit_logs', 'audit'],
            ['tech/security-logs', 'side.security_logs', 'shield'],
            ['tech/backup', 'side.backup', 'database'],
            ['tech/errors', 'side.security_alerts', 'alert'],
        ],
    ],
];
$items = $groups[$space] ?? [];
?>
<aside class="shell__side" id="side">
  <nav class="side-nav" aria-label="<?= e(t('nav.menu')) ?>">
    <?php foreach ($items as $label => $links): ?>
      <?php if ($label !== null): ?>
        <span class="group-label"><?= e($label) ?></span>
      <?php endif; ?>
      <?php foreach ($links as $link): ?>
        <?php [$route, $key, $icon] = [$link[0], $link[1], $link[2]]; ?>
        <a href="<?= e(url($route)) ?>" <?= $routeKey === $route ? 'aria-current="page"' : '' ?>>
          <span aria-hidden="true"><?= icon($icon) ?></span>
          <span><?= e(t($key)) ?></span>
        </a>
      <?php endforeach; ?>
    <?php endforeach; ?>
    <hr class="divider">
    <a href="<?= e(url('home')) ?>"><span aria-hidden="true"><?= icon('home') ?></span><span><?= e(t('nav.home')) ?></span></a>
    <?php /* Audit fix: logout is POST + CSRF (SEC-03) — never a bare GET link. */ ?>
    <form method="post" action="<?= e(url('logout')) ?>" class="side-logout">
      <?= \App\Core\Csrf::field() ?>
      <button type="submit" class="btn btn-ghost btn-block">
        <span aria-hidden="true"><?= icon('logout') ?></span><span><?= e(t('nav.logout')) ?></span>
      </button>
    </form>
  </nav>
</aside>
