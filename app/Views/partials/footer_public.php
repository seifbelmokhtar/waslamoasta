<?php
/** footer_public.php — citizen space footer. */
use App\Core\Rbac;

$helpLabel = t('nav.help');
$hasHelp = $helpLabel !== '⟦nav.help⟧';
?>
<footer class="site-footer">
  <div class="container cols">
    <div>
      <strong><?= e(t('app.name')) ?></strong>
      <p class="mb-0"><?= e(t('app.tagline')) ?></p>
    </div>
    <div>
      <a href="<?= e(url('home') . '#services') ?>"><?= e(t('nav.services')) ?></a><br>
      <a href="<?= e(url('track')) ?>"><?= e(t('home.cta.track')) ?></a><br>
      <a href="<?= e(url('complaint/submit')) ?>"><?= e(t('home.cta.complaint')) ?></a><br>
      <a href="<?= e(url('register-report')) ?>"><?= e(t('home.cta.register')) ?></a><br>
      <a href="<?= e(url('reception')) ?>"><?= e(t('home.cta.reception')) ?></a>
    </div>
    <?php if (Rbac::can('citizen')): ?>
    <div>
      <a href="<?= e(url('dashboard')) ?>"><?= e(t('dash_c.my_records')) ?></a><br>
      <a href="<?= e(url('reception')) ?>"><?= e(t('dash_c.receptions')) ?></a><br>
      <a href="<?= e(url('notifications')) ?>"><?= e(t('nav.notifications')) ?></a><br>
      <a href="<?= e(url('profile')) ?>"><?= e(t('nav.profile')) ?></a>
      <?php if ($hasHelp): ?>
      <br><a href="<?= e(url('home') . '#help') ?>"><?= e($helpLabel) ?></a>
      <?php endif; ?>
    </div>
    <?php elseif ($hasHelp): ?>
    <div>
      <a href="<?= e(url('home') . '#help') ?>"><?= e($helpLabel) ?></a>
    </div>
    <?php endif; ?>
    <div>
      <p><?= e(t('app.offline_note')) ?></p>
      <p class="mb-0 muted">© <?= date('Y') ?> · <?= e(t('c.copyright')) ?></p>
    </div>
  </div>
</footer>
