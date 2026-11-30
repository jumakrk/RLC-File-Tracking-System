<?php
$v = fn ($k, $d = '') => old($k, $user[$k] ?? $d);
$locked = $user && is_config_super_admin($user['email']);
$joined = $user && $user['password_hash'];
?>
<nav class="crumbs"><a href="<?= e(url('people')) ?>">People</a><span>/</span><span><?= $user ? e($user['name']) : 'Invite' ?></span></nav>
<header class="page-head">
  <div>
    <h1><?= $user ? e($title) : 'Invite a person' ?></h1>
    <?php if (!$user): ?><p class="muted">They receive an email to confirm their address and choose a password. Nobody sees or shares a password.</p><?php endif; ?>
  </div>
</header>

<?php if ($locked): ?>
  <div class="alert alert-info"><?= icon('lock') ?><span>This is a Super Admin set in <code>config/config.php</code>. Their role, email and active status can only be changed in that file on the server.</span></div>
<?php endif; ?>

<form method="post" action="<?= e($user ? url('users/' . $user['id']) : url('users')) ?>" class="card form-card stack-lg">
  <?= csrf_field() ?>
  <div class="grid-2">
    <label>Full name<input name="name" value="<?= e($v('name')) ?>" required></label>
    <label>Work email<input type="email" name="email" value="<?= e($v('email')) ?>" required <?= $locked ? 'readonly' : '' ?>></label>
  </div>
  <div class="grid-3">
    <label>Department<input name="department" value="<?= e($v('department')) ?>" placeholder="e.g. Litigation"></label>
    <label>Desk / office<input name="desk_location" value="<?= e($v('desk_location')) ?>" placeholder="e.g. 5th Floor, Room 4"></label>
    <label>Extension<input name="extension" value="<?= e($v('extension')) ?>"></label>
  </div>
  <label>Phone<input name="phone" value="<?= e($v('phone')) ?>"></label>

  <fieldset class="fieldset">
    <legend>Role</legend>
    <?php if ($roles && !$locked): ?>
      <div class="role-picker">
        <?php foreach ($roles as $r): ?>
          <label class="role-opt role-<?= e($r['slug']) ?>">
            <input type="radio" name="role_id" value="<?= (int) $r['id'] ?>" <?= (string) $v('role_id', $user ? '' : (string) (array_column($roles, 'id', 'slug')['advocate'] ?? '')) === (string) $r['id'] ? 'checked' : '' ?>>
            <span><?= e($r['name']) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
    <?php elseif ($locked): ?>
      <p class="muted"><?= icon('lock', 'ic-xs') ?> Super Admin (fixed by config.php).</p>
    <?php else: ?>
      <p class="muted"><?= icon('lock', 'ic-xs') ?> Only the Super Admin can assign or change roles. <?= $user ? '' : 'New people start as Read Only (they can look but not move files) until the Super Admin assigns their role.' ?></p>
    <?php endif; ?>
  </fieldset>

  <?php if ($user && (int) $user['id'] !== (int) current_user()['id'] && !$locked): ?>
    <label class="check"><input type="checkbox" name="is_active" value="1" <?= $v('is_active', 1) ? 'checked' : '' ?>> <span><strong>Account active.</strong> Untick to block sign-in immediately (for example when someone leaves the firm).</span></label>
  <?php endif; ?>

  <div class="btn-row end">
    <a href="<?= e(url('people')) ?>" class="btn btn-ghost">Cancel</a>
    <button class="btn btn-primary"><?= $user ? 'Save' : 'Send invitation' ?> <?= $user ? '' : icon('arrow-right') ?></button>
  </div>
</form>

<?php if ($user): ?>
  <section class="card form-card account-access">
    <header class="card-head"><h2>Sign-in</h2></header>
    <?php if ($joined): ?>
      <p class="muted small">Joined <?= e(fmt_date($user['email_verified_at'] ?? $user['created_at'])) ?><?= $user['last_login_at'] ? ' · last signed in ' . e(time_ago($user['last_login_at'])) : '' ?>. Passwords are never visible to administrators.</p>
      <form method="post" action="<?= e(url('users/' . $user['id'] . '/send-reset')) ?>" data-confirm="Email <?= e($user['email']) ?> a link to choose a new password? Their current password keeps working until they use it." data-confirm-title="Send reset link" data-confirm-ok="Send link"><?= csrf_field() ?><button class="btn btn-ghost"><?= icon('lock') ?>Email a password reset link</button></form>
    <?php else: ?>
      <p class="muted small">Invited <?= e(time_ago($user['invited_at'] ?? $user['created_at'])) ?>, not joined yet.</p>
      <form method="post" action="<?= e(url('users/' . $user['id'] . '/invite')) ?>"><?= csrf_field() ?><button class="btn btn-ghost"><?= icon('refresh') ?>Resend invitation</button></form>
    <?php endif; ?>
  </section>
<?php endif; ?>
<?php clear_old(); ?>
