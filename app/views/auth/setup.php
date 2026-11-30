<?php ob_start(); ?>
<h2>Super Admin setup</h2>
<p class="muted">Enter the email address listed as a Super Admin on the server. A setup link goes to that inbox only; nothing happens for any other address.</p>
<form method="post" action="<?= e(url('setup')) ?>" class="stack">
  <?= csrf_field() ?>
  <label>Full name<input name="name" autocomplete="name" required autofocus></label>
  <label>Work email<input type="email" name="email" autocomplete="username" required></label>
  <button class="btn btn-primary btn-block btn-lg">Send setup link</button>
</form>
<p class="muted small"><a class="link" href="<?= e(url('login')) ?>">Back to sign in</a></p>
<?php $inner = ob_get_clean(); require __DIR__ . '/_shell.php'; ?>
