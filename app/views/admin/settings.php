<?php $registry = ''; foreach ($locations as $l) if ($l['is_registry']) $registry = $l['name']; ?>
<header class="page-head"><h1>Settings</h1></header>
<form method="post" action="<?= e(url('settings')) ?>" class="card form-card stack-lg">
  <?= csrf_field() ?>
  <div class="grid-2">
    <label>Files are overdue after (days)<input type="number" name="overdue_days" min="1" max="90" value="<?= e(setting('overdue_days', 7)) ?>"></label>
    <label>Scan undo window (minutes)<input type="number" name="undo_window_minutes" min="1" max="60" value="<?= e(setting('undo_window_minutes', 5)) ?>"></label>
  </div>
  <div class="grid-2">
    <label>Storage locations <span class="muted">(one per line)</span><textarea name="locations" rows="7"><?= e(implode("\n", array_column($locations, 'name'))) ?></textarea></label>
    <label>Practice areas <span class="muted">(one per line)</span><textarea name="practice_areas" rows="7"><?= e(setting('practice_areas', '')) ?></textarea></label>
  </div>
  <label>Main registry <span class="muted">(where checked-in files go by default)</span>
    <select name="registry"><?php foreach ($locations as $l): ?><option <?= $l['name'] === $registry ? 'selected' : '' ?>><?= e($l['name']) ?></option><?php endforeach; ?></select>
  </label>
  <?php if (can('sync.manage')): ?>
    <label class="check"><input type="checkbox" name="wakili_sync_enabled" value="1" <?= setting('wakili_sync_enabled') === '1' ? 'checked' : '' ?>> <span><strong>Enable scheduled Wakili sync.</strong> Requires the cron job and sync account described in the README.</span></label>
  <?php endif; ?>
  <div class="btn-row end"><button class="btn btn-primary">Save settings</button></div>
</form>

<?php
$mail = config('mail', []);
$driver = $mail['driver'] ?? 'log';
$admins = config_super_admins();
?>
<section class="card form-card stack">
  <header class="card-head"><h2>Email</h2>
    <?php if ($driver === 'graph' && mail_driver_ready()): ?><span class="badge badge-green">Microsoft 365</span>
    <?php elseif ($driver === 'graph'): ?><span class="badge badge-red">Microsoft 365: incomplete</span>
    <?php else: ?><span class="badge badge-amber">Local test mode</span><?php endif; ?>
  </header>
  <?php if ($driver === 'log'): ?>
    <p class="muted small">Emails are saved to <code>storage/mail/</code> instead of being sent. Switch <code>'mail' =&gt; ['driver' =&gt; 'graph']</code> in <code>config/config.php</code> once Microsoft 365 is set up (see the README).</p>
  <?php else: ?>
    <dl class="details">
      <dt>Sends as</dt><dd><?= e($mail['from'] ?? 'not set') ?></dd>
      <dt>Tenant</dt><dd><?= !empty($mail['graph']['tenant_id']) ? 'Configured' : '<span class="text-orange">Missing</span>' ?></dd>
      <dt>App registration</dt><dd><?= !empty($mail['graph']['client_id']) && !empty($mail['graph']['client_secret']) ? 'Configured' : '<span class="text-orange">Missing</span>' ?></dd>
    </dl>
  <?php endif; ?>
  <form method="post" action="<?= e(url('settings/test-email')) ?>"><?= csrf_field() ?><button class="btn btn-ghost" data-busy="Sending…"><?= icon('bell') ?>Send a test email to me</button></form>
</section>

<section class="card form-card stack">
  <header class="card-head"><h2>Super Admins</h2><span class="badge badge-outline"><?= icon('lock', 'ic-xs') ?> config.php</span></header>
  <p class="muted small">These addresses are always Super Admin and cannot be demoted or deactivated in the app. To change them, edit <code>'super_admins'</code> in <code>config/config.php</code> on the server.</p>
  <?php if (!$admins): ?><div class="alert alert-error">No Super Admin email is configured.</div><?php else: ?>
    <ul class="list"><?php foreach ($admins as $a):
      $u = row('SELECT name, password_hash FROM users WHERE email = ?', [$a]); ?>
      <li class="list-row"><span class="list-main"><strong><?= e($u['name'] ?? $a) ?></strong><span class="list-title"><?= e($a) ?></span></span>
        <?= $u && $u['password_hash'] ? '<span class="badge badge-green">Active</span>' : '<span class="badge badge-amber">Not set up yet</span>' ?></li>
    <?php endforeach; ?></ul>
  <?php endif; ?>
</section>
