<?php
/** citizen/register_report.php — register-availability report (C-05, six options). */
/** @var array $communes */
?>
<div class="container section">
  <nav class="breadcrumb"><a href="<?= e(url('home')) ?>"><?= e(t('nav.home')) ?></a> <span>/</span> <span><?= e(t('regrep.title')) ?></span></nav>
  <h1><?= e(t('regrep.title')) ?></h1>
  <p class="muted"><?= e(t('regrep.lead')) ?></p>

  <form method="post" action="" enctype="multipart/form-data" novalidate data-prevent-double data-validate>
    <?= csrf_field() ?>
    <div class="field">
      <label for="administration_name"><?= e(t('regrep.administration')) ?></label>
      <input class="input" id="administration_name" name="administration_name" type="text" required>
    </div>

    <fieldset class="field">
      <legend><?= e(t('regrep.statement')) ?></legend>
      <div class="radio-row">
        <label><input type="radio" name="statement_type" value="NO_ACCESS" checked> <?= e(t('regrep.st1')) ?></label>
        <label><input type="radio" name="statement_type" value="ACCESS_WANTS_SUBMIT"> <?= e(t('regrep.st2')) ?></label>
        <label><input type="radio" name="statement_type" value="ACCESS_WANTS_ANOTHER"> <?= e(t('regrep.st3')) ?></label>
        <label><input type="radio" name="statement_type" value="EXISTING_WANTS_ADDITIONAL"> <?= e(t('regrep.st4')) ?></label>
        <label><input type="radio" name="statement_type" value="PRESSURED_FOR_INFO"> <?= e(t('regrep.st5')) ?></label>
        <label><input type="radio" name="statement_type" value="OTHER"> <?= e(t('regrep.st6')) ?></label>
      </div>
    </fieldset>

    <?php /* One short explanation per statement option (BR-03: no implied outcome). */ ?>
    <div class="conditional-note" data-conditional-statement="NO_ACCESS" hidden>
      <p class="hint muted small mb-0"><?= e(t('regrep.help.st1')) ?></p>
    </div>
    <div class="conditional-note" data-conditional-statement="ACCESS_WANTS_SUBMIT" hidden>
      <p class="hint muted small mb-0"><?= e(t('regrep.help.st2')) ?></p>
    </div>
    <div class="conditional-note" data-conditional-statement="ACCESS_WANTS_ANOTHER" hidden>
      <p class="hint muted small mb-0"><?= e(t('regrep.help.st3')) ?></p>
    </div>
    <div class="conditional-note" data-conditional-statement="EXISTING_WANTS_ADDITIONAL" hidden>
      <p class="hint muted small mb-0"><?= e(t('regrep.help.st4')) ?></p>
    </div>
    <div class="conditional-note" data-conditional-statement="PRESSURED_FOR_INFO" hidden>
      <p class="hint muted small mb-0"><?= e(t('regrep.help.st5')) ?></p>
    </div>
    <div class="conditional-note" data-conditional-statement="OTHER" hidden>
      <p class="hint muted small mb-0"><?= e(t('regrep.help.st6')) ?></p>
    </div>

    <div class="grid grid-2">
      <div class="field">
        <label for="avail"><?= e(t('regrep.availability')) ?></label>
        <select class="input" id="avail" name="reported_availability" required>
          <option value="UNAVAILABLE"><?= e(t('regrep.availability.unavailable')) ?></option>
          <option value="AVAILABLE"><?= e(t('regrep.availability.available')) ?></option>
          <option value="NOT_STATED"><?= e(t('regrep.availability.not_stated')) ?></option>
        </select>
        <p class="hint"><?= e(t('regrep.availability.help')) ?></p>
      </div>
      <div class="field">
        <?php /* Wilaya 27 (Mostaganem) is fixed for this platform; the label is
                intentionally absent so no internal id leaks into the UI. */ ?>
        <input type="hidden" name="wilaya" value="1">
        <p class="hint muted small"><?= e(t('regrep.wilaya.help')) ?></p>
        <?php if (isset($communes) && is_array($communes) && $communes !== []): ?>
        <label for="rcommune"><?= e(t('complaint.commune')) ?></label>
        <select class="input" id="rcommune" name="commune">
          <option value=""><?= e(t('c.none')) ?></option>
          <?php foreach ($communes as $c): ?>
          <option value="<?= e((string) $c['id']) ?>"><?= e($c['code'] . ' ' . loc((string) $c['name_ar'], (string) $c['name_fr'])) ?></option>
          <?php endforeach; ?>
        </select>
        <?php endif; ?>
      </div>
    </div>

    <div class="grid grid-2">
      <div class="field">
        <label for="rdate"><?= e(t('regrep.date')) ?> <span class="chip chip-optional"><?= e(t('c.optional')) ?></span></label>
        <input class="input" id="rdate" name="occurred_on" type="date">
      </div>
      <div class="field">
        <label for="rtime"><?= e(t('regrep.time')) ?> <span class="chip chip-optional"><?= e(t('c.optional')) ?></span></label>
        <input class="input" id="rtime" name="occurred_time" type="time">
      </div>
    </div>

    <div class="field">
      <label for="reason"><?= e(t('regrep.reason')) ?></label>
      <input class="input" id="reason" name="reason" type="text">
    </div>
    <div class="field">
      <label for="expl"><?= e(t('regrep.explanation')) ?></label>
      <textarea class="input" id="expl" name="explanation"></textarea>
    </div>
    <div class="field">
      <label><?= e(t('complaint.attachments')) ?> <span class="chip chip-optional"><?= e(t('c.optional')) ?></span></label>
      <p class="hint"><?= e(t('complaint.form.metadata_note')) ?></p>
      <label class="upload-zone" data-upload-zone>
        <input type="file" name="attachments[]" multiple accept="image/jpeg,image/png,image/webp,application/pdf,audio/*,video/*" hidden>
        <strong><?= e(t('c.add_attachment')) ?></strong>
      </label>
      <div class="file-list"></div>
    </div>
    <div class="flex end">
      <button class="btn btn-primary" type="submit" data-prevent-double><?= e(t('regrep.submit')) ?></button>
    </div>
    <!-- BR-04: reported_availability is immutable once stored; verification is separate -->
  </form>
</div>
