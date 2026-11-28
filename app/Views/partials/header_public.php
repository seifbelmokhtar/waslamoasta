<?php
/** header_public.php — citizen space header. Expects $routeKey and $langLinks. */
use App\Core\Lang;
use App\Core\Rbac;

$routeKey = $routeKey ?? '';
$langLinks = $langLinks ?? [];   // built by base_public from the current $_GET
$helpLabel = t('nav.help');
$hasHelp = $helpLabel !== '⟦nav.help⟧';

$publicNav = [
    ['url' => url('home'), 'label' => t('nav.home'), 'current' => $routeKey === 'home'],
    [
        'url' => url('services'),
        'label' => t('services.nav.label'),
        'current' => in_array($routeKey, ['services', 'track/center', 'verify', 'documents'], true),
        'prominent' => true,
    ],
    ['url' => url('track'), 'label' => t('home.cta.track'), 'current' => $routeKey === 'track' || $routeKey === 'track/result'],
    ['url' => url('about'), 'label' => t('nav.about'), 'current' => $routeKey === 'about'],
];
if ($hasHelp) {
    $publicNav[] = ['url' => url('help'), 'label' => $helpLabel, 'current' => false];
}

// Account links are only useful to a citizen-space account holder.
$citizenNav = [];
if (Rbac::can('citizen')) {
    $citizenNav = [
        ['url' => url('dashboard'), 'label' => t('dash_c.my_records'), 'current' => $routeKey === 'dashboard'],
        ['url' => url('reception'), 'label' => t('dash_c.receptions'), 'current' => $routeKey === 'reception'],
        ['url' => url('notifications'), 'label' => t('nav.notifications'), 'current' => $routeKey === 'notifications'],
        ['url' => url('profile'), 'label' => t('nav.profile'), 'current' => $routeKey === 'profile'],
    ];
}
?>
<header class="site-header">
  <div class="container bar">
    <button class="nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="public-nav" aria-label="<?= e(t('nav.menu')) ?>">
      <?= icon('menu') ?>
    </button>
    <a class="brand" href="<?= e(url('home')) ?>">
      <span class="logo" aria-hidden="true"><?= icon('layers') ?></span>
      <span><?= e(t('app.name')) ?></span>
    </a>
    <nav class="nav" id="public-nav" aria-label="<?= e(t('nav.menu')) ?>">
      <button class="nav-close" type="button" data-nav-close aria-label="<?= e(t('nav.menu')) ?>"><?= icon('close') ?></button>
      <?php foreach ($publicNav as $item): ?>
        <a href="<?= e($item['url']) ?>" class="<?= !empty($item['prominent']) ? 'nav-services' : '' ?>" <?= $item['current'] ? 'aria-current="page"' : '' ?>><?= e($item['label']) ?></a>
      <?php endforeach; ?>
      <?php if (Rbac::isGuest()): ?>
        <a href="<?= e(url('register')) ?>"><?= e(t('nav.register')) ?></a>
        <a href="<?= e(url('login')) ?>"><?= e(t('nav.login')) ?></a>
      <?php else: ?>
        <?php foreach ($citizenNav as $item): ?>
          <a href="<?= e($item['url']) ?>" <?= $item['current'] ? 'aria-current="page"' : '' ?>><?= e($item['label']) ?></a>
        <?php endforeach; ?>
        <?php /* Audit fix: logout is POST + CSRF (SEC-03) — never a bare GET link. */ ?>
        <form method="post" action="<?= e(url('logout')) ?>" class="nav-logout" data-prevent-double>
          <?= \App\Core\Csrf::field() ?>
          <button type="submit" class="btn btn-ghost btn-sm" data-prevent-double><?= e(t('nav.logout')) ?></button>
        </form>
      <?php endif; ?>
    </nav>
    <span class="lang-switch">
      <a href="<?= e($langLinks['ar'] ?? url($routeKey, 'ar')) ?>" aria-pressed="<?= Lang::locale() === 'ar' ? 'true' : 'false' ?>">AR</a>
      <a href="<?= e($langLinks['fr'] ?? url($routeKey, 'fr')) ?>" aria-pressed="<?= Lang::locale() === 'fr' ? 'true' : 'false' ?>">FR</a>
    </span>
  </div>
</header>
