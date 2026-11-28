<?php
/**
 * citizen/services.php — central citizen services directory (DIG-00).
 * Fifteen curated services in three groups; every visible string is a
 * dictionary key. Each card states who may use it, what is needed, the
 * estimated number of steps and what happens after submission.
 */
$serviceGroups = [
    [
        'key' => 'services.group.a', 'hint' => 'services.group.a.hint', 'icon' => 'file', 'tone' => 'green',
        'items' => [
            ['key' => 'services.a1', 'icon' => 'file', 'route' => 'complaint/submit'],
            ['key' => 'services.a2', 'icon' => 'plus', 'route' => 'complaint/submit'],
            ['key' => 'services.a3', 'icon' => 'repeat', 'route' => 'complaint/submit'],
            ['key' => 'services.a4', 'icon' => 'report', 'route' => 'register-report'],
            ['key' => 'services.a5', 'icon' => 'message', 'route' => 'disclosure'],
        ],
    ],
    [
        'key' => 'services.group.b', 'hint' => 'services.group.b.hint', 'icon' => 'database', 'tone' => 'gold',
        'items' => [
            ['key' => 'services.b1', 'icon' => 'clock', 'route' => 'reception'],
            ['key' => 'services.b2', 'icon' => 'arrow', 'route' => 'reception'],
            ['key' => 'services.b3', 'icon' => 'calendar', 'route' => 'reception'],
            ['key' => 'services.b4', 'icon' => 'clock', 'route' => 'track/center'],
            ['key' => 'services.b5', 'icon' => 'doc', 'route' => 'documents'],
        ],
    ],
    [
        'key' => 'services.group.c', 'hint' => 'services.group.c.hint', 'icon' => 'layers', 'tone' => 'blue',
        'items' => [
            ['key' => 'services.c1', 'icon' => 'clock', 'route' => 'track/center'],
            ['key' => 'services.c2', 'icon' => 'arrow', 'route' => 'track/center'],
            ['key' => 'services.c3', 'icon' => '▣', 'route' => 'verify'],
            ['key' => 'services.c4', 'icon' => 'doc', 'route' => 'documents'],
            ['key' => 'services.c5', 'icon' => 'help', 'route' => 'help'],
        ],
    ],
];
?>
<section class="services-hero">
  <div class="container services-hero__inner">
    <h1><?= e(t('services.title')) ?></h1>
    <p class="services-hero__lead"><?= e(t('services.lead')) ?></p>
    <div class="services-hero__meta">
      <span class="chip chip-st-verified"><?= e(t('services.badge.no_account')) ?></span>
      <span class="chip chip-muted"><?= e(t('services.badge.confidential')) ?></span>
      <a class="btn btn-accent btn-sm" href="<?= e(url('track/center')) ?>"><?= e(t('services.hero.track')) ?></a>
    </div>
  </div>
</section>

<div class="container section">
  <?php foreach ($serviceGroups as $group): ?>
  <section class="service-group" aria-labelledby="grp-<?= e((string) $group['key']) ?>">
    <div class="service-group__head">
      <span class="service-group__icon tone-<?= e((string) $group['tone']) ?>" aria-hidden="true"><?= icon((string) $group['icon']) ?></span>
      <div>
        <h2 id="grp-<?= e((string) $group['key']) ?>" class="service-group-title"><?= e(t((string) $group['key'])) ?></h2>
        <p class="muted small mb-0"><?= e(t((string) $group['hint'])) ?></p>
      </div>
    </div>
    <div class="svc-grid">
      <?php foreach ($group['items'] as $item): ?>
      <?php $k = (string) $item['key']; ?>
      <article class="svc-card" aria-labelledby="ttl-<?= e($k) ?>">
        <div class="svc-card__top">
          <span class="svc-card__icon" aria-hidden="true"><?= icon((string) $item['icon']) ?></span>
          <span class="svc-card__steps chip chip-muted"><?= e(t($k . '.steps')) ?></span>
        </div>
        <h3 id="ttl-<?= e($k) ?>"><?= e(t($k . '.title')) ?></h3>
        <p class="svc-card__desc"><?= e(t($k . '.desc')) ?></p>
        <dl class="svc-card__meta">
          <dt><?= e(t('services.card.who')) ?></dt><dd><?= e(t($k . '.who')) ?></dd>
          <dt><?= e(t('services.card.need')) ?></dt><dd><?= e(t($k . '.need')) ?></dd>
        </dl>
        <p class="svc-card__after"><strong><?= e(t('services.card.after')) ?>:</strong> <?= e(t($k . '.after')) ?></p>
        <div class="svc-card__foot">
          <a class="btn btn-primary btn-sm" href="<?= e(url((string) $item['route'])) ?>"><?= e(t('services.start')) ?></a>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endforeach; ?>

  <div class="callout mt-6">
    <strong><?= e(t('services.footer.title')) ?></strong> — <?= e(t('services.footer.body')) ?>
    <a href="<?= e(url('help')) ?>"><?= e(t('services.footer.help')) ?></a>
  </div>
</div>
