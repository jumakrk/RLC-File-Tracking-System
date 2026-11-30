<?php /* Shared frame for the small auth pages (forgot, set password, setup, invalid link). */ ?>
<main class="auth-wrap">
  <div class="auth-card card">
    <a href="<?= e(url('login')) ?>" class="auth-logo-link">
      <img src="<?= e(asset('img/rlc-logo-colour.png')) ?>" alt="RLC Advocates LLP" class="auth-logo only-light">
      <img src="<?= e(asset('img/rlc-logo-reversed.png')) ?>" alt="RLC Advocates LLP" class="auth-logo only-dark">
    </a>
    <?php foreach (take_flashes() as $f): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endforeach; ?>
    <?= $inner ?>
    <?php if (function_exists('outbox_allowed') && outbox_allowed() && !str_contains((string) ($_SERVER['REQUEST_URI'] ?? ''), 'dev/outbox')): ?>
      <div class="auth-note"><?= icon('inbox') ?><span>Local test mode: emails are not really sent. <a class="link" href="<?= e(url('dev/outbox')) ?>">Open the local outbox</a></span></div>
    <?php endif; ?>
  </div>
</main>
