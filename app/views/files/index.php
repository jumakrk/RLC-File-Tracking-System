<?php
$isMine = ($f['where'] ?? '') === 'me';
$chips = [
    ''         => 'All',
    'registry' => 'In registry',
    'out'      => 'Checked out',
    'overdue'  => 'Overdue',
    'me'       => 'With me',
    'missing'  => 'Missing',
];
?>
<header class="page-head">
  <div>
    <h1><?= $isMine ? 'Files with you' : (($f['where'] ?? '') === 'missing' ? 'Missing files' : 'Files') ?></h1>
    <p class="muted"><?= number_format($pg['total']) ?> file<?= $pg['total'] === 1 ? '' : 's' ?><?= $f['q'] !== '' ? ' matching “' . e($f['q']) . '”' : '' ?></p>
  </div>
  <div class="page-actions">
    <?php if (can('reports.view')): ?><a class="btn btn-ghost" href="<?= e(url('reports/export' . query_with(['type' => 'files']))) ?>"><?= icon('download') ?><span>Export</span></a><?php endif; ?>
    <?php if (can('files.create')): ?><a class="btn btn-primary" href="<?= e(url('files/new')) ?>"><?= icon('plus') ?><span>New file</span></a><?php endif; ?>
  </div>
</header>

<form class="filters card" method="get" action="<?= e(url('files')) ?>" data-autosubmit>
  <label class="filter-search"><?= icon('search') ?><input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="File number, client, matter, advocate…" autocomplete="off"></label>
  <select name="status" aria-label="Status">
    <option value="">Any status</option>
    <?php foreach (FILE_STATUSES as $s): ?><option value="<?= $s ?>" <?= $f['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
  </select>
  <select name="advocate" aria-label="Advocate">
    <option value="">Any advocate</option>
    <?php foreach ($advocates as $a): ?><option <?= $f['advocate'] === $a ? 'selected' : '' ?>><?= e($a) ?></option><?php endforeach; ?>
  </select>
  <select name="where" aria-label="Held by">
    <option value="">Anywhere</option>
    <?php foreach ($chips as $k => $v): if ($k === '') continue; ?><option value="<?= $k ?>" <?= $f['where'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
    <optgroup label="Held by">
      <?php foreach ($holders as $h): ?><option value="user:<?= (int) $h['id'] ?>" <?= $f['where'] === 'user:' . $h['id'] ? 'selected' : '' ?>><?= e($h['name']) ?></option><?php endforeach; ?>
    </optgroup>
  </select>
  <select name="sort" aria-label="Sort">
    <?php foreach (['recent' => 'Recently active', 'file_no' => 'File number', 'client' => 'Client A–Z', 'opened' => 'Newest opened', 'due' => 'Due back soonest'] as $k => $v): ?>
      <option value="<?= $k ?>" <?= $f['sort'] === $k ? 'selected' : '' ?>><?= $v ?></option>
    <?php endforeach; ?>
  </select>
</form>

<div class="chips">
  <?php foreach ($chips as $k => $v): ?>
    <a href="<?= e(url('files' . query_with(['where' => $k, 'page' => null]))) ?>" class="chip <?= $k === 'missing' ? 'chip-danger' : '' ?> <?= $f['where'] === $k ? 'is-on' : '' ?>"><?= e($v) ?></a>
  <?php endforeach; ?>
</div>

<?php if (!$files): ?>
  <div class="empty-state card">
    <?= icon('search') ?>
    <h2>No files found</h2>
    <p class="muted">Try part of the file number (for example <b>83/1</b>), the client’s name or a word from the matter title.</p>
  </div>
<?php else: ?>
  <div class="table-card card">
    <table class="table responsive">
      <thead><tr><th>File</th><th>Client</th><th>Where it is</th><th>Advocate</th><th>Status</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($files as $i => $file): ?>
          <tr class="reveal-row" style="--d:<?= min($i, 12) * 25 ?>ms">
            <td data-label="File">
              <a href="<?= e(url('files/' . $file['id'])) ?>" class="cell-file">
                <span class="file-no"><?= e(file_label($file)) ?><?= $file['is_confidential'] ? ' ' . icon('lock', 'ic-xs') : '' ?></span>
                <span class="cell-title"><?= e($file['title']) ?></span>
              </a>
            </td>
            <td data-label="Client"><?= e($file['client_name']) ?></td>
            <td data-label="Where"><?php partial('where', ['file' => $file]); ?></td>
            <td data-label="Advocate"><?= e($file['advocate_name']) ?></td>
            <td data-label="Status"><?= status_badge($file['status']) ?></td>
            <td class="cell-actions">
              <?php if (can('custody.scan') && (int) $file['current_holder_id'] !== (int) current_user()['id']): ?>
                <button class="btn btn-sm btn-ghost" data-action="<?= e(url('files/' . $file['id'] . '/take')) ?>" data-confirm="Take <?= e(file_label($file)) ?> into your custody? The current holder will be notified." data-confirm-title="Take this file" data-confirm-ok="Take file">Take</button>
              <?php elseif ((int) $file['current_holder_id'] === (int) current_user()['id'] && can('custody.return')): ?>
                <button class="btn btn-sm btn-ghost" data-action="<?= e(url('files/' . $file['id'] . '/return')) ?>" data-confirm="Check <?= e(file_label($file)) ?> back in to the registry?" data-confirm-title="Return to registry" data-confirm-ok="Check in">Return</button>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php partial('pager', ['pg' => $pg]); ?>
<?php endif; ?>
