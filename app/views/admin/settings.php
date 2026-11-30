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
