<?php
/** citizen/home.php — public landing (C-01). */
?>
<section class="hero">
  <div class="container">
    <h1><?= e(t('home.hero.title')) ?></h1>
    <p><?= e(t('home.hero.lead')) ?></p>
    <div class="actions">
      <a class="btn btn-accent" href="<?= e(url('complaint/submit')) ?>"><?= e(t('home.cta.complaint')) ?></a>
      <a class="btn btn-ghost" style="color:#fff;border-color:rgba(255,255,255,.4)" href="<?= e(url('register-report')) ?>"><?= e(t('home.cta.register')) ?></a>
      <a class="btn btn-ghost" style="color:#fff;border-color:rgba(255,255,255,.4)" href="<?= e(url('reception')) ?>"><?= e(t('home.cta.reception')) ?></a>
    </div>
  </div>
</section>

<section class="section container" id="services" aria-labelledby="services-title">
  <div class="section-head">
    <h2 id="services-title"><?= e(t('home.services.title')) ?></h2>
  </div>

  <div class="service-group">
    <h3 class="service-group-title"><?= e(t('home.services.group.main')) ?></h3>
    <div class="grid grid-3">
      <div class="service-card">
        <div class="service-card__head"><span class="icon" aria-hidden="true"><?= icon('file') ?></span><h3><?= e(t('home.services.complaint.title')) ?></h3></div>
        <p><?= e(t('home.services.complaint.desc')) ?></p>
        <p class="service-note small muted"><?= e(t('home.services.complaint.note')) ?></p>
        <a class="btn btn-primary btn-sm" href="<?= e(url('complaint/submit')) ?>"><?= e(t('home.cta.complaint')) ?></a>
      </div>
      <div class="service-card">
        <div class="service-card__head"><span class="icon" aria-hidden="true"><?= icon('report') ?></span><h3><?= e(t('home.services.register.title')) ?></h3></div>
        <p><?= e(t('home.services.register.desc')) ?></p>
        <p class="service-note small muted"><?= e(t('home.services.register.note')) ?></p>
        <a class="btn btn-primary btn-sm" href="<?= e(url('register-report')) ?>"><?= e(t('home.cta.register')) ?></a>
      </div>
      <div class="service-card">
        <div class="service-card__head"><span class="icon" aria-hidden="true"><?= icon('database') ?></span><h3><?= e(t('home.services.reception.title')) ?></h3></div>
        <p><?= e(t('home.services.reception.desc')) ?></p>
        <p class="service-note small muted"><?= e(t('home.services.reception.note')) ?></p>
        <a class="btn btn-primary btn-sm" href="<?= e(url('reception')) ?>"><?= e(t('home.cta.reception')) ?></a>
      </div>
    </div>
  </div>

  <div class="service-group">
    <h3 class="service-group-title"><?= e(t('home.services.group.personal')) ?></h3>
    <div class="grid grid-2">
      <div class="service-card">
        <div class="service-card__head"><span class="icon" aria-hidden="true"><?= icon('message') ?></span><h3><?= e(t('home.services.disclosure.title')) ?></h3></div>
        <p><?= e(t('home.services.disclosure.desc')) ?></p>
        <p class="service-note small muted"><?= e(t('home.services.disclosure.note')) ?></p>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('disclosure')) ?>"><?= e(t('home.cta.disclosure')) ?></a>
      </div>
      <div class="service-card">
        <div class="service-card__head"><span class="icon" aria-hidden="true"><?= icon('clock') ?></span><h3><?= e(t('home.track.title')) ?></h3></div>
        <p><?= e(t('home.track.desc')) ?></p>
        <p class="service-note small muted"><?= e(t('home.services.track.note')) ?></p>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('track')) ?>"><?= e(t('home.cta.track')) ?></a>
      </div>
    </div>
  </div>
</section>

<section class="section container" aria-labelledby="track-title">
  <div class="card">
    <div class="card-head"><h2 id="track-title"><?= e(t('home.track.title')) ?></h2></div>
    <div class="card-body">
      <p class="muted"><?= e(t('home.track.desc')) ?> <?= e(t('track.lead')) ?></p>
      <?php /* TRK-02..06: the secret travels in the POST body, never in the URL. */ ?>
      <form method="post" action="<?= e(url('track/result')) ?>" class="filters" data-prevent-double>
        <?= csrf_field() ?>
        <div class="field">
          <label for="track-ref"><?= e(t('home.track.ref')) ?></label>
          <input class="input" id="track-ref" name="ref" type="text"
                 pattern="[A-Za-z]{2}-[0-9]{4}-[0-9]{6}" title="WS-AAAA-000000"
                 autocomplete="off" required>
        </div>
        <div class="field">
          <label for="track-secret"><?= e(t('home.track.secret')) ?></label>
          <input class="input" id="track-secret" name="secret" type="password" autocomplete="off" required>
        </div>
        <div class="field">
          <button class="btn btn-primary w-full" type="submit" data-prevent-double><?= e(t('home.track.submit')) ?></button>
        </div>
      </form>
    </div>
  </div>
</section>

<section class="section container" aria-labelledby="about-title">
  <h2 id="about-title"><?= e(t('home.about.title')) ?></h2>
  <p class="muted"><?= e(t('home.about.body')) ?></p>
  <p class="small muted"><?= e(t('app.offline_note')) ?></p>
</section>

<?php
// Help links are only shown once the dictionary provides their heading.
$helpLabel = t('nav.help');
?>
<?php if ($helpLabel !== '⟦nav.help⟧'): ?>
<section class="section container" id="help" aria-labelledby="help-title">
  <h2 id="help-title"><?= e($helpLabel) ?></h2>
  <p class="muted">
    <a href="<?= e(url('about')) ?>"><?= e(t('nav.about')) ?></a> ·
    <a href="<?= e(url('track')) ?>"><?= e(t('home.cta.track')) ?></a> ·
    <a href="<?= e(url('home') . '#services') ?>"><?= e(t('nav.services')) ?></a>
  </p>
</section>
<?php endif; ?>
