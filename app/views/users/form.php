<?php $v = fn ($k, $d = '') => old($k, $user[$k] ?? $d); ?>
<nav class="crumbs"><a href="<?= e(url('people')) ?>">People</a><span>/</span><span><?= $user ? e($user['name']) : 'New' ?></span></nav>
<header class="page-head"><h1><?= e($title) ?></h1></header>

<form method="post" action="<?= e($user ? url('users/' . $user['id']) : url('users')) ?>" class="card form-card stack-lg">
  <?= csrf_field() ?>
  <div class="grid-2">
    <label>Full name<input name="name" value="<?= e($v('name')) ?>" required></label>
    <label>Work email<input type="email" name="email" value="<?= e($v('email')) ?>" required></label>
  </div>
  <div class="grid-3">
    <label>Department<input name="department" value="<?= e($v('department')) ?>" placeholder="e.g. Litigation"></label>
    <label>Desk / office<input name="desk_location" value="<?= e($v('desk_location')) ?>" placeholder="e.g. 5th Floor, Room 4"></label>
    <label>Extension<input name="extension" value="<?= e($v('extension')) ?>"></label>
  </div>
  <label>Phone<input name="phone" value="<?= e($v('phone')) ?>"></label>

  <fieldset class="fieldset">
    <legend>Role</legend>
    <?php if ($roles): ?>
      <div class="role-picker">
        <?php foreach ($roles as $r): ?>
          <label class="role-opt role-<?= e($r['slug']) ?>">
            <input type="radio" name="role_id" value="<?= (int) $r['id'] ?>" <?= (string) $v('role_id', $user ? '' : (string) array_column($roles, 'id', 'slug')['user']) === (string) $r['id'] ? 'checked' : '' ?>>
            <span><?= e($r['name']) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="muted"><?= icon('lock', 'ic-xs') ?> Only the Super Admin can assign or change roles. <?= $user ? '' : 'New people start as User.' ?></p>
    <?php endif; ?>
  </fieldset>

  <div class="grid-2">
    <label><?= $user ? 'Reset password' : 'Temporary password' ?> <span class="muted">(leave blank to <?= $user ? 'keep' : 'generate one' ?>)</span><input type="text" name="password" autocomplete="new-password" minlength="10"></label>
    <?php if ($user && (int) $user['id'] !== (int) current_user()['id']): ?>
      <label class="check self-end"><input type="checkbox" name="is_active" value="1" <?= $v('is_active', 1) ? 'checked' : '' ?>> <span>Account active</span></label>
    <?php endif; ?>
  </div>
  <div class="btn-row end">
    <a href="<?= e(url('people')) ?>" class="btn btn-ghost">Cancel</a>
    <button class="btn btn-primary"><?= $user ? 'Save' : 'Add person' ?></button>
  </div>
</form>
<?php clear_old(); ?>
