<?php
/**
 * base_public.php â€” citizen space layout (public, Arabic-first RTL).
 * Expects: $__page (page template path), $pageTitle, $routeKey, $space.
 */
use App\Core\FormState;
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
<script type="application/json" id="wasla-form-messages"><?= json_encode([
    'val.required' => t('val.required'),
    'val.email' => t('val.email'),
    'val.min' => t('val.min'),
    'val.max' => t('val.max'),
    'val.int' => t('val.int'),
    'val.date' => t('val.date'),
    'val.in' => t('val.in'),
    'val.ref_format' => t('val.ref_format'),
    'val.pattern' => t('val.pattern'),
    'val.reason.required' => t('val.reason.required'),
    'val.slot.unavailable' => t('val.slot.unavailable'),
    'val.voice.consent' => t('val.voice.consent'),
    'val.voice.duration' => t('val.voice.duration'),
    'verify.invalid' => t('verify.invalid'),
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
</head>
<body>
<a class="skip-link" href="#main"><?= e(t('nav.menu')) ?></a>
<?php View::partial('header_public', ['routeKey' => $routeKey, 'langLinks' => $langLinks]); ?>
<main id="main">
<?php foreach (\App\Core\Session::takeFlash() as $__f): ?>
  <div class="flash flash-<?= e($__f['type']) ?>" role="alert"><?= e(t($__f['key'])) ?></div>
<?php endforeach; ?>
<script type="application/json" id="wasla-form-errors"><?= json_encode(\App\Core\FormState::errors(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script type="application/json" id="wasla-form-old"><?= json_encode(\App\Core\FormState::allOld(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<?php require $__page; ?>
<?php \App\Core\FormState::clear(); ?>
</main>
<?php View::partial('footer_public'); ?>
<script src="assets/js/forms.js" defer></script>
<script src="assets/js/app.js" defer></script>
</body>
</html>
