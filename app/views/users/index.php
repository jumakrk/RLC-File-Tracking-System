<?php $invited = array_filter($people, fn ($p) => !$p['password_hash'] && $p['is_active']); ?>
<header class="page-head">
  <div><h1>People</h1><p class="muted">Who holds what, and where to find them.</p></div>
  <div class="page-actions">
    <?php if (can('users.manage')): ?>
      <a class="btn btn-ghost" href="<?= e(url('people' . (input('show') === 'all' ? '' : '?show=all'))) ?>"><?= input('show') === 'all' ? 'Hide inactive' : 'Show inactive' ?></a>
      <a class="btn btn-primary" href="<?= e(url('users/new')) ?>"><?= icon('plus') ?><span>Invite person</span></a>
    <?php endif; ?>
  </div>
</header>

<?php if ($invited && can('users.manage')): ?>
  <section class="card reveal invite-card">
    <header class="card-head"><h2>Waiting to join <span class="pill pill-orange"><?= count($invited) ?></span></h2><span class="muted small">Invitation links last <?= e(ttl_words('invite')) ?></span></header>
    <ul class="list">
      <?php foreach ($invited as $p): ?>
        <li class="list-row">
          <span class="avatar sm place"><?= e(initials($p['name'])) ?></span>
          <span class="list-main"><strong><?= e($p['name']) ?></strong><span class="list-title"><?= e($p['email']) ?> · <?= e($p['role_name']) ?> · invited <?= e(time_ago($p['invited_at'] ?? $p['created_at'])) ?></span></span>
          <span class="list-side">
            <form method="post" action="<?= e(url('users/' . $p['id'] . '/invite')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-ghost"><?= icon('refresh') ?>Resend</button></form>
            <?php if (!is_config_super_admin($p['email'])): ?>
              <form method="post" action="<?= e(url('users/' . $p['id'] . '/cancel-invite')) ?>" data-confirm="The invitation for <?= e($p['email']) ?> will be withdrawn and their link will stop working." data-confirm-title="Cancel invitation" data-confirm-ok="Cancel invitation" data-confirm-cancel="Keep it" data-confirm-danger><?= csrf_field() ?><button class="btn btn-sm btn-danger">Cancel</button></form>
            <?php endif; ?>
          </span>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif; ?>

<form method="get" class="filters card" data-autosubmit>
  <label class="filter-search"><?= icon('search') ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search by name, email or department"></label>
  <?php if (input('show')): ?><input type="hidden" name="show" value="<?= e(input('show')) ?>"><?php endif; ?>
</form>

<div class="people-grid">
  <?php foreach ($people as $i => $p): if (!$p['password_hash'] && $p['is_active']) continue; ?>
    <article class="card person reveal <?= $p['is_active'] ? '' : 'is-inactive' ?>" style="--d:<?= min($i, 16) * 30 ?>ms">
      <div class="person-top">
        <span class="avatar lg role-<?= e($p['role_slug']) ?>"><?= e(initials($p['name'])) ?></span>
        <div>
          <h3><?= e($p['name']) ?></h3>
          <span class="badge badge-role role-<?= e($p['role_slug']) ?>"><?= e($p['role_name']) ?></span>
          <?php if (is_config_super_admin($p['email'])): ?><span class="badge badge-outline" title="Set in config.php"><?= icon('lock', 'ic-xs') ?> Owner</span><?php endif; ?>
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
