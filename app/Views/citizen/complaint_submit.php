<?php
/**
 * citizen/complaint_submit.php — complaint submission (C-03..C-05, C-08, C-13, C-14).
 * Categories and communes come from the dictionaries (C-13).
 */
/** @var array $categories @var array $communes */
?>
<div class="container section">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <a href="<?= e(url('home')) ?>"><?= e(t('nav.home')) ?></a> <span>/</span> <span><?= e(t('complaint.title')) ?></span>
  </nav>
  <h1><?= e(t('complaint.title')) ?></h1>
  <p class="muted"><?= e(t('complaint.lead')) ?></p>

  <form method="post" action="" enctype="multipart/form-data" novalidate data-prevent-double data-validate>
    <?= csrf_field() ?>
    <div class="grid grid-2">
      <fieldset class="field">
        <legend><?= e(t('complaint.type')) ?></legend>
        <div class="radio-row">
          <label><input type="radio" name="type" value="COMPLAINT" checked> <?= e(t('complaint.type.complaint')) ?></label>
          <label><input type="radio" name="type" value="ADDITIONAL_CONCERN"> <?= e(t('complaint.type.additional')) ?></label>
          <label><input type="radio" name="type" value="REPEATED_COMPLAINT"> <?= e(t('complaint.type.repeated')) ?></label>
        </div>
      </fieldset>
      <div>
        <div class="field">
          <label for="cat"><?= e(t('complaint.category')) ?></label>
          <select class="input" id="cat" name="category" required>
            <?php foreach ($categories as $c): ?>
            <option value="<?= e((string) $c['id']) ?>"><?= e(loc((string) $c['label_ar'], (string) $c['label_fr'])) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
    </div>

    <?php /* Only a follow-up to an existing file needs a parent reference. */ ?>
    <div class="conditional-block card" data-conditional-type="ADDITIONAL_CONCERN REPEATED_COMPLAINT" hidden>
      <div class="card-body">
        <p class="hint muted small"><?= e(t('complaint.parent.help')) ?></p>
        <div class="grid grid-2">
          <div class="field">
            <label for="parent"><?= e(t('complaint.parent_ref')) ?></label>
            <input class="input" id="parent" name="parent_ref" type="text" placeholder="WS-2026-…" required>
          </div>
          <div class="field">
            <label for="psecret"><?= e(t('complaint.parent_secret')) ?></label>
            <input class="input" id="psecret" name="parent_secret" type="password" autocomplete="off" required>
            <p class="hint muted small"><?= e(t('complaint.parent.file_help')) ?></p>
          </div>
        </div>
      </div>
    </div>

    <fieldset class="field">
      <legend><?= e(t('complaint.anonymity')) ?></legend>
      <div class="radio-row">
        <label>
          <input type="radio" name="anonymity" value="anonymous" checked>
          <span><?= e(t('complaint.anonymity.anonymous')) ?><br><span class="chip chip-pending"><?= e(t('complaint.anonymity.pending_note')) ?></span></span>
        </label>
        <label>
          <input type="radio" name="anonymity" value="identified">
          <span><?= e(t('complaint.anonymity.identified')) ?></span>
        </label>
      </div>
    </fieldset>

    <div data-conditional-anonymity="identified" hidden>
      <p class="purpose"><?= e(t('complaint.contact.purpose')) ?></p>
      <div class="grid grid-3">
        <div class="field">
          <label for="cname"><?= e(t('complaint.contact_name')) ?></label>
          <input class="input" id="cname" name="contact_name" type="text" autocomplete="name" required>
        </div>
        <div class="field">
          <label for="cphone"><?= e(t('complaint.contact_phone')) ?> <span class="chip chip-optional"><?= e(t('c.optional')) ?></span></label>
          <input class="input" id="cphone" name="contact_phone" type="tel" autocomplete="tel">
        </div>
        <div class="field">
          <label for="cemail"><?= e(t('complaint.contact_email')) ?> <span class="chip chip-optional"><?= e(t('c.optional')) ?></span></label>
          <input class="input" id="cemail" name="contact_email" type="email" autocomplete="email">
        </div>
      </div>
    </div>

    <div class="grid grid-2">
      <div class="field">
        <label for="commune"><?= e(t('complaint.commune')) ?></label>
        <select class="input" id="commune" name="commune">
          <option value="">—</option>
          <?php foreach ($communes as $c): ?>
          <option value="<?= e((string) $c['id']) ?>"><?= e($c['code'] . ' ' . loc((string) $c['name_ar'], (string) $c['name_fr'])) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="loc"><?= e(t('complaint.location')) ?> <span class="chip chip-optional"><?= e(t('c.optional')) ?></span></label>
        <input class="input" id="loc" name="incident_location" type="text">
      </div>
    </div>

    <div class="grid grid-2">
      <div class="field">
        <label for="occurred"><?= e(t('complaint.date')) ?> <span class="chip chip-optional"><?= e(t('c.optional')) ?></span></label>
        <input class="input" id="occurred" name="occurred_on" type="date">
      </div>
    </div>

    <div class="field">
      <label for="desc"><?= e(t('complaint.description')) ?></label>
      <textarea class="input" id="desc" name="description" required></textarea>
      <p class="hint"><?= e(t('complaint.description_hint')) ?></p>
    </div>

    <div class="field">
      <label><?= e(t('complaint.attachments')) ?> <span class="chip chip-optional"><?= e(t('c.optional')) ?></span></label>
      <p class="hint"><?= e(t('complaint.attachments_hint')) ?></p>
      <p class="hint"><?= e(t('complaint.form.metadata_note')) ?></p>
      <label class="upload-zone" data-upload-zone>
        <input type="file" name="attachments[]" multiple accept="image/jpeg,image/png,image/webp,application/pdf,audio/*,video/*" hidden>
        <strong><?= e(t('c.add_attachment')) ?></strong><br>
        <span class="xsmall">JPEG · PNG · WebP · PDF · audio · video — 10/20/25/100 MB</span>
      </label>
      <div class="flex mt-2">
        <button type="button" class="btn btn-ghost btn-sm" data-capture="audio" hidden>🎙 <?= e(t('c.capture.audio')) ?></button>
        <button type="button" class="btn btn-ghost btn-sm" data-capture="video" hidden>🎥 <?= e(t('c.capture.video')) ?></button>
        <button type="button" class="btn btn-danger btn-sm" data-capture-stop hidden><?= e(t('c.capture.stop')) ?></button>
        <span class="muted small" data-capture-status></span>
      </div>
      <div class="file-list"></div>
      <!-- ATT-01..05: server-side validation is authoritative; capture feeds the same input -->
    </div>

    <div class="flex end">
      <button class="btn btn-primary" type="submit" data-prevent-double><?= e(t('complaint.submit')) ?></button>
    </div>
  </form>
</div>
