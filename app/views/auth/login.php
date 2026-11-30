<main class="auth-split">
  <section class="auth-hero">
    <div class="auth-hero-inner">
      <img src="<?= e(asset('img/rlc-logo-reversed.png')) ?>" alt="RLC Advocates LLP" class="auth-hero-logo">
      <h1 class="display">Every file.<br><span class="accent">Always found.</span></h1>
      <p>Scan a label and the file is yours on record. Search once and see exactly whose desk it is on.</p>
      <ul class="auth-points">
        <li><?= icon('qr') ?>Scan to take custody in one second</li>
        <li><?= icon('pin') ?>Live location of every file and volume</li>
        <li><?= icon('bell') ?>Requests, reminders and overdue alerts</li>
      </ul>
    </div>
    <div class="auth-orbs" aria-hidden="true"><i></i><i></i><i></i></div>
  </section>
  <section class="auth-form-side">
    <div class="auth-card">
      <img src="<?= e(asset('img/rlc-logo-colour.png')) ?>" alt="RLC Advocates LLP" class="auth-logo only-light only-mobile-logo">
      <img src="<?= e(asset('img/rlc-logo-reversed.png')) ?>" alt="RLC Advocates LLP" class="auth-logo only-dark only-mobile-logo">
      <h2>Sign in</h2>
      <?php if ($scanPending): ?>
        <div class="alert alert-info"><?= icon('qr') ?> Sign in to finish your scan. The file will move to you straight after.</div>
      <?php endif; ?>
      <?php foreach (take_flashes() as $f): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endforeach; ?>
      <form method="post" action="<?= e(url('login')) ?>" class="stack">
        <?= csrf_field() ?>
        <label>Work email<input type="email" name="email" value="<?= e(old('email')) ?>" autocomplete="username" required autofocus></label>
        <label>Password
          <span class="pw-wrap"><input type="password" name="password" autocomplete="current-password" required><button type="button" class="pw-eye" data-toggle-pw aria-label="Show password"><?= icon('eye') ?></button></span>
        </label>
        <button class="btn btn-primary btn-block btn-lg">Sign in <?= icon('arrow-right') ?></button>
      </form>
      <p class="muted small">Forgot your password? Ask an administrator to reset it.</p>
    </div>
    <p class="auth-foot">RLC Advocates LLP · Blue Shield Towers, 5th Floor, Upperhill-Hospital Road, Nairobi</p>
  </section>
</main>
<?php clear_old(); ?>
