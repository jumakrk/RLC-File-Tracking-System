<div class="empty-state <?= current_user() ? '' : 'auth-wrap' ?>">
  <div class="empty-code"><?= (int) $code ?></div>
  <h1><?= e($title) ?></h1>
  <p class="muted"><?= e($message ?: 'Please go back and try again.') ?></p>
  <a href="<?= e(url('')) ?>" class="btn btn-primary">Back to dashboard</a>
</div>
