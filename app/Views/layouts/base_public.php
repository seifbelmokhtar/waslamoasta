<?php
/**
 * base_public.php â€” citizen space layout (public, Arabic-first RTL).
 * Expects: $__page (page template path), $pageTitle, $routeKey, $space.
 */
use App\Core\Lang;
use App\Core\View;

// Preserve the current route and query (e.g. an opened record id) when the
// visitor switches language; only the lang parameter is replaced.
$langParams = $_GET;
unset($langParams['lang']);
$langLinks = [];
foreach (['ar', 'fr'] as $__lang) {
    $langLinks[$__lang] = '?' . http_build_query(array_merge($langParams, ['lang' => $__lang]), '', '&');
}
?><!DOCTYPE html>
<html lang="<?= e(Lang::locale()) ?>" dir="<?= e(Lang::dir()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($pageTitle) ?> Â· <?= e(t('app.name')) ?></title>
<meta name="description" content="<?= e(t('app.description')) ?>">
<link rel="stylesheet" href="assets/css/tokens.css">
<link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<a class="skip-link" href="#main"><?= e(t('nav.menu')) ?></a>
<?php View::partial('header_public', ['routeKey' => $routeKey, 'langLinks' => $langLinks]); ?>
<main id="main">
<?php foreach (\App\Core\Session::takeFlash() as $__f): ?>
  <div class="flash flash-<?= e($__f['type']) ?>" role="alert"><?= e(t($__f['key'])) ?></div>
<?php endforeach; ?>
<?php require $__page; ?>
</main>
<?php View::partial('footer_public'); ?>
<script src="assets/js/app.js" defer></script>
</body>
</html>
