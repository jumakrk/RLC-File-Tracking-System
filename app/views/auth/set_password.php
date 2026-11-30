<?php
$first = $t['email_verified_at'] === null;
ob_start(); ?>
<h2><?= $first ? 'Welcome, ' . e(explode(' ', trim($t['name']))[0]) : 'Choose a new password' ?></h2>
<p class="muted">
  <?php if ($first): ?>
    Your email <strong><?= e($t['email']) ?></strong> is confirmed. Choose a password to activate your account.
  <?php else: ?>
    Set a new password for <strong><?= e($t['email']) ?></strong>.
  <?php endif; ?>
</p>
<form method="post" action="<?= e(url('password/' . $token)) ?>" class="stack" data-pw-form>
  <?= csrf_field() ?>
  <input type="email" name="username" value="<?= e($t['email']) ?>" autocomplete="username" hidden>
  <label>New password
    <span class="pw-wrap"><input type="password" name="password" autocomplete="new-password" minlength="10" required autofocus data-pw-input><button type="button" class="pw-eye" data-toggle-pw aria-label="Show password"><?= icon('eye') ?></button></span>
  </label>
  <div class="pw-meter" aria-hidden="true"><i data-pw-bar></i></div>
  <small class="muted" data-pw-hint>At least 10 characters, with letters and numbers.</small>
  <label>Confirm password<input type="password" name="confirm" autocomplete="new-password" required></label>
  <button class="btn btn-primary btn-block btn-lg"><?= $first ? 'Activate my account' : 'Save password' ?> <?= icon('arrow-right') ?></button>
</form>
<?php $inner = ob_get_clean(); require __DIR__ . '/_shell.php'; ?>
