<?php
/**
 * citizen/documents.php — secure document centre (DIG-07).
 * Lists only documents authorised by DocumentIssuingService::listForUser.
 */
/** @var array $documents */
$documents = $documents ?? [];
$typeMap = [
    'complaint_receipt'         => 'documents.type.complaint_receipt',
    'reception_receipt'         => 'documents.type.reception_receipt',
    'appointment_confirmation'  => 'documents.type.appointment_confirmation',
];
?>
<div class="container section">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <a href="<?= e(url('home')) ?>"><?= e(t('nav.home')) ?></a>
    <span>/</span>
    <span><?= e(t('documents.title')) ?></span>
  </nav>

  <div class="page-heading between">
    <div>
      <h1><?= e(t('documents.title')) ?></h1>
      <p class="muted"><?= e(t('documents.lead')) ?></p>
    </div>
    <span class="stat stat--accent">
      <span class="label"><?= e(t('documents.count')) ?></span>
      <span class="value"><?= e((string) count($documents)) ?></span>
    </span>
  </div>

  <?php if ($documents === []): ?>
  <div class="card">
    <div class="card-body">
      <div class="empty-state">
        <div class="icon" aria-hidden="true"><?= icon('doc') ?></div>
        <strong><?= e(t('documents.empty.title')) ?></strong>
        <p class="muted small"><?= e(t('documents.empty.body')) ?></p>
        <a class="btn btn-primary btn-sm" href="<?= e(url('services')) ?>"><?= e(t('services.title')) ?></a>
      </div>
    </div>
  </div>
  <?php else: ?>
  <div class="doc-list">
    <?php foreach ($documents as $doc): ?>
    <?php
    $docType = (string) ($doc['document_type'] ?? '');
    $docId = (int) ($doc['id'] ?? 0);
    ?>
    <article class="doc-row card">
      <div class="doc-row__icon" aria-hidden="true"><?= icon('doc') ?></div>
      <div class="doc-row__main">
        <h3 class="mb-0"><?= e(t($typeMap[$docType] ?? 'documents.type.unknown')) ?></h3>
        <p class="mono small mb-0"><?= e((string) ($doc['document_ref'] ?? '')) ?></p>
        <div class="doc-meta">
          <span class="chip chip-muted"><?= e(t('documents.version')) ?> <?= e((string) ($doc['version'] ?? '1')) ?></span>
          <span class="muted small"><?= e(t('documents.issued')) ?>: <?= e((string) ($doc['issued_at'] ?? '')) ?></span>
        </div>
      </div>
      <div class="doc-row__action">
        <a class="btn btn-primary btn-sm" href="<?= e(url('document/download') . '&id=' . $docId) ?>"><?= e(t('documents.download')) ?></a>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div class="callout mt-6">
    <strong><?= e(t('documents.qr.title')) ?></strong> — <?= e(t('documents.qr.body')) ?>
    <a href="<?= e(url('verify')) ?>"><?= e(t('documents.qr.link')) ?></a>
  </div>
</div>
