<?php
$v = fn ($k, $d = '') => old($k, $file[$k] ?? $d);
$action = $file ? url('files/' . $file['id']) : url('files');
?>
<nav class="crumbs"><a href="<?= e(url('files')) ?>">Files</a><span>/</span><span><?= $file ? e(file_label($file)) : 'New' ?></span></nav>
<header class="page-head"><h1><?= e($title) ?></h1></header>

<form method="post" action="<?= e($action) ?>" class="card form-card stack-lg">
  <?= csrf_field() ?>
  <div class="grid-3">
    <label class="span-2">File number<input name="file_no" value="<?= e($v('file_no')) ?>" required placeholder="e.g. 83/1/FW/2020/KA6X"></label>
    <label>Volume<input type="number" name="volume" min="1" value="<?= e($v('volume', 1)) ?>"></label>
  </div>
  <label>Matter title<input name="title" value="<?= e($v('title')) ?>" required placeholder="e.g. Nairobi CMCC No. 6145 of 2011"></label>
  <div class="grid-2">
    <label>Client<input name="client_name" value="<?= e($v('client_name')) ?>"></label>
    <label>Law type <span class="muted">(practice area)</span>
      <input name="practice_area" list="areas" value="<?= e($v('practice_area')) ?>" placeholder="e.g. Litigation - Litigation">
      <datalist id="areas"><?php foreach (practice_areas() as $a): ?><option value="<?= e($a) ?>"><?php endforeach; ?></datalist>
    </label>
  </div>
  <div class="grid-3">
    <label>Responsible advocate
      <select name="advocate_id"><option value="">—</option>
        <?php foreach ($advocates as $a): ?><option value="<?= (int) $a['id'] ?>" <?= (string) $v('advocate_id') === (string) $a['id'] ? 'selected' : '' ?>><?= e($a['name']) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label>Authorizing lawyer
      <input name="authorizing_name" list="lawyers" value="<?= e($v('authorizing_name')) ?>">
      <datalist id="lawyers"><?php foreach ($advocates as $a): ?><option value="<?= e($a['name']) ?>"><?php endforeach; ?></datalist>
    </label>
    <label>Home location <span class="muted">(shelf or cabinet when not out)</span>
      <input name="home_location" list="locs" value="<?= e($v('home_location')) ?>">
      <datalist id="locs"><?php foreach ($locations as $l): ?><option value="<?= e($l['name']) ?>"><?php endforeach; ?></datalist>
    </label>
  </div>
  <div class="grid-3">
    <label>Status
      <select name="status" <?= can('files.status') ? '' : 'disabled' ?>>
        <?php foreach (FILE_STATUSES as $s): ?><option value="<?= $s ?>" <?= $v('status', 'open') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label>Date opened<input type="date" name="opened_on" value="<?= e($v('opened_on')) ?>"></label>
    <label>Wakili file ID<input name="wakili_ref" value="<?= e($v('wakili_ref')) ?>"></label>
  </div>
  <label>Notes<textarea name="notes" rows="3"><?= e($v('notes')) ?></textarea></label>
  <label class="check"><input type="checkbox" name="is_confidential" value="1" <?= $v('is_confidential') ? 'checked' : '' ?>> <span><strong>Confidential.</strong> Only roles allowed to view confidential files (and whoever holds it) can see it.</span></label>
  <div class="btn-row end">
    <a href="<?= e($file ? url('files/' . $file['id']) : url('files')) ?>" class="btn btn-ghost">Cancel</a>
    <button class="btn btn-primary"><?= $file ? 'Save changes' : 'Open file record' ?></button>
  </div>
</form>
<?php clear_old(); ?>
