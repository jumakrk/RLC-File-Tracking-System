<?php
$verbs = [
    'created'   => ['Opened record', 'plus', 'blue'],
    'scan_take' => ['Scanned out', 'qr', 'orange'],
    'take'      => ['Taken', 'handoff', 'orange'],
    'transfer'  => ['Handed over', 'handoff', 'blue'],
    'return'    => ['Checked in', 'return', 'green'],
    'undo'      => ['Scan undone', 'refresh', 'grey'],
    'status'    => ['Status changed', 'edit', 'grey'],
    'missing'   => ['Reported missing', 'alert', 'red'],
    'found'     => ['Found', 'star', 'green'],
];
?>
<?php if (!$items): ?>
  <div class="empty-sm"><?= icon('clock') ?><p>No movements yet.</p></div>
<?php else: ?>
<ol class="timeline">
  <?php foreach ($items as $m):
    [$verb, $ic, $tone] = $verbs[$m['action']] ?? [ucfirst($m['action']), 'arrow-right', 'grey'];
    $to = $m['to_name'] ?? null;
    $dest = $to ?: ($m['location'] ?? null);
  ?>
    <li class="tl-item tl-<?= $tone ?>">
      <span class="tl-dot"><?= icon($ic) ?></span>
      <div class="tl-body">
        <p>
          <?php if (!empty($showFile)): ?><a href="<?= e(url('files/' . $m['file_id'])) ?>" class="file-no"><?= e(file_label($m)) ?></a> <?php endif; ?>
          <strong><?= e($verb) ?></strong>
          <?php if ($m['from_name'] ?? null): ?>from <?= e($m['from_name']) ?><?php endif; ?>
          <?php if ($dest && !in_array($m['action'], ['status', 'missing', 'found'], true)): ?> → <?= e($dest) ?><?php endif; ?>
          <?php if ($m['action'] === 'missing' && $m['location']): ?><span class="muted">(last at <?= e($m['location']) ?>)</span><?php endif; ?>
          <?php if ($m['action'] === 'status' && $m['note']): ?><span class="muted"><?= e($m['note']) ?></span><?php endif; ?>
        </p>
        <small class="muted">
          <time datetime="<?= e($m['created_at']) ?>" title="<?= e(fmt_datetime($m['created_at'])) ?>"><?= e(time_ago($m['created_at'])) ?></time>
          <?php if (($m['by_name'] ?? null) && $m['by_name'] !== $to): ?> · by <?= e($m['by_name']) ?><?php endif; ?>
          <?php if ($m['method'] === 'qr'): ?> · <span class="chip-xs">QR</span><?php endif; ?>
          <?php if ($m['note'] && $m['action'] !== 'status'): ?> · “<?= e($m['note']) ?>”<?php endif; ?>
        </small>
      </div>
    </li>
  <?php endforeach; ?>
</ol>
<?php endif; ?>
