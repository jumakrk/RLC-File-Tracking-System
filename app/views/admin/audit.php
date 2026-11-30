<header class="page-head"><div><h1>Audit log</h1><p class="muted">Every sign-in, change, import and permission edit. Read-only.</p></div></header>
<div class="card table-card">
  <table class="table responsive">
    <thead><tr><th>When</th><th>Who</th><th>Action</th><th>Record</th><th>Details</th><th>IP</th></tr></thead>
    <tbody>
      <?php foreach ($logs as $l): ?>
        <tr>
          <td data-label="When"><span title="<?= e(fmt_datetime($l['created_at'])) ?>"><?= e(time_ago($l['created_at'])) ?></span></td>
          <td data-label="Who"><?= e($l['name'] ?: 'System') ?></td>
          <td data-label="Action"><code><?= e($l['action']) ?></code></td>
          <td data-label="Record"><?php if ($l['entity'] === 'file' && $l['entity_id']): ?><a class="link" href="<?= e(url('files/' . $l['entity_id'])) ?>">File #<?= (int) $l['entity_id'] ?></a><?php elseif ($l['entity']): ?><?= e($l['entity']) ?> #<?= (int) $l['entity_id'] ?><?php endif; ?></td>
          <td data-label="Details" class="cell-wrap"><small class="muted"><?= e(mb_strimwidth((string) $l['details'], 0, 160, '…')) ?></small></td>
          <td data-label="IP"><small class="muted"><?= e($l['ip']) ?></small></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php partial('pager', ['pg' => $pg]); ?>
