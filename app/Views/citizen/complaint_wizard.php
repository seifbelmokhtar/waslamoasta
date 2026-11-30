<?php
/**
 * citizen/complaint_wizard.php — six-step, progressively disclosed complaint
 * submission (C-03..C-05, C-08, DIG-03). All steps stay in the DOM; wizard.js
 * controls visibility, validation, the voice recorder and the review summary.
 */
/** @var array $categories @var array $communes */
$categories = $categories ?? [];
$communes = $communes ?? [];
$stepLabels = [
    t('wizard.step.type'), t('wizard.step.citizen'), t('wizard.step.details'),
    t('wizard.step.voice'), t('wizard.step.attachments'), t('wizard.step.review'),
];
?>
<div class="container section">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <a href="<?= e(url('home')) ?>"><?= e(t('nav.home')) ?></a>
    <span>/</span>
    <a href="<?= e(url('services')) ?>"><?= e(t('services.title')) ?></a>
    <span>/</span>
    <span><?= e(t('complaint.title')) ?></span>
  </nav>

  <div class="page-heading">
    <h1><?= e(t('complaint.title')) ?></h1>
    <p class="muted"><?= e(t('complaint.lead')) ?></p>
  </div>

  <form method="post" action="<?= e(url('complaint/submit')) ?>" enctype="multipart/form-data" novalidate
        data-prevent-double data-wizard data-wizard-confirm="#confirmComplaint"
        data-msg-fix="<?= e(t('wizard.error.fix')) ?>"
        data-msg-confirm="<?= e(t('wizard.error.confirm')) ?>"
        data-msg-step="<?= e(t('wizard.step.of')) ?>"
        data-msg-files="<?= e(t('wizard.summary.files')) ?>"
        data-msg-voice-consent="<?= e(t('voice.error.consent')) ?>"
        data-msg-duration="<?= e(t('voice.summary.duration')) ?>" data-validate>

    <?= csrf_field() ?>
    <input type="hidden" name="form_step" value="<?= (int) form_step() ?>">

    <div class="wizard">
      <ol class="wizard-progress" data-wizard-progress aria-label="<?= e(t('wizard.progress')) ?>">
        <?php foreach ($stepLabels as $i => $label): ?>
        <li data-progress-step="<?= $i + 1 ?>"><span class="wizard-progress__num"><?= $i + 1 ?></span><span class="wizard-progress__label"><?= e($label) ?></span></li>
        <?php endforeach; ?>
      </ol>

      <div class="wizard-shell" data-wizard-shell>
        <div class="wizard-head">
          <span class="chip chip-st-submitted" data-wizard-counter>1 / 6</span>
          <strong data-wizard-title><?= e($stepLabels[0]) ?></strong>
          <span class="muted small ms-auto" data-wizard-step-label></span>
        </div>

        <div class="wizard-body">
          <p class="wizard-error" data-wizard-error role="alert" hidden></p>

          <!-- Step 1 — type -->
          <section class="wiz-step" data-step="1" data-label="<?= e($stepLabels[0]) ?>">
            <h2><?= e(t('wizard.step.type')) ?></h2>
            <p class="muted small"><?= e(t('wizard.type.lead')) ?></p>
            <fieldset class="field" data-summary="type">
              <legend><?= e(t('complaint.type')) ?></legend>
              <div class="radio-row">
                <label><input type="radio" name="type" value="COMPLAINT" required checked data-summary-label="<?= e(t('complaint.type.complaint')) ?>"> <?= e(t('complaint.type.complaint')) ?></label>
                <label><input type="radio" name="type" value="ADDITIONAL_CONCERN" data-summary-label="<?= e(t('complaint.type.additional')) ?>"> <?= e(t('complaint.type.additional')) ?></label>
                <label><input type="radio" name="type" value="REPEATED_COMPLAINT" data-summary-label="<?= e(t('complaint.type.repeated')) ?>"> <?= e(t('complaint.type.repeated')) ?></label>
              </div>
            </fieldset>

            <div class="field">
              <label for="cat"><?= e(t('complaint.category')) ?></label>
              <select class="input" id="cat" name="category" required data-summary="category">
                <?php foreach ($categories as $c): ?>
                <option value="<?= e((string) $c['id']) ?>"><?= e(loc((string) $c['label_ar'], (string) $c['label_fr'])) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="conditional-block" data-conditional-type="ADDITIONAL_CONCERN REPEATED_COMPLAINT" hidden>
              <div class="conditional-inner">
                <p class="hint muted small"><?= e(t('complaint.parent.help')) ?></p>
                <div class="grid grid-2">
                  <div class="field">
                    <label for="parent"><?= e(t('complaint.parent_ref')) ?></label>
                    <input class="input" id="parent" name="parent_ref" type="text" placeholder="WS-2026-…" data-summary="parent_ref">
                  </div>
                  <div class="field">
                    <label for="psecret"><?= e(t('complaint.parent_secret')) ?></label>
                    <input class="input" id="psecret" name="parent_secret" type="password" autocomplete="off" data-required-on-show="1">
                    <p class="hint muted small"><?= e(t('complaint.parent.file_help')) ?></p>
                  </div>
                </div>
              </div>
            </div>
          </section>

          <!-- Step 2 — citizen information -->
          <section class="wiz-step" data-step="2" data-label="<?= e($stepLabels[1]) ?>" hidden>
            <h2><?= e(t('wizard.step.citizen')) ?></h2>
            <p class="muted small"><?= e(t('wizard.citizen.lead')) ?></p>
            <fieldset class="field" data-summary="anonymity">
              <legend><?= e(t('complaint.anonymity')) ?></legend>
              <div class="radio-row">
                <label>
                  <input type="radio" name="anonymity" value="anonymous" checked data-summary-label="<?= e(t('complaint.anonymity.anonymous')) ?>">
                  <span><?= e(t('complaint.anonymity.anonymous')) ?><br><span class="chip chip-pending"><?= e(t('complaint.anonymity.pending_note')) ?></span></span>
                </label>
                <label>
                  <input type="radio" name="anonymity" value="identified" data-summary-label="<?= e(t('complaint.anonymity.identified')) ?>">
                  <span><?= e(t('complaint.anonymity.identified')) ?></span>
                </label>
              </div>
            </fieldset>

            <div data-conditional-anonymity="identified" hidden>
              <p class="purpose"><?= e(t('complaint.contact.purpose')) ?></p>
              <div class="grid grid-3">
                <div class="field">
                  <label for="cname"><?= e(t('complaint.contact_name')) ?></label>
                  <input class="input" id="cname" name="contact_name" type="text" autocomplete="name" data-summary="contact_name" data-required-on-show="1" required>
                </div>
                <div class="field">
                  <label for="cphone"><?= e(t('complaint.contact_phone')) ?> <span class="chip chip-optional"><?= e(t('c.optional')) ?></span></label>
                  <input class="input" id="cphone" name="contact_phone" type="tel" autocomplete="tel" data-summary="contact_phone">
                </div>
                <div class="field">
                  <label for="cemail"><?= e(t('complaint.contact_email')) ?> <span class="chip chip-optional"><?= e(t('c.optional')) ?></span></label>
                  <input class="input" id="cemail" name="contact_email" type="email" autocomplete="email" data-summary="contact_email">
                </div>
              </div>
            </div>
            <p class="hint muted small"><?= e(t('wizard.citizen.note')) ?></p>
          </section>

          <!-- Step 3 — details -->
          <section class="wiz-step" data-step="3" data-label="<?= e($stepLabels[2]) ?>" hidden>
            <h2><?= e(t('wizard.step.details')) ?></h2>
            <p class="muted small"><?= e(t('wizard.details.lead')) ?></p>
            <div class="grid grid-2">
              <div class="field">
                <label for="wilaya"><?= e(t('complaint.wilaya')) ?> <span class="chip chip-optional"><?= e(t('c.optional')) ?></span></label>
                <input class="input" id="wilaya" name="wilaya" type="text" data-summary="wilaya">
              </div>
              <div class="field">
                <label for="commune"><?= e(t('complaint.commune')) ?> <span class="chip chip-optional"><?= e(t('c.optional')) ?></span></label>
                <select class="input" id="commune" name="commune" data-summary="commune">
                  <option value="">—</option>
                  <?php foreach ($communes as $c): ?>
                  <option value="<?= e((string) $c['id']) ?>"><?= e($c['code'] . ' ' . loc((string) $c['name_ar'], (string) $c['name_fr'])) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="field">
                <label for="loc"><?= e(t('complaint.location')) ?> <span class="chip chip-optional"><?= e(t('c.optional')) ?></span></label>
                <input class="input" id="loc" name="incident_location" type="text" data-summary="incident_location">
              </div>
              <div class="field">
                <label for="occurred"><?= e(t('complaint.date')) ?> <span class="chip chip-optional"><?= e(t('c.optional')) ?></span></label>
                <input class="input" id="occurred" name="occurred_on" type="date" data-summary="occurred_on">
              </div>
            </div>
            <div class="field">
              <label for="subject"><?= e(t('complaint.subject')) ?></label>
              <input class="input" id="subject" name="subject" type="text" data-summary="subject">
            </div>
            <div class="field">
              <label for="desc"><?= e(t('complaint.description')) ?></label>
              <textarea class="input" id="desc" name="description" required data-summary="description"></textarea>
              <p class="hint"><?= e(t('complaint.description_hint')) ?></p>
            </div>
          </section>

          <!-- Step 4 — voice -->
          <section class="wiz-step" data-step="4" data-label="<?= e($stepLabels[3]) ?>" hidden>
            <h2><?= e(t('wizard.step.voice')) ?></h2>
            <p class="muted small"><?= e(t('wizard.voice.lead')) ?></p>

            <div class="voice-recorder" data-voice-recorder
                 data-msg-idle="<?= e(t('voice.status.idle')) ?>"
                 data-msg-requesting="<?= e(t('voice.status.requesting')) ?>"
                 data-msg-recording="<?= e(t('voice.status.recording')) ?>"
                 data-msg-paused="<?= e(t('voice.status.paused')) ?>"
                 data-msg-ready="<?= e(t('voice.status.ready')) ?>"
                 data-msg-error="<?= e(t('voice.status.error')) ?>"
                 data-msg-nofile="<?= e(t('voice.status.nofile')) ?>">

              <div class="voice-consent">
                <label class="check-row">
                  <input type="checkbox" id="voiceConsentCheck" data-voice-consent-check>
                  <span><?= e(t('voice.consent')) ?></span>
                </label>
                <p class="hint muted small mb-0"><?= e(t('voice.consent.note')) ?></p>
              </div>

              <div class="voice-recorder__panel">
                <div class="voice-recorder__timer" data-voice-timer aria-live="off">00:00</div>
                <div class="voice-meter" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></div>
                <p class="voice-recorder__status" data-voice-status role="status"><?= e(t('voice.status.idle')) ?></p>

                <div class="voice-recorder__controls flex">
                  <button type="button" class="btn btn-primary btn-sm" data-voice-start><?= e(t('voice.start')) ?></button>
                  <button type="button" class="btn btn-ghost btn-sm" data-voice-pause hidden><?= e(t('voice.pause')) ?></button>
                  <button type="button" class="btn btn-ghost btn-sm" data-voice-resume hidden><?= e(t('voice.resume')) ?></button>
                  <button type="button" class="btn btn-danger btn-sm" data-voice-stop hidden><?= e(t('voice.stop')) ?></button>
                  <button type="button" class="btn btn-ghost btn-sm" data-voice-redelete hidden><?= e(t('voice.delete')) ?></button>
                </div>
              </div>

              <div class="voice-player" data-voice-player hidden>
                <audio controls data-voice-audio></audio>
              </div>

              <div class="voice-fallback">
                <p class="hint muted small"><?= e(t('voice.fallback.help')) ?></p>
                <label class="field mb-0" for="voiceFallback"><?= e(t('voice.fallback.label')) ?></label>
                <input class="input" id="voiceFallback" type="file" accept="audio/webm,audio/mpeg,audio/ogg,audio/wav,audio/mp4" data-voice-fallback>
              </div>

              <p class="hint muted small"><?= e(t('voice.privacy')) ?></p>
            </div>

            <input type="file" id="voiceInput" name="voice" accept="audio/*" hidden>
            <input type="hidden" id="voiceConsent" name="voice_consent" value="">
            <input type="hidden" id="voiceDuration" name="voice_duration" value="" disabled>
          </section>

          <!-- Step 5 — attachments -->
          <section class="wiz-step" data-step="5" data-label="<?= e($stepLabels[4]) ?>" hidden>
            <h2><?= e(t('wizard.step.attachments')) ?></h2>
            <p class="muted small"><?= e(t('wizard.attachments.lead')) ?></p>
            <div class="field">
              <label><?= e(t('complaint.attachments')) ?> <span class="chip chip-optional"><?= e(t('c.optional')) ?></span></label>
              <p class="hint"><?= e(t('complaint.attachments_hint')) ?></p>
              <p class="hint"><?= e(t('complaint.form.metadata_note')) ?></p>
              <label class="upload-zone" data-upload-zone>
                <input type="file" name="attachments[]" multiple accept="image/jpeg,image/png,application/pdf" data-wizard-attachments hidden>
                <strong><?= e(t('c.add_attachment')) ?></strong><br>
                <span class="xsmall">JPEG · PNG · PDF</span>
              </label>
              <div class="file-list"></div>
            </div>
          </section>

          <!-- Step 6 — review -->
          <section class="wiz-step" data-step="6" data-label="<?= e($stepLabels[5]) ?>" hidden>
            <h2><?= e(t('wizard.review.title')) ?></h2>
            <p class="muted small"><?= e(t('wizard.review.lead')) ?></p>
            <dl class="kv review-grid">
              <dt><?= e(t('wizard.summary.type')) ?></dt><dd data-summary-for="type" data-empty="<?= e(t('wizard.summary.empty')) ?>">—</dd>
              <dt><?= e(t('complaint.category')) ?></dt><dd data-summary-for="category" data-empty="<?= e(t('wizard.summary.empty')) ?>">—</dd>
              <dt><?= e(t('wizard.summary.anonymity')) ?></dt><dd data-summary-for="anonymity" data-empty="<?= e(t('wizard.summary.empty')) ?>">—</dd>
              <dt><?= e(t('complaint.parent_ref')) ?></dt><dd data-summary-for="parent_ref" data-empty="<?= e(t('wizard.summary.empty')) ?>">—</dd>
              <dt><?= e(t('complaint.contact_name')) ?></dt><dd data-summary-for="contact_name" data-empty="<?= e(t('wizard.summary.empty')) ?>">—</dd>
              <dt><?= e(t('complaint.contact_phone')) ?></dt><dd data-summary-for="contact_phone" data-empty="<?= e(t('wizard.summary.empty')) ?>">—</dd>
              <dt><?= e(t('complaint.contact_email')) ?></dt><dd data-summary-for="contact_email" data-empty="<?= e(t('wizard.summary.empty')) ?>">—</dd>
              <dt><?= e(t('complaint.subject')) ?></dt><dd data-summary-for="subject" data-empty="<?= e(t('wizard.summary.empty')) ?>">—</dd>
              <dt><?= e(t('complaint.description')) ?></dt><dd data-summary-for="description" data-empty="<?= e(t('wizard.summary.empty')) ?>">—</dd>
              <dt><?= e(t('complaint.wilaya')) ?></dt><dd data-summary-for="wilaya" data-empty="<?= e(t('wizard.summary.empty')) ?>">—</dd>
              <dt><?= e(t('complaint.commune')) ?></dt><dd data-summary-for="commune" data-empty="<?= e(t('wizard.summary.empty')) ?>">—</dd>
              <dt><?= e(t('complaint.location')) ?></dt><dd data-summary-for="incident_location" data-empty="<?= e(t('wizard.summary.empty')) ?>">—</dd>
              <dt><?= e(t('complaint.date')) ?></dt><dd data-summary-for="occurred_on" data-empty="<?= e(t('wizard.summary.empty')) ?>">—</dd>
              <dt><?= e(t('wizard.summary.voice')) ?></dt><dd data-summary-for="voice" data-empty="<?= e(t('wizard.summary.empty')) ?>">—</dd>
              <dt><?= e(t('complaint.attachments')) ?></dt><dd data-summary-for="attachments" data-empty="<?= e(t('wizard.summary.empty')) ?>">—</dd>
            </dl>
            <div class="confirm-box">
              <label class="check-row">
                <input type="checkbox" id="confirmComplaint" data-wizard-confirm-box>
                <span><?= e(t('wizard.confirm.label')) ?></span>
              </label>
            </div>
            <p class="callout ok small"><?= e(t('wizard.review.notice')) ?></p>
          </section>
        </div>

        <div class="wizard-foot wizard-nav">
          <button type="button" class="btn btn-ghost" data-wizard-prev hidden><?= e(t('c.back')) ?></button>
          <span class="wizard-nav__spacer"></span>
          <button type="button" class="btn btn-primary" data-wizard-next><?= e(t('wizard.next')) ?></button>
          <button type="submit" class="btn btn-accent" data-wizard-submit data-prevent-double hidden><?= e(t('complaint.submit')) ?></button>
        </div>
      </div>
    </div>
  </form>
</div>
<script src="assets/js/wizard.js" defer></script>
