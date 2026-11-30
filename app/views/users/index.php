<?php $temp = $_SESSION['temp_password'] ?? null; unset($_SESSION['temp_password']); ?>
<header class="page-head">
  <div><h1>People</h1><p class="muted">Who holds what, and where to find them.</p></div>
  <div class="page-actions">
    <?php if (can('users.manage')): ?>
      <a class="btn btn-ghost" href="<?= e(url('people' . (input('show') === 'all' ? '' : '?show=all'))) ?>"><?= input('show') === 'all' ? 'Hide inactive' : 'Show inactive' ?></a>
      <a class="btn btn-primary" href="<?= e(url('users/new')) ?>"><?= icon('plus') ?><span>Add person</span></a>
    <?php endif; ?>
  </div>
</header>

<?php if ($temp): ?>
  <div class="alert alert-info temp-pw">Temporary password for <strong><?= e($temp['for']) ?></strong>: <code data-copy><?= e($temp['pw']) ?></code> <small>Shown once. Share it in person or by phone, not email.</small></div>
<?php endif; ?>

<form method="get" class="filters card" data-autosubmit>
  <label class="filter-search"><?= icon('search') ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search by name, email or department"></label>
  <?php if (input('show')): ?><input type="hidden" name="show" value="<?= e(input('show')) ?>"><?php endif; ?>
</form>

<div class="people-grid">
  <?php foreach ($people as $i => $p): ?>
    <article class="card person reveal <?= $p['is_active'] ? '' : 'is-inactive' ?>" style="--d:<?= min($i, 16) * 30 ?>ms">
      <div class="person-top">
        <span class="avatar lg role-<?= e($p['role_slug']) ?>"><?= e(initials($p['name'])) ?></span>
        <div>
          <h3><?= e($p['name']) ?></h3>
          <span class="badge badge-role role-<?= e($p['role_slug']) ?>"><?= e($p['role_name']) ?></span>
          <?php if (!$p['is_active']): ?><span class="badge badge-grey">Inactive</span><?php endif; ?>
        </div>
      </div>
      <ul class="person-meta">
        <?php if ($p['department']): ?><li><?= icon('users') ?><?= e($p['department']) ?></li><?php endif; ?>
        <?php if ($p['desk_location']): ?><li><?= icon('pin') ?><?= e($p['desk_location']) ?></li><?php endif; ?>
        <?php if ($p['extension']): ?><li><?= icon('bell') ?>Ext <?= e($p['extension']) ?></li><?php endif; ?>
      </ul>
      <div class="person-foot">
        <a href="<?= e(url('files?where=user:' . $p['id'])) ?>" class="person-count"><strong><?= (int) $p['holding'] ?></strong> file<?= (int) $p['holding'] === 1 ? '' : 's' ?><?php if ($p['overdue']): ?> <em class="text-orange">· <?= (int) $p['overdue'] ?> overdue</em><?php endif; ?></a>
        <?php if (can('users.manage') && ($p['role_slug'] !== 'super_admin' || is_super_admin())): ?>
          <a href="<?= e(url('users/' . $p['id'] . '/edit')) ?>" class="icon-btn sm" aria-label="Edit <?= e($p['name']) ?>"><?= icon('edit') ?></a>
        <?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
</div>
