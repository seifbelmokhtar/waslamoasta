<?php
/** citizen/reception.php — reception request (C-06, free-form scheduling). */
?>
<div class="container section">
  <nav class="breadcrumb"><a href="<?= e(url('home')) ?>"><?= e(t('nav.home')) ?></a> <span>/</span> <span><?= e(t('recep.title')) ?></span></nav>
  <h1><?= e(t('recep.title')) ?></h1>
  <p class="muted"><?= e(t('recep.lead')) ?></p>

  <form method="post" action="" novalidate data-prevent-double data-validate>
    <?= csrf_field() ?>
    <div class="field">
      <label for="subject"><?= e(t('recep.subject')) ?></label>
      <input class="input" id="subject" name="subject" type="text" required>
    </div>
    <div class="field">
      <label for="descr"><?= e(t('recep.description')) ?></label>
      <textarea class="input" id="descr" name="description"></textarea>
    </div>

    <fieldset class="field">
      <legend><?= e(t('reception.mode')) ?></legend>
      <div class="radio-row">
        <label><input type="radio" name="reception_mode" value="general" checked> <?= e(t('reception.mode.general')) ?></label>
        <label><input type="radio" name="reception_mode" value="linked"> <?= e(t('reception.mode.linked')) ?></label>
      </div>
      <p class="hint muted small mb-0" data-reception-mode="general"><?= e(t('reception.help.general')) ?></p>
      <p class="hint muted small mb-0" data-reception-mode="linked" hidden><?= e(t('reception.help.linked')) ?></p>
    </fieldset>

    <div class="grid grid-2">
      <div class="field">
        <label for="pref"><?= e(t('recep.preferred')) ?></label>
        <input class="input" id="pref" name="preferred_hint" type="text" placeholder="—">
      </div>
      <div class="field" data-reception-mode="linked" hidden>
        <label for="linkref"><?= e(t('reception.linked_ref')) ?></label>
        <input class="input" id="linkref" name="linked_ref" type="text" placeholder="WS-2026-…" required>
        <label for="linksecret" class="mt-2"><?= e(t('reception.linked_secret')) ?></label>
        <input class="input" id="linksecret" name="linked_secret" type="password" autocomplete="off" required>
      </div>
    </div>

    <div class="grid grid-2">
      <div class="field">
        <label for="rname"><?= e(t('recep.contact_name')) ?></label>
        <input class="input" id="rname" name="contact_name" type="text" autocomplete="name" required>
        <p class="purpose"><?= e(t('complaint.anonymity.identified')) ?></p>
      </div>
      <div class="field">
        <label for="rphone"><?= e(t('recep.phone')) ?></label>
        <input class="input" id="rphone" name="contact_phone" type="tel" autocomplete="tel">
      </div>
    </div>
    <div class="flex end">
      <button class="btn btn-primary" type="submit" data-prevent-double><?= e(t('recep.submit')) ?></button>
    </div>
  </form>
</div>
