<?php
/**
 * citizen/reception_wizard.php — independent five-step reception request
 * wizard (C-06, DIG-06). Posts to the existing `reception` route.
 */
$stepLabels = [
    t('recep.wizard.step.type'), t('recep.wizard.step.citizen'), t('recep.wizard.step.subject'),
    t('recep.wizard.step.appointment'), t('recep.wizard.step.review'),
];
?>
<div class="container section">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <a href="<?= e(url('home')) ?>"><?= e(t('nav.home')) ?></a>
    <span>/</span>
    <a href="<?= e(url('services')) ?>"><?= e(t('services.title')) ?></a>
    <span>/</span>
    <span><?= e(t('recep.title')) ?></span>
  </nav>

  <div class="page-heading">
    <h1><?= e(t('recep.title')) ?></h1>
    <p class="muted"><?= e(t('recep.lead')) ?></p>
  </div>

  <form method="post" action="<?= e(url('reception')) ?>" novalidate
        data-prevent-double data-wizard data-wizard-confirm="#confirmReception"
        data-msg-fix="<?= e(t('wizard.error.fix')) ?>"
        data-msg-confirm="<?= e(t('wizard.error.confirm')) ?>"
        data-msg-step="<?= e(t('wizard.step.of')) ?>"
        data-msg-files="<?= e(t('wizard.summary.files')) ?>" data-validate>

    <?= csrf_field() ?>
    <input type="hidden" name="form_step" value="<?= (int) form_step() ?>">

    <div class="wizard">
      <ol class="wizard-progress wizard-progress--five" data-wizard-progress aria-label="<?= e(t('wizard.progress')) ?>">
        <?php foreach ($stepLabels as $i => $label): ?>
        <li data-progress-step="<?= $i + 1 ?>"><span class="wizard-progress__num"><?= $i + 1 ?></span><span class="wizard-progress__label"><?= e($label) ?></span></li>
        <?php endforeach; ?>
      </ol>

      <div class="wizard-shell" data-wizard-shell>
        <div class="wizard-head">
          <span class="chip chip-st-received" data-wizard-counter>1 / 5</span>
          <strong data-wizard-title><?= e($stepLabels[0]) ?></strong>
          <span class="muted small ms-auto" data-wizard-step-label></span>
        </div>

        <div class="wizard-body">
          <p class="wizard-error" data-wizard-error role="alert" hidden></p>

          <section class="wiz-step" data-step="1" data-label="<?= e($stepLabels[0]) ?>">
            <h2><?= e(t('recep.wizard.step.type')) ?></h2>
            <p class="muted small"><?= e(t('reception.mode')) ?></p>
            <fieldset class="field" data-summary="mode">
              <legend><?= e(t('reception.mode')) ?></legend>
              <div class="radio-row">
                <label>
                  <input type="radio" name="reception_mode" value="general" checked data-summary-label="<?= e(t('reception.mode.general')) ?>">
                  <span><?= e(t('reception.mode.general')) ?></span>
                </label>
                <label>
                  <input type="radio" name="reception_mode" value="linked" data-summary-label="<?= e(t('reception.mode.linked')) ?>">
                  <span><?= e(t('reception.mode.linked')) ?></span>
                </label>
              </div>
            </fieldset>
            <p class="hint muted small mb-0" data-reception-mode="general"><?= e(t('reception.help.general')) ?></p>
            <p class="hint muted small mb-0" data-reception-mode="linked" hidden><?= e(t('reception.help.linked')) ?></p>

            <div class="conditional-block" data-reception-mode="linked" hidden>
              <div class="conditional-inner">
                <div class="grid grid-2">
                  <div class="field">
                    <label for="linkref"><?= e(t('reception.linked_ref')) ?></label>
                    <input class="input" id="linkref" name="linked_ref" type="text" placeholder="WS-2026-…" data-summary="linked_ref" data-required-on-show="1">
                  </div>
                  <div class="field">
                    <label for="linksecret"><?= e(t('reception.linked_secret')) ?></label>
                    <input class="input" id="linksecret" name="linked_secret" type="password" autocomplete="off" data-required-on-show="1">
                  </div>
                </div>
              </div>
            </div>
          </section>

          <section class="wiz-step" data-step="2" data-label="<?= e($stepLabels[1]) ?>" hidden>
            <h2><?= e(t('recep.wizard.step.citizen')) ?></h2>
            <p class="muted small"><?= e(t('recep.wizard.citizen.lead')) ?></p>
            <div class="grid grid-3">
              <div class="field">
                <label for="rname"><?= e(t('recep.contact_name')) ?></label>
                <input class="input" id="rname" name="contact_name" type="text" autocomplete="name" required data-summary="contact_name">
              </div>
              <div class="field">
                <label for="rphone"><?= e(t('recep.phone')) ?> <span class="chip chip-optional"><?= e(t('c.optional')) ?></span></label>
                <input class="input" id="rphone" name="contact_phone" type="tel" autocomplete="tel" data-summary="contact_phone">
              </div>
              <div class="field">
                <label for="remail"><?= e(t('complaint.contact_email')) ?> <span class="chip chip-optional"><?= e(t('c.optional')) ?></span></label>
                <input class="input" id="remail" name="contact_email" type="email" autocomplete="email" data-summary="contact_email">
              </div>
            </div>
            <p class="callout small"><?= e(t('complaint.contact.purpose')) ?></p>
          </section>

          <section class="wiz-step" data-step="3" data-label="<?= e($stepLabels[2]) ?>" hidden>
            <h2><?= e(t('recep.wizard.step.subject')) ?></h2>
            <div class="field">
              <label for="rsubject"><?= e(t('recep.subject')) ?></label>
              <input class="input" id="rsubject" name="subject" type="text" required data-summary="subject">
            </div>
            <div class="field">
              <label for="rdescr"><?= e(t('recep.description')) ?></label>
              <textarea class="input" id="rdescr" name="description" data-summary="description"></textarea>
            </div>
          </section>

          <section class="wiz-step" data-step="4" data-label="<?= e($stepLabels[3]) ?>" hidden>
            <h2><?= e(t('recep.wizard.step.appointment')) ?></h2>
            <p class="muted small"><?= e(t('recep.wizard.appointment.lead')) ?></p>
            <div class="grid grid-2">
              <div class="field">
                <label for="pref"><?= e(t('recep.preferred')) ?></label>
                <input class="input" id="pref" name="preferred_hint" type="text" data-summary="preferred_hint">
                <p class="hint"><?= e(t('recep.wizard.preferred.hint')) ?></p>
              </div>
              <div class="field">
                <label for="comm"><?= e(t('recep.wizard.communication')) ?></label>
                <select class="input" id="comm" name="communication_method" data-summary="communication_method">
                  <option value=""><?= e(t('recep.wizard.comm.none')) ?></option>
                  <option value="phone"><?= e(t('recep.wizard.comm.phone')) ?></option>
                  <option value="email"><?= e(t('recep.wizard.comm.email')) ?></option>
                  <option value="sms"><?= e(t('recep.wizard.comm.sms')) ?></option>
                  <option value="in_person"><?= e(t('recep.wizard.comm.in_person')) ?></option>
                </select>
                <p class="hint"><?= e(t('recep.wizard.communication.hint')) ?></p>
              </div>
            </div>
          </section>

          <section class="wiz-step" data-step="5" data-label="<?= e($stepLabels[4]) ?>" hidden>
            <h2><?= e(t('recep.wizard.step.review')) ?></h2>
            <p class="muted small"><?= e(t('wizard.review.lead')) ?></p>
            <dl class="kv review-grid">
              <dt><?= e(t('reception.mode')) ?></dt><dd data-summary-for="mode" data-empty="<?= e(t('wizard.summary.empty')) ?>">—</dd>
              <dt><?= e(t('reception.linked_ref')) ?></dt><dd data-summary-for="linked_ref" data-empty="<?= e(t('wizard.summary.empty')) ?>">—</dd>
              <dt><?= e(t('recep.contact_name')) ?></dt><dd data-summary-for="contact_name" data-empty="<?= e(t('wizard.summary.empty')) ?>">—</dd>
              <dt><?= e(t('recep.phone')) ?></dt><dd data-summary-for="contact_phone" data-empty="<?= e(t('wizard.summary.empty')) ?>">—</dd>
              <dt><?= e(t('complaint.contact_email')) ?></dt><dd data-summary-for="contact_email" data-empty="<?= e(t('wizard.summary.empty')) ?>">—</dd>
              <dt><?= e(t('recep.subject')) ?></dt><dd data-summary-for="subject" data-empty="<?= e(t('wizard.summary.empty')) ?>">—</dd>
              <dt><?= e(t('recep.description')) ?></dt><dd data-summary-for="description" data-empty="<?= e(t('wizard.summary.empty')) ?>">—</dd>
              <dt><?= e(t('recep.preferred')) ?></dt><dd data-summary-for="preferred_hint" data-empty="<?= e(t('wizard.summary.empty')) ?>">—</dd>
              <dt><?= e(t('recep.wizard.communication')) ?></dt><dd data-summary-for="communication_method" data-empty="<?= e(t('wizard.summary.empty')) ?>">—</dd>
            </dl>
            <div class="confirm-box">
              <label class="check-row">
                <input type="checkbox" id="confirmReception" data-wizard-confirm-box>
                <span><?= e(t('wizard.confirm.label')) ?></span>
              </label>
            </div>
            <p class="callout ok small"><?= e(t('recep.wizard.review.notice')) ?></p>
          </section>
        </div>

        <div class="wizard-foot wizard-nav">
          <button type="button" class="btn btn-ghost" data-wizard-prev hidden><?= e(t('c.back')) ?></button>
          <span class="wizard-nav__spacer"></span>
          <button type="button" class="btn btn-primary" data-wizard-next><?= e(t('wizard.next')) ?></button>
          <button type="submit" class="btn btn-accent" data-wizard-submit data-prevent-double hidden><?= e(t('recep.submit')) ?></button>
        </div>
      </div>
    </div>
  </form>
</div>
<script src="assets/js/wizard.js" defer></script>
