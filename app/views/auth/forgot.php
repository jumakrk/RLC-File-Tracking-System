<?php ob_start(); ?>
<h2>Reset your password</h2>
<p class="muted">Enter your work email and we will send you a link to choose a new password.</p>
<form method="post" action="<?= e(url('forgot-password')) ?>" class="stack">
  <?= csrf_field() ?>
  <label>Work email<input type="email" name="email" autocomplete="username" required autofocus></label>
  <button class="btn btn-primary btn-block btn-lg">Send reset link</button>
</form>
<p class="muted small"><a class="link" href="<?= e(url('login')) ?>">Back to sign in</a></p>
<?php $inner = ob_get_clean(); require __DIR__ . '/_shell.php'; ?>
