<header class="page-head"><h1>My profile</h1></header>
<?php if ($me['must_change_pw']): ?><div class="alert alert-info">You are using a temporary password. Set your own below.</div><?php endif; ?>

<div class="grid-file">
  <form method="post" action="<?= e(url('profile')) ?>" class="card form-card stack-lg">
    <?= csrf_field() ?>
    <div class="person-top">
      <span class="avatar xl"><?= e(initials($me['name'])) ?></span>
      <div><h2><?= e($me['name']) ?></h2><span class="badge badge-role role-<?= e($me['role_slug']) ?>"><?= e($me['role_name']) ?></span> <span class="muted small"><?= e($me['email']) ?></span></div>
    </div>
    <p class="muted small">Colleagues use these to find you when you hold a file they need.</p>
    <div class="grid-3">
      <label>Desk / office<input name="desk_location" value="<?= e($me['desk_location']) ?>"></label>
      <label>Extension<input name="extension" value="<?= e($me['extension']) ?>"></label>
      <label>Phone<input name="phone" value="<?= e($me['phone']) ?>"></label>
    </div>
    <fieldset class="fieldset">
      <legend>Change password</legend>
      <div class="grid-3">
        <label>Current<input type="password" name="current_password" autocomplete="current-password"></label>
        <label>New<input type="password" name="new_password" autocomplete="new-password" minlength="10"></label>
        <label>Confirm<input type="password" name="confirm_password" autocomplete="new-password"></label>
      </div>
    </fieldset>
    <div class="btn-row end"><button class="btn btn-primary">Save</button></div>
  </form>

  <aside class="stack-lg">
    <section class="card">
      <div class="mini-stats">
        <div><strong data-count="<?= (int) $stats['holding'] ?>"><?= (int) $stats['holding'] ?></strong><span>holding</span></div>
        <div><strong data-count="<?= (int) $stats['scans'] ?>"><?= (int) $stats['scans'] ?></strong><span>QR scans</span></div>
        <div><strong data-count="<?= (int) $stats['watching'] ?>"><?= (int) $stats['watching'] ?></strong><span>watching</span></div>
      </div>
    </section>
    <section class="card">
      <header class="card-head"><h2>Files you watch</h2></header>
      <?php if (!$watched): ?><div class="empty-sm"><p>Watch a file to be told whenever it moves.</p></div><?php else: ?>
        <ul class="list"><?php foreach ($watched as $w): ?><li class="list-row"><a class="list-main" href="<?= e(url('files/' . $w['id'])) ?>"><span class="file-no"><?= e(file_label($w)) ?></span><span class="list-title"><?= e($w['title']) ?></span></a></li><?php endforeach; ?></ul>
      <?php endif; ?>
    </section>
  </aside>
</div>
