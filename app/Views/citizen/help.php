<?php
/**
 * citizen/help.php — multilingual citizen guide.
 * Every user-facing string comes from the help.* dictionary keys.
 * The pending-validation notice is only shown once its key is translated.
 */
$helpSections = [
    'submit', 'additional', 'repeated', 'register',
    'disclosure', 'reception', 'tracking', 'documents', 'statuses',
];
$pendingNote = t('help.pending_note');
$showPendingNote = $pendingNote !== '⟦help.pending_note⟧';
?>
<div class="container section">
  <nav class="breadcrumb"><a href="<?= e(url('home')) ?>"><?= e(t('nav.home')) ?></a> <span>/</span> <span><?= e(t('help.title')) ?></span></nav>

  <h1><?= e(t('help.title')) ?></h1>
  <p class="muted"><?= e(t('help.lead')) ?></p>

  <?php if ($showPendingNote): ?>
  <div class="callout warn mt-4"><?= e($pendingNote) ?></div>
  <?php endif; ?>

  <div class="actions mt-4">
    <a class="btn btn-primary" href="<?= e(url('complaint/submit')) ?>"><?= e(t('help.cta.complaint')) ?></a>
    <a class="btn btn-ghost" href="<?= e(url('register-report')) ?>"><?= e(t('help.cta.register')) ?></a>
    <a class="btn btn-ghost" href="<?= e(url('reception')) ?>"><?= e(t('help.cta.reception')) ?></a>
    <a class="btn btn-ghost" href="<?= e(url('track')) ?>"><?= e(t('help.cta.track')) ?></a>
    <a class="btn btn-ghost" href="<?= e(url('disclosure')) ?>"><?= e(t('help.cta.open')) ?></a>
  </div>

  <nav class="card mt-6" aria-label="<?= e(t('help.title')) ?>">
    <div class="card-body">
      <ul class="inline-list">
        <?php foreach ($helpSections as $slug): ?>
        <li><a href="#help-<?= e($slug) ?>"><?= e(t('help.section.' . $slug)) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </nav>

  <?php foreach ($helpSections as $slug): ?>
  <section class="card mt-4 help-section" id="help-<?= e($slug) ?>" aria-labelledby="help-<?= e($slug) ?>-title">
    <div class="card-head"><h2 id="help-<?= e($slug) ?>-title"><?= e(t('help.section.' . $slug)) ?></h2></div>
    <div class="card-body">
      <h3><?= e(t('help.faq.' . $slug . '.q')) ?></h3>
      <p><?= e(t('help.faq.' . $slug . '.a')) ?></p>
    </div>
  </section>
  <?php endforeach; ?>
</div>
