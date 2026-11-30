<?php
/**
 * citizen/verify.php — public QR verification result (DIG-05).
 * Only non-sensitive metadata is displayed: entity type, public reference,
 * purpose, issue date and access count. Never names, contacts or content.
 */
/** @var array|null $result */
$entityMap = [
    'complaint'         => 'verify.entity.complaint',
    'reception_request' => 'verify.entity.reception_request',
    'appointment'       => 'verify.entity.appointment',
    'issued_document'   => 'verify.entity.issued_document',
];
$purposeMap = [
    'receipt'     => 'verify.purpose.receipt',
    'tracking'    => 'verify.purpose.tracking',
    'appointment' => 'verify.purpose.appointment',
];

$publicRef = null;
if (is_array($result)) {
    $type = (string) ($result['entity_type'] ?? '');
    $id = (int) ($result['entity_id'] ?? 0);
    // Whitelisted statements only; the identifier is always bound as a parameter.
    $refQuery = [
        'complaint'         => 'SELECT reference FROM complaints WHERE id = ?',
        'reception_request' => 'SELECT reference FROM reception_requests WHERE id = ?',
        'appointment'       => 'SELECT r.reference AS reference FROM appointments a JOIN reception_requests r ON r.id = a.reception_request_id WHERE a.id = ?',
    ][$type] ?? null;
    if ($refQuery !== null && $id > 0) {
        try {
            $row = \App\Core\Database::one($refQuery, [$id]);
            if (is_array($row) && isset($row['reference'])) {
                $publicRef = (string) $row['reference'];
            }
        } catch (\Throwable) {
            $publicRef = null; // verification stays valid even if the lookup fails
        }
    }
}
?>
<div class="container section">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <a href="<?= e(url('home')) ?>"><?= e(t('nav.home')) ?></a>
    <span>/</span>
    <span><?= e(t('verify.title')) ?></span>
  </nav>

  <div class="page-heading">
    <h1><?= e(t('verify.title')) ?></h1>
    <p class="muted"><?= e(t('verify.lead')) ?></p>
  </div>

  <?php if (is_array($result)): ?>
  <div class="result-panel verify-panel">
    <div class="panel-head">
      <span class="verify-badge"><?= icon('check-circle') ?></span>
      <strong><?= e(t('verify.valid.title')) ?></strong>
    </div>
    <div class="card-body">
      <p class="muted"><?= e(t('verify.valid.lead')) ?></p>
      <dl class="kv verify-grid">
        <dt><?= e(t('verify.field.type')) ?></dt>
        <dd><span class="chip chip-st-verified"><?= e(t($entityMap[(string) ($result['entity_type'] ?? '')] ?? 'verify.entity.unknown')) ?></span></dd>
        <?php if ($publicRef !== null && $publicRef !== ''): ?>
        <dt><?= e(t('verify.field.reference')) ?></dt><dd class="mono"><?= e($publicRef) ?></dd>
        <?php endif; ?>
        <dt><?= e(t('verify.field.purpose')) ?></dt>
        <dd><?= e(t($purposeMap[(string) ($result['purpose'] ?? '')] ?? 'verify.purpose.unknown')) ?></dd>
        <dt><?= e(t('verify.field.issued')) ?></dt><dd><?= e((string) ($result['issued_at'] ?? '—')) ?></dd>
        <?php if (!empty($result['expires_at'])): ?>
        <dt><?= e(t('verify.field.expires')) ?></dt><dd><?= e((string) $result['expires_at']) ?></dd>
        <?php endif; ?>
        <dt><?= e(t('verify.field.access_count')) ?></dt><dd><?= e((string) ($result['access_count'] ?? '0')) ?></dd>
      </dl>
      <div class="callout ok small"><?= e(t('verify.notice')) ?></div>
      <div class="flex mt-4">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('track/center')) ?>"><?= e(t('verify.cta.track')) ?></a>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('services')) ?>"><?= e(t('verify.cta.services')) ?></a>
      </div>
    </div>
  </div>
  <?php else: ?>
  <div class="result-panel verify-panel">
    <div class="panel-head">
      <span class="verify-badge verify-badge--neutral">?</span>
      <strong><?= e(t('verify.invalid.title')) ?></strong>
    </div>
    <div class="card-body">
      <p class="muted"><?= e(t('verify.invalid.lead')) ?></p>
      <p class="callout small"><?= e(t('verify.invalid.privacy')) ?></p>
      <div class="flex">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('track/center')) ?>"><?= e(t('verify.cta.track')) ?></a>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('services')) ?>"><?= e(t('verify.cta.services')) ?></a>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>
