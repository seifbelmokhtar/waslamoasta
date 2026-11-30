<?php
/** citizen/register.php — optional citizen account registration (C-02, C-12). */
?>
<div class="auth-wrap">
  <div class="card auth-card">
    <div class="card-head"><h1 class="h2"><?= e(t('auth.register.title')) ?></h1></div>
    <div class="card-body">
      <p class="small muted"><?= e(t('auth.register.lead')) ?></p>
      <form method="post" action="" novalidate data-validate>
        <?= csrf_field() ?>
        <div class="field">
          <label for="remail"><?= e(t('auth.login.email')) ?></label>
          <input class="input" id="remail" name="email" type="email" autocomplete="email" required>
        </div>
        <div class="field">
          <label for="rname2"><?= e(t('complaint.contact_name')) ?> <span class="chip chip-optional"><?= e(t('c.optional')) ?></span></label>
          <input class="input" id="rname2" name="full_name" type="text" autocomplete="name">
        </div>
        <div class="field">
          <label for="rpw"><?= e(t('auth.login.password')) ?></label>
          <input class="input" id="rpw" name="password" type="password" autocomplete="new-password" minlength="12" required>
          <p class="hint">≥ 12</p>
        </div>
        <button class="btn btn-primary w-full" type="submit"><?= e(t('auth.register.submit')) ?></button>
        <!-- Phase 4: account creation + purpose notices (PR-03) -->
      </form>
    </div>
  </div>
</div>
