<?php ob_start(); ?>
<h2>Local outbox</h2>
<p class="muted">Email is in local test mode, so messages are saved on this computer instead of being sent. Open one and use its link. This page only works on this computer and disappears once Microsoft 365 sending is switched on.</p>
<?php if (!$mails): ?>
  <div class="empty-sm"><?= icon('inbox') ?><p>No emails yet. Request a setup or reset link and it will appear here.</p></div>
<?php else: ?>
  <ul class="list">
    <?php foreach ($mails as $m): ?>
      <li class="list-row">
        <a class="list-main" href="<?= e(url('dev/outbox?f=' . rawurlencode($m['f']))) ?>" target="_blank" rel="noopener">
          <strong><?= e($m['subject']) ?></strong>
          <span class="list-title">To <?= e($m['to']) ?> · <?= e(time_ago(date('Y-m-d H:i:s', $m['at']))) ?></span>
        </a>
        <?= icon('arrow-right') ?>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
<p class="muted small"><a class="link" href="<?= e(url('login')) ?>">Back to sign in</a></p>
<?php $inner = ob_get_clean(); require __DIR__ . '/_shell.php'; ?>
