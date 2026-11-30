<?php
/** citizen/disclosure.php — disclosure-pressure statement (C-09, BR-05 neutral wording). */
?>
<div class="container section">
  <nav class="breadcrumb"><a href="<?= e(url('home')) ?>"><?= e(t('nav.home')) ?></a> <span>/</span> <span><?= e(t('disclosure.title')) ?></span></nav>
  <h1><?= e(t('disclosure.title')) ?></h1>
  <div class="callout"><?= e(t('disclosure.lead')) ?> · <?= e(t('disclosure.neutral.help')) ?></div>

  <form method="post" action="" novalidate data-prevent-double data-validate>
    <?= csrf_field() ?>
    <div class="field">
      <label for="dref"><?= e(t('c.ref')) ?></label>
      <input class="input" id="dref" name="related_ref" type="text" placeholder="WS-2026-…" required>
      <label for="dsecret" class="mt-2"><?= e(t('disclosure.related_secret')) ?></label>
      <input class="input" id="dsecret" name="related_secret" type="password" autocomplete="off" required>
      <p class="hint muted small"><?= e(t('disclosure.link.help')) ?></p>
    </div>
    <?php for ($i = 1; $i <= 5; $i++): ?>
    <fieldset class="field">
      <legend><?= e(t('disclosure.q' . $i)) ?></legend>
      <div class="radio-row">
        <label><input type="radio" name="q<?= e((string) $i) ?>" value="yes"> <?= e(t('disclosure.answer.yes')) ?></label>
        <label><input type="radio" name="q<?= e((string) $i) ?>" value="no"> <?= e(t('disclosure.answer.no')) ?></label>
        <label><input type="radio" name="q<?= e((string) $i) ?>" value="na"> <?= e(t('disclosure.answer.na')) ?></label>
      </div>
    </fieldset>
    <?php endfor; ?>
    <div class="field">
      <label for="dexpl"><?= e(t('disclosure.explanation')) ?></label>
      <textarea class="input" id="dexpl" name="explanation"></textarea>
    </div>
    <div class="flex end">
      <button class="btn btn-primary" type="submit" data-prevent-double><?= e(t('disclosure.submit')) ?></button>
    </div>
    <!-- BR-05: answers are review-required statements; no automated decisions -->
  </form>
</div>
