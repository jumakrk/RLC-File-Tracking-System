<?php ob_start(); ?>
<div class="empty-state">
  <?= icon('clock') ?>
  <h2>This link has expired or was already used</h2>
  <p class="muted">Links work once and for a limited time. If you were setting up your account, ask an administrator to resend your invitation. If you were resetting your password, request a new link.</p>
  <a href="<?= e(url('forgot-password')) ?>" class="btn btn-primary">Request a new link</a>
  <a href="<?= e(url('login')) ?>" class="link">Back to sign in</a>
</div>
<?php $inner = ob_get_clean(); require __DIR__ . '/_shell.php'; ?>
