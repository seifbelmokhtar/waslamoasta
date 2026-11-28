<?php
/**
 * citizen/complaint_success.php — post-submission panel (C-07, TRK-04).
 * Reference + one-time secret are shown once from the session.
 */
/** @var string $reference @var string $secret @var string $kind */
?>
<div class="container section">
  <div class="result-panel">
    <div class="panel-head">
      <strong><?= e($kind === 'complaint' ? t('complaint.success.title') : ($kind === 'register_report' ? t('regrep.success.title') : t('recep.success.title'))) ?></strong>
    </div>
    <div class="card-body">
      <p class="muted"><?= e(t('complaint.success.lead')) ?></p>
      <div class="grid grid-2">
        <div class="field">
          <label><?= e(t('complaint.success.ref_label')) ?></label>
          <p class="secret-reveal"><?= e($reference) ?></p>
        </div>
        <div class="field">
          <label><?= e(t('complaint.success.secret_label')) ?></label>
          <p class="secret-reveal"><?= e($secret) ?></p>
          <p class="hint muted small"><?= e(t('complaint.success.lead')) ?></p>
        </div>
      </div>
      <div class="flex">
        <?php /* TRK-05 (audit fix): the QR carries the ABSOLUTE tracking URL
           with the secret in the URL FRAGMENT — fragments are never sent to
           the server, so the secret stays out of access logs and Referrer. */
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $absolute = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')
            . strtok($_SERVER['REQUEST_URI'] ?? '/', '?')
            . url('track/result')
            . '#r=' . rawurlencode($reference) . '&s=' . rawurlencode($secret);
        ?>
        <div class="qr-box" role="img" aria-label="<?= e(t('complaint.success.qr')) ?>"
             data-qr="<?= e($absolute) ?>"
             title="<?= e(t('complaint.success.qr')) ?>"></div>
        <div>
          <p class="hint muted small mt-2"><?= e(t('complaint.success.qr_note')) ?></p>
        </div>
      </div>
      <div class="flex end mt-6">
        <a class="btn btn-primary" href="<?= e(url('track')) ?>"><?= e(t('home.cta.track')) ?></a>
        <a class="btn btn-ghost" href="<?= e(url('home')) ?>"><?= e(t('c.back')) ?></a>
      </div>
    </div>
  </div>
</div>
<!-- TRK-05: offline QR rendering, bundled MIT library (BR-12: no CDN);
     script lives in the bundle (CSP script-src 'self', no inline JS) -->
<script src="assets/js/vendor/qrcode-generator.js"></script>
<script src="assets/js/track.js"></script>
