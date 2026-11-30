<?php
/** administration/disclosure_queue.php — disclosure statements queue (A-08, BR-05). */
/** @var array $rows */
$answerKeys = ['q_asked_full_name', 'q_asked_phone', 'q_asked_other_info', 'q_felt_pressured', 'q_refused_without'];
?>
<h1><?= e(t('admin.disclosure.title')) ?></h1>
<div class="callout"><?= e(t('disclosure.lead')) ?> — BR-05</div>

<div class="table-wrap mt-4">
  <table class="data">
    <thead><tr>
      <th>#</th><th><?= e(t('admin.linked_records')) ?></th>
      <th>Q1/Q2/Q3/Q4/Q5</th><th><?= e(t('c.explanation')) ?></th>
      <th><?= e(t('c.date')) ?></th><th><?= e(t('c.status')) ?></th>
      <th><?= e(t('admin.disclosure.review_note')) ?></th><th><?= e(t('admin.disclosure.reviewer')) ?></th>
      <th><?= e(t('admin.table.actions')) ?></th>
    </tr></thead>
    <tbody>
      <?php if ($rows === []): ?>
      <tr><td colspan="9"><div class="empty-state"><div class="icon"><?= icon('message') ?></div><?= e(t('dash_c.empty')) ?></div></td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
      <tr>
        <td class="mono">IDR-<?= e(str_pad((string) $r['id'], 6, '0', STR_PAD_LEFT)) ?></td>
        <td class="mono"><?= e($r['complaint_ref'] ?? ($r['report_ref'] ?? '—')) ?></td>
        <td class="small">
          <?php foreach ($answerKeys as $i => $field): ?>
          <?php $value = $r[$field] ?? null; ?>
          <div><?= e(t('disclosure.q' . ($i + 1))) ?>: <?= e($value === null ? '—' : t('disclosure.answer.' . strtolower((string) $value))) ?></div>
          <?php endforeach; ?>
        </td>
        <td class="small"><?= nl2br(e((string) ($r['explanation'] ?? '—'))) ?></td>
        <td><?= e((string) $r['created_at']) ?></td>
        <td><span class="chip <?= e(st_chip((string) $r['status'])) ?>"><?= e(st_label((string) $r['status'])) ?></span></td>
        <td class="small"><?= e($r['review_note'] ?? '—') ?></td>
        <td class="small"><?= e($r['reviewer_name'] ?? ($r['reviewed_by'] ?? '—')) ?></td>
        <td>
          <?php if ($r['status'] === 'SUBMITTED'): ?>
          <form method="post" action="" class="flex" data-validate> <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e((string) $r['id']) ?>">
            <input class="input" type="text" name="note" placeholder="<?= e(t('c.notes')) ?>" style="max-inline-size:10rem">
            <button class="btn btn-primary btn-sm" type="submit"><?= e(t('c.save')) ?></button>
          </form>
          <?php else: ?>
          <span class="chip chip-muted"><?= e(t('st.REVIEWED')) ?></span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
