<?php
$icons = ['found' => 'star', 'taken' => 'check', 'returned' => 'return', 'already' => 'user', 'noop' => 'pin', 'lookup' => 'pin', 'denied' => 'lock', 'unknown' => 'alert'];
$tone = ['found' => 'success', 'taken' => 'success', 'returned' => 'success', 'already' => 'info', 'noop' => 'info', 'lookup' => 'info', 'denied' => 'error', 'unknown' => 'error'][$state] ?? 'info';
$heading = ['found' => 'Missing file found', 'taken' => 'File is now with you', 'returned' => 'Checked in', 'already' => 'Already yours', 'denied' => 'Not allowed', 'unknown' => 'Label not recognised'][$state] ?? 'Scanned';
?>
<section class="scan-result scan-<?= e($tone) ?>">
  <div class="scan-burst"><span class="scan-icon"><?= icon($icons[$state] ?? 'check') ?></span></div>
  <h1><?= e($heading) ?></h1>
  <p class="lead"><?= e($message) ?></p>

  <?php if ($file && $state !== 'denied'): ?>
    <a href="<?= e(url('files/' . $file['id'])) ?>" class="card scan-file">
      <span class="file-no lg"><?= e(file_label($file)) ?></span>
      <strong><?= e($file['title']) ?></strong>
      <span class="muted"><?= e($file['client_name']) ?></span>
      <?php if (!empty($prev) && $state === 'taken'): ?><span class="muted small">Previously: <?= e($prev) ?></span><?php endif; ?>
    </a>
  <?php endif; ?>

  <div class="btn-row center">
    <?php if (in_array($state, ['taken', 'returned'], true)): ?>
      <form method="post" action="<?= e(url('scan/undo')) ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-lg"><?= icon('refresh') ?>Undo</button></form>
    <?php endif; ?>
    <?php if ($file && in_array($state, ['taken', 'already'], true) && can('custody.return')): ?>
      <form method="post" action="<?= e(url('files/' . $file['id'] . '/return')) ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-lg"><?= icon('return') ?>Return to registry</button></form>
    <?php endif; ?>
    <?php if (can('custody.scan')): ?><a href="<?= e(url('scan')) ?>" class="btn btn-primary btn-lg"><?= icon('scan') ?>Scan another</a><?php endif; ?>
  </div>
  <p class="muted small"><?php if (in_array($state, ['taken', 'returned'], true)): ?>Scanned the wrong label? Undo works for <?= (int) setting('undo_window_minutes', 5) ?> minutes.<?php endif; ?></p>
</section>
