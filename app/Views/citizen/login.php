<?php
/** citizen/login.php — unified login (citizen + institutional, SEC-06/07). */
?>
<div class="auth-wrap">
  <div class="card auth-card">
    <div class="card-head"><h1 class="h2"><?= e(t('auth.login.title')) ?></h1></div>
    <div class="card-body">
      <form method="post" action="" novalidate data-validate>
        <?= csrf_field() ?>
        <div class="field">
          <label for="email"><?= e(t('auth.login.email')) ?></label>
          <input class="input" id="email" name="email" type="email" autocomplete="email" required>
        </div>
        <div class="field">
          <label for="pw"><?= e(t('auth.login.password')) ?></label>
          <div class="flex">
            <input class="input" id="pw" name="password" type="password" autocomplete="current-password" required style="flex:1">
            <button type="button" class="btn btn-ghost btn-sm" data-reveal-password="pw" aria-pressed="false" aria-label="<?= e(t('auth.login.reveal')) ?>"><?= icon('eye') ?></button>
          </div>
          <p class="hint"><?= e(t('auth.login.forgot')) ?></p>
        </div>
        <button class="btn btn-primary w-full" type="submit"><?= e(t('auth.login.submit')) ?></button>
        <p class="hint mt-2"><?= e(t('auth.login.rate_note')) ?></p>
        <!-- Phase 4: AuthService (SEC-01/06/07) + audit/security logging -->
      </form>
      <hr class="divider">
      <p class="small muted"><?= e(t('auth.register.lead')) ?></p>
      <a class="btn btn-ghost w-full" href="<?= e(url('register')) ?>"><?= e(t('nav.register')) ?></a>
    </div>
  </div>
</div>
