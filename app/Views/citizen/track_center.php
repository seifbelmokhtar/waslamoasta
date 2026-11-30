<?php
/**
 * citizen/track_center.php — unified secure tracking entry (DIG-08).
 * Both cards POST to the existing `track/result` route; the secret is never
 * placed in a URL. Existing `track` and `track/result` flows remain intact.
 */
?>
<div class="container section">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <a href="<?= e(url('home')) ?>"><?= e(t('nav.home')) ?></a>
    <span>/</span>
    <span><?= e(t('track.center.title')) ?></span>
  </nav>

  <div class="page-heading">
    <h1><?= e(t('track.center.title')) ?></h1>
    <p class="muted"><?= e(t('track.center.lead')) ?></p>
  </div>

  <div class="track-tabs tabs" role="navigation" aria-label="<?= e(t('track.center.title')) ?>">
    <a href="#track-complaint" aria-current="page"><?= e(t('track.center.tab.complaint')) ?></a>
    <a href="#track-reception"><?= e(t('track.center.tab.reception')) ?></a>
  </div>

  <div class="track-grid">
    <section class="card track-card" id="track-complaint" aria-labelledby="track-complaint-title">
      <div class="card-head">
        <span class="track-card__icon" aria-hidden="true"><?= icon('clock') ?></span>
        <h2 id="track-complaint-title"><?= e(t('track.center.card.complaint.title')) ?></h2>
      </div>
      <div class="card-body">
        <p class="muted small"><?= e(t('track.center.card.complaint.desc')) ?></p>
        <form method="post" action="<?= e(url('track/result')) ?>" class="stack" data-prevent-double data-validate>
          <?= csrf_field() ?>
          <div class="field mb-0" data-validate>
            <label for="tc-ref"><?= e(t('home.track.ref')) ?></label>
            <input class="input" id="tc-ref" name="ref" type="text" required autocomplete="off"
                   pattern="[A-Za-z]{2}-[0-9]{4}-[0-9]{6}">
          </div>
          <div class="field mb-0">
            <label for="tc-secret"><?= e(t('home.track.secret')) ?></label>
            <input class="input" id="tc-secret" name="secret" type="password" required autocomplete="off">
          </div>
          <button class="btn btn-primary w-full" type="submit" data-prevent-double><?= e(t('track.enter')) ?></button>
          <p class="hint muted xsmall mb-0"><?= e(t('auth.login.rate_note')) ?></p>
        </form>
      </div>
    </section>

    <section class="card track-card" id="track-reception" aria-labelledby="track-reception-title">
      <div class="card-head">
        <span class="track-card__icon tone-gold" aria-hidden="true"><?= icon('database') ?></span>
        <h2 id="track-reception-title"><?= e(t('track.center.card.reception.title')) ?></h2>
      </div>
      <div class="card-body">
        <p class="muted small"><?= e(t('track.center.card.reception.desc')) ?></p>
        <form method="post" action="<?= e(url('track/result')) ?>" class="stack" data-prevent-double data-validate>
          <?= csrf_field() ?>
          <div class="field mb-0" data-validate>
            <label for="tr-ref"><?= e(t('home.track.ref')) ?></label>
            <input class="input" id="tr-ref" name="ref" type="text" required autocomplete="off"
                   pattern="[A-Za-z]{2}-[0-9]{4}-[0-9]{6}">
          </div>
          <div class="field mb-0">
            <label for="tr-secret"><?= e(t('home.track.secret')) ?></label>
            <input class="input" id="tr-secret" name="secret" type="password" required autocomplete="off">
          </div>
          <button class="btn btn-primary w-full" type="submit" data-prevent-double><?= e(t('track.enter')) ?></button>
          <p class="hint muted xsmall mb-0"><?= e(t('track.center.secure.note')) ?></p>
        </form>
      </div>
    </section>
  </div>

  <div class="track-help">
    <div class="card">
      <div class="card-head"><h2><?= e(t('track.center.qr.title')) ?></h2></div>
      <div class="card-body">
        <ol class="howto">
          <li><?= e(t('track.center.qr.step1')) ?></li>
          <li><?= e(t('track.center.qr.step2')) ?></li>
          <li><?= e(t('track.center.qr.step3')) ?></li>
        </ol>
        <p class="callout small mb-0"><?= e(t('track.center.qr.privacy')) ?></p>
        <a class="btn btn-ghost btn-sm mt-4" href="<?= e(url('verify')) ?>"><?= e(t('track.center.qr.link')) ?></a>
      </div>
    </div>
    <div class="card">
      <div class="card-head"><h2><?= e(t('track.center.more.title')) ?></h2></div>
      <div class="card-body stack">
        <p class="muted small"><?= e(t('track.center.more.desc')) ?></p>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('track')) ?>"><?= e(t('track.center.more.simple')) ?></a>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('documents')) ?>"><?= e(t('documents.title')) ?></a>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('help')) ?>"><?= e(t('nav.help')) ?></a>
      </div>
    </div>
  </div>
</div>
