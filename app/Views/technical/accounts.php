<?php
/** technical/accounts.php — institutional accounts (T-01, SEC-01/SEC-11). */
/** @var array $rows */
?>
<div class="flex between">
  <h1><?= e(t('tech.accounts.title')) ?></h1>
  <span class="muted small"><?= e(t('c.results')) ?>: <?= e((string) count($rows)) ?></span>
</div>

<div class="table-wrap mt-4">
  <table class="data">
    <thead><tr>
      <th><?= e(t('auth.login.email')) ?></th><th><?= e(t('tech.accounts.full_name')) ?></th>
      <th><?= e(t('tech.accounts.role')) ?></th><th><?= e(t('c.status')) ?></th><th><?= e(t('tech.logs.when')) ?></th><th><?= e(t('admin.table.actions')) ?></th>
    </tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
      <tr>
        <td class="mono"><?= e((string) $r['email']) ?></td>
        <td><?= e($r['full_name'] ?? '—') ?></td>
        <td><span class="chip chip-muted"><?= e($r['role'] === 'mediateur' ? t('tech.accounts.role.med') : ($r['role'] === 'technical_admin' ? t('tech.accounts.role.tech') : t('c.actor.citizen'))) ?></span></td>
        <td><span class="chip <?= e($r['status'] === 'active' ? 'chip-st-closed' : 'chip-st-rejected') ?>"><?= e($r['status']) ?></span></td>
        <td class="mono"><?= e($r['last_login_at'] ?? '—') ?></td>
        <td class="flex">
          <?php if ((int) $r['id'] !== \App\Core\Rbac::userId()): ?>
          <form method="post" action=""> <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e((string) $r['id']) ?>">
            <?php if ($r['status'] === 'active'): ?>
            <input type="hidden" name="action" value="disable">
            <button class="btn btn-danger btn-sm" type="submit"><?= e(t('tech.accounts.disable')) ?></button>
            <?php else: ?>
            <input type="hidden" name="action" value="enable">
            <button class="btn btn-primary btn-sm" type="submit"><?= e(t('tech.accounts.enable')) ?></button>
            <?php endif; ?>
          </form>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="card mt-4">
  <div class="card-head"><h2><?= e(t('tech.accounts.create')) ?></h2></div>
  <div class="card-body">
    <form method="post" action="" data-validate> <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <div class="grid grid-4">
        <div class="field"><label><?= e(t('auth.login.email')) ?></label><input class="input" type="email" name="email" required></div>
        <div class="field"><label><?= e(t('tech.accounts.full_name')) ?></label><input class="input" type="text" name="full_name"></div>
        <div class="field"><label><?= e(t('tech.accounts.role')) ?></label>
          <select class="input" name="role">
            <option value="mediateur"><?= e(t('tech.accounts.role.med')) ?></option>
            <option value="technical_admin"><?= e(t('tech.accounts.role.tech')) ?></option>
          </select></div>
        <div class="field"><label><?= e(t('auth.login.password')) ?></label><input class="input" type="password" name="password" minlength="12" required></div>
      </div>
      <button class="btn btn-primary" type="submit"><?= e(t('tech.accounts.create')) ?></button>
    </form>
    <p class="hint mt-2">SEC-01 · password ≥ 12 — <?= e(t('c.install_pending')) ?></p>
  </div>
</div>

<div class="card mt-4">
  <div class="card-head"><h2><?= e(t('tech.accounts.reset_pw')) ?></h2></div>
  <div class="card-body">
    <form method="post" action="" data-validate> <?= csrf_field() ?>
      <input type="hidden" name="action" value="reset">
      <div class="grid grid-2">
        <div class="field"><label for="reset-account"><?= e(t('auth.login.email')) ?></label>
          <select class="input" id="reset-account" name="id" required>
            <?php foreach ($rows as $r): ?>
            <option value="<?= e((string) $r['id']) ?>"><?= e((string) $r['email']) ?></option>
            <?php endforeach; ?>
          </select></div>
        <div class="field"><label for="reset-password"><?= e(t('auth.login.password')) ?></label>
          <input class="input" id="reset-password" type="password" name="password" minlength="12" required></div>
      </div>
      <button class="btn btn-primary mt-4" type="submit"><?= e(t('tech.accounts.reset_pw')) ?></button>
    </form>
  </div>
</div>
