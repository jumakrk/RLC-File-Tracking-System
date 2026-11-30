<main class="auth-split">
  <section class="auth-showcase">
    <div class="auth-brand">
      <img src="<?= e(asset('img/rlc-logo-colour.png')) ?>" alt="RLC Advocates LLP" class="only-light">
      <img src="<?= e(asset('img/rlc-logo-reversed.png')) ?>" alt="RLC Advocates LLP" class="only-dark">
      <span class="brand-tag">File Tracker</span>
    </div>

    <div class="auth-copy">
      <h1><span class="line"><span>Every file.</span></span><span class="line"><span>Always found.</span></span></h1>
      <p>Scan a label and the file is yours on record. Search once and see exactly whose desk it is on.</p>
    </div>

    <?php partial('scene'); ?>

    <ul class="auth-points">
      <li><?= icon('qr') ?>Scan to take custody in one second</li>
      <li><?= icon('pin') ?>Live location of every file</li>
      <li><?= icon('bell') ?>Requests and missing-file alerts</li>
    </ul>
  </section>

  <section class="auth-form-side">
    <div class="auth-card">
      <div>
        <h2>Welcome back</h2>
        <p class="lede">Sign in with your RLC Advocates LLP work email.</p>
      </div>
      <?php if ($scanPending): ?>
        <div class="auth-note"><?= icon('qr') ?><span>Sign in to finish your scan. The file moves to you straight after.</span></div>
      <?php endif; ?>
      <?php foreach (take_flashes() as $f): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endforeach; ?>

      <form method="post" action="<?= e(url('login')) ?>" class="stack" data-login>
        <?= csrf_field() ?>
        <label class="field-icon">Work email<input type="email" name="email" value="<?= e(old('email')) ?>" autocomplete="username" placeholder="name@rlcadvocates.co.ke" required autofocus><?= icon('user') ?></label>
        <label class="field-icon">Password
          <span class="pw-wrap"><input type="password" name="password" autocomplete="current-password" placeholder="Your password" required><button type="button" class="pw-eye" data-toggle-pw aria-label="Show password"><?= icon('eye') ?></button></span>
          <?= icon('lock') ?>
        </label>
        <div class="auth-row">
          <span class="muted small">Stays signed in for the working day</span>
          <a class="link" href="<?= e(url('forgot-password')) ?>">Forgot password?</a>
        </div>
        <button class="btn btn-primary btn-block btn-lg" data-busy="Signing in…">Sign in <?= icon('arrow-right') ?></button>
      </form>

      <?php if ($setupOpen): ?>
        <div class="auth-note"><?= icon('shield') ?><span>Setting up for the first time? <a class="link" href="<?= e(url('setup')) ?>">Activate the Super Admin account</a></span></div>
      <?php endif; ?>
      <div class="auth-divider">New to the File Tracker?</div>
      <p class="muted small center">An administrator adds you, and you receive an invitation by email to set your password.</p>
    </div>
    <p class="auth-foot">RLC Advocates LLP · Blue Shield Towers, 5th Floor, Upperhill-Hospital Road, Nairobi</p>
  </section>
</main>
<?php clear_old(); ?>
