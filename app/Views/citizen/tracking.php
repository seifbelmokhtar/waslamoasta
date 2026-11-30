<?php
/** citizen/tracking.php — tracking entry (C-07, TRK-02/06 fail closed). */
?>
<div class="container section">
  <h1><?= e(t('track.title')) ?></h1>
  <p class="muted"><?= e(t('track.lead')) ?></p>
  <!-- POST-only tracking (audit fix): the secret never travels in a URL -->
  <form method="post" action="<?= e(url('track/result')) ?>" class="card" id="tform" data-validate>
    <div class="card-body">
      <?= \App\Core\Csrf::field() ?>
      <div class="grid grid-2" data-validate>
        <div class="field">
          <label for="tref"><?= e(t('home.track.ref')) ?></label>
          <input class="input" id="tref" name="ref" type="text" autocomplete="off" required pattern="WS-\d{4}-\d{6}">
        </div>
        <div class="field">
          <label for="tsec"><?= e(t('home.track.secret')) ?></label>
          <input class="input" id="tsec" name="secret" type="password" autocomplete="off" required>
        </div>
      </div>
      <button class="btn btn-primary" type="submit"><?= e(t('track.enter')) ?></button>
      <p class="hint mt-2"><?= e(t('auth.login.rate_note')) ?></p>
      <!-- Phase 4: hashed-secret lookup, constant-time compare, uniform failures (TRK-03/06) -->
    </div>
  </form>
</div>
<script src="assets/js/track.js"></script>
