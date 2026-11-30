<header class="page-head">
  <div><h1>Print QR labels</h1><p class="muted"><?= number_format($unprinted) ?> file<?= $unprinted === 1 ? '' : 's' ?> have never had a label printed.</p></div>
</header>

<form class="filters card" method="get" action="<?= e(url('labels')) ?>" data-autosubmit>
  <label class="filter-search"><?= icon('search') ?><input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Filter by file number, client…"></label>
  <select name="status"><option value="">Any status</option><?php foreach (FILE_STATUSES as $s): ?><option value="<?= $s ?>" <?= $f['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select>
  <label class="check"><input type="checkbox" name="unprinted" value="1" <?= $onlyNew ? 'checked' : '' ?>> Not yet printed</label>
</form>

<form method="get" action="<?= e(url('labels/print')) ?>" target="_blank" class="card table-card" data-label-form>
  <div class="label-toolbar">
    <label class="check"><input type="checkbox" data-check-all> Select all on this page</label>
    <span class="muted small" data-selected-count>0 selected</span>
    <span class="spacer"></span>
    <label>Layout
      <select name="layout">
        <option value="a4">A4 paper, 2 labels per page (180 x 100 mm)</option>
        <option value="single">One label per page (label printer, 180 x 100 mm)</option>
      </select>
    </label>
    <label title="On a part-used A4 sheet, skip the top label">Skip top label <input type="number" name="skip" min="0" max="1" value="0" class="w-xs"></label>
    <input type="hidden" name="ids" value="">
    <button class="btn btn-primary" disabled data-print-btn><?= icon('printer') ?>Print selected</button>
  </div>
  <table class="table">
    <thead><tr><th class="w-check"></th><th>File</th><th>Client</th><th>Status</th><th>Label</th></tr></thead>
    <tbody>
      <?php foreach ($files as $file): ?>
        <tr>
          <td><input type="checkbox" value="<?= (int) $file['id'] ?>" data-pick aria-label="Select <?= e(file_label($file)) ?>"></td>
          <td><span class="file-no"><?= e(file_label($file)) ?></span><div class="cell-title"><?= e($file['title']) ?></div></td>
          <td><?= e($file['client_name']) ?></td>
          <td><?= status_badge($file['status']) ?></td>
          <td><?= $file['label_printed_at'] ? '<span class="muted small">' . e(fmt_date($file['label_printed_at'])) . '</span>' : '<span class="badge badge-orange">New</span>' ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</form>
<?php partial('pager', ['pg' => $pg]); ?>
