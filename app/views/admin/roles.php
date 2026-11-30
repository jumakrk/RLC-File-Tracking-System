<?php $groups = []; foreach ($perms as $p) $groups[$p['group_name']][] = $p; ?>
<header class="page-head">
  <div><h1>Roles and permissions</h1><p class="muted">Only the Super Admin sees this page. Super Admin always has every permission.</p></div>
</header>

<div class="role-cards">
  <?php foreach ($roles as $r): ?>
    <div class="card role-card role-<?= e($r['slug']) ?>">
      <span class="badge badge-role role-<?= e($r['slug']) ?>"><?= e($r['name']) ?></span>
      <p class="muted small"><?= e($r['description']) ?></p>
      <strong><?= (int) $r['people'] ?></strong> <span class="muted small">active <?= (int) $r['people'] === 1 ? 'person' : 'people' ?></span>
    </div>
  <?php endforeach; ?>
</div>

<form method="post" action="<?= e(url('roles')) ?>" class="card table-card">
  <?= csrf_field() ?>
  <div class="matrix-wrap">
    <table class="table matrix">
      <thead>
        <tr><th>Permission</th><?php foreach ($roles as $r): ?><th class="center"><?= e($r['name']) ?></th><?php endforeach; ?></tr>
      </thead>
      <tbody>
        <?php foreach ($groups as $g => $list): ?>
          <tr class="matrix-group"><td colspan="<?= count($roles) + 1 ?>"><?= e($g) ?></td></tr>
          <?php foreach ($list as $p): ?>
            <tr>
              <td><?= e($p['name']) ?><br><code class="muted small"><?= e($p['slug']) ?></code></td>
              <?php foreach ($roles as $r): $locked = $r['slug'] === 'super_admin'; ?>
                <td class="center">
                  <label class="switch <?= $locked ? 'is-locked' : '' ?>">
                    <input type="checkbox" name="<?= $locked ? '' : 'grant[' . (int) $r['id'] . '][' . (int) $p['id'] . ']' ?>" value="1" <?= $locked || isset($grants[$r['id']][$p['id']]) ? 'checked' : '' ?> <?= $locked ? 'disabled' : '' ?> aria-label="<?= e($r['name'] . ': ' . $p['name']) ?>">
                    <span></span>
                  </label>
                </td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="sticky-save"><span class="muted small">Changes apply on each person’s next page load.</span><button class="btn btn-primary"><?= icon('check') ?>Save permissions</button></div>
</form>
