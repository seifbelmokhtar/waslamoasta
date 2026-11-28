<?php
/**
 * citizen/error.php — generic error page (SEC-16: no technical details).
 * Expects optional $errorCode (403/404/503/500).
 */
$code = isset($errorCode) ? (string) $errorCode : '404';
?>
<div class="container section">
  <div class="card"><div class="card-body" style="text-align:center;padding-block:var(--sp-8)">
    <div style="font-size:2rem" aria-hidden="true"><?= icon('alert') ?></div>
    <h1><?= e($code === '503' ? t('app.maintenance') : t('c.error.title')) ?></h1>
    <p class="muted"><?= e($code === '503' ? t('app.offline_note') : t('c.error.body')) ?></p>
    <p class="mono muted small"><?= e($code) ?> · <?= e($code === '403' ? t('c.error.403') : t('c.error.404')) ?></p>
    <a class="btn btn-primary" href="<?= e(url('home')) ?>"><?= e(t('nav.home')) ?></a>
  </div></div>
</div>
