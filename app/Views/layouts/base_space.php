<?php
/**
 * base_space.php â€” institutional spaces layout (administration / mediateur /
 * technical admin). One shell, three distinct visual identities via
 * [data-space] (N-03). Expects: $__page, $pageTitle, $routeKey, $space
 * ($space is the RBAC space; the visual theme maps technical_admin -> technical).
 */

$themeSpace = ($space === 'technical_admin') ? 'technical' : $space;

use App\Core\FormState;
use App\Core\Lang;
use App\Core\View;

// Preserve the current route and every query parameter except lang when the
// visitor switches language (mirrors base_public.php).
$langParams = $_GET;
unset($langParams['lang']);
$langLinks = [];
foreach (['ar', 'fr'] as $__lang) {
    $langLinks[$__lang] = '?' . http_build_query(array_merge($langParams, ['lang' => $__lang]), '', '&');
}

$spaceTitle = [
    'administration' => 'admin.dash.title',
    'mediateur'      => 'med.dash.title',
    'technical'      => 'tech.dash.title',
][ $space === 'technical_admin' ? 'technical' : $space ] ?? 'app.name';
?><!DOCTYPE html>
<html lang="<?= e(Lang::locale()) ?>" dir="<?= e(Lang::dir()) ?>" data-space="<?= e($themeSpace) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($pageTitle) ?> Â· <?= e(t('app.name')) ?></title>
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
<div class="shell">
  <?php View::partial('sidebar', ['space' => $themeSpace, 'routeKey' => $routeKey]); ?>
  <div class="shell__main">
    <div class="topbar">
      <button type="button" class="menu-toggle" data-menu-toggle aria-controls="side" aria-expanded="false">â˜° <?= e(t('nav.menu')) ?></button>
      <span class="title"><?= e(t($spaceTitle)) ?></span>
      <span class="lang-switch">
        <a href="<?= e($langLinks['ar']) ?>" aria-pressed="<?= Lang::locale() === 'ar' ? 'true' : 'false' ?>">AR</a>
        <a href="<?= e($langLinks['fr']) ?>" aria-pressed="<?= Lang::locale() === 'fr' ? 'true' : 'false' ?>">FR</a>
      </span>
    </div>
    <main id="main" class="content">
<?php foreach (\App\Core\Session::takeFlash() as $__f): ?>
      <div class="flash flash-<?= e($__f['type']) ?>" role="alert"><?= e(t($__f['key'])) ?></div>
<?php endforeach; ?>
<script type="application/json" id="wasla-form-errors"><?= json_encode(\App\Core\FormState::errors(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script type="application/json" id="wasla-form-old"><?= json_encode(\App\Core\FormState::allOld(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<?php require $__page; ?>
<?php \App\Core\FormState::clear(); ?>
    </main>
  </div>
</div>
<script src="assets/js/forms.js" defer></script>
<script src="assets/js/app.js" defer></script>
</body>
</html>
