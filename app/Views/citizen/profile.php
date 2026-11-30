<?php
/** citizen/profile.php — optional profile + per-field purpose notices (C-12, PR-01/03). */
/** @var array|null $profile @var array $communes */
$p = $profile ?? [];
?>
<div class="container section">
  <h1><?= e(t('profile.title')) ?></h1>
  <p class="muted"><?= e(t('profile.lead')) ?></p>

  <form method="post" action="" class="card" data-validate><div class="card-body">
    <?= csrf_field() ?>
    <div class="grid grid-2">
      <div class="field">
        <label for="p-nin"><?= e(t('profile.nin')) ?> <span class="chip chip-optional"><?= e(t('c.optional')) ?></span></label>
        <input class="input" id="p-nin" name="nin" type="text" value="<?= e($p['nin'] ?? '') ?>">
        <p class="purpose"><?= e(t('profile.nin.purpose')) ?></p>
      </div>
      <div class="field">
        <label for="p-dob"><?= e(t('profile.birth_date')) ?> <span class="chip chip-optional"><?= e(t('c.optional')) ?></span></label>
        <input class="input" id="p-dob" name="date_of_birth" type="date" value="<?= e($p['date_of_birth'] ?? '') ?>">
      </div>
      <div class="field">
        <label for="p-pob"><?= e(t('profile.birth_place')) ?> <span class="chip chip-optional"><?= e(t('c.optional')) ?></span></label>
        <input class="input" id="p-pob" name="place_of_birth" type="text" value="<?= e($p['place_of_birth'] ?? '') ?>">
      </div>
      <div class="field">
        <label for="p-g"><?= e(t('profile.gender')) ?> <span class="chip chip-optional"><?= e(t('c.optional')) ?></span></label>
        <select class="input" id="p-g" name="gender">
          <option value=""><?= e(t('c.none')) ?></option>
          <option value="male" <?= ($p['gender'] ?? '') === 'male' ? 'selected' : '' ?>><?= e(t('profile.gender.m')) ?></option>
          <option value="female" <?= ($p['gender'] ?? '') === 'female' ? 'selected' : '' ?>><?= e(t('profile.gender.f')) ?></option>
        </select>
      </div>
      <div class="field">
        <label for="p-phone"><?= e(t('profile.phone')) ?> <span class="chip chip-optional"><?= e(t('c.optional')) ?></span></label>
        <input class="input" id="p-phone" name="phone" type="tel" value="<?= e($p['phone'] ?? '') ?>">
        <p class="purpose"><?= e(t('profile.phone.purpose')) ?></p>
      </div>
      <div class="field">
        <label for="p-com"><?= e(t('profile.residence')) ?> <span class="chip chip-optional"><?= e(t('c.optional')) ?></span></label>
        <select class="input" id="p-com" name="commune">
          <option value=""><?= e(t('c.none')) ?></option>
          <?php foreach ($communes as $c): ?>
          <option value="<?= e((string) $c['id']) ?>" <?= ((string) ($p['commune_id'] ?? '')) === (string) $c['id'] ? 'selected' : '' ?>>
            <?= e($c['code'] . ' ' . loc((string) $c['name_ar'], (string) $c['name_fr'])) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="flex end">
      <button class="btn btn-primary" type="submit"><?= e(t('profile.save')) ?></button>
    </div>
    <p class="hint mt-2"><?= e(t('profile.lead')) ?></p>
  </div></form>
</div>
