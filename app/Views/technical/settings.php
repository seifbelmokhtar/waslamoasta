<?php
/** technical/settings.php — platform settings (T-03, PR-04, BR-14). */
/** @var array $rows */
?>
<h1><?= e(t('tech.settings.title')) ?></h1>

<form method="post" action=""> <?= csrf_field() ?>
<div class="table-wrap mt-4">
  <table class="data">
    <thead><tr><th><?= e(t('tech.settings.key')) ?></th><th><?= e(t('tech.settings.value')) ?></th><th><?= e(t('c.notes')) ?></th></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
      <tr>
        <td class="mono"><?= e((string) $r['setting_key']) ?></td>
        <td>
          <?php if ((string) $r['value_type'] === 'bool'): ?>
          <select class="input" name="settings[<?= e((string) $r['setting_key']) ?>]" style="max-inline-size:12rem">
            <option value="1" <?= (string) $r['setting_value'] === '1' ? 'selected' : '' ?>><?= e(t('c.yes')) ?></option>
            <option value="0" <?= (string) $r['setting_value'] === '0' ? 'selected' : '' ?>><?= e(t('c.no')) ?></option>
          </select>
          <?php else: ?>
          <input class="input" type="text" name="settings[<?= e((string) $r['setting_key']) ?>]"
                 value="<?= e((string) $r['setting_value']) ?>" style="max-inline-size:12rem">
          <?php endif; ?>
          <span class="xsmall muted" style="display:block"><?= e((string) $r['value_type']) ?></span>
        </td>
        <td class="small muted">
          <?= e((string) $r['description']) ?>
          <?php if ((int) $r['provisional'] === 1): ?>
          <span class="chip chip-pending"><?= e(t('app.pending_note')) ?></span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<div class="flex end mt-4"><button class="btn btn-primary" type="submit"><?= e(t('tech.settings.save')) ?></button></div>
</form>
<p class="xsmall muted mt-2">PR-04/BR-14 — <?= e(t('c.install_pending')) ?></p>
