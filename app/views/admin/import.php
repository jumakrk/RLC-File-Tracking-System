<header class="page-head">
  <div><h1>Wakili import and sync</h1><p class="muted">Matter details come from Wakili CMS. Custody and location are tracked here.</p></div>
</header>

<div class="grid-file">
  <div class="stack-lg">
    <?php if ($preview): ?>
      <form method="post" action="<?= e(url('import/run')) ?>" class="card stack-lg">
        <?= csrf_field() ?>
        <header class="card-head"><h2>Map columns: <?= e($preview['name']) ?></h2><span class="muted small"><?= number_format($preview['count']) ?> rows</span></header>
        <p class="muted small">Columns were matched to Wakili’s headings automatically. Check them, then import. Existing files are updated by Wakili ID or file number; custody is never overwritten.</p>
        <div class="matrix-wrap">
          <table class="table map-table">
            <thead><tr><?php foreach ($preview['headers'] as $i => $h): ?>
              <th>
                <div class="small muted"><?= e($h) ?></div>
                <select name="map[<?= $i ?>]">
                  <option value="">Ignore</option>
                  <?php foreach ($fields as $fld): ?><option value="<?= e($fld) ?>" <?= ($preview['guess'][$i] ?? null) === $fld ? 'selected' : '' ?>><?= e($fld) ?></option><?php endforeach; ?>
                </select>
              </th>
            <?php endforeach; ?></tr></thead>
            <tbody><?php foreach ($preview['rows'] as $r): ?><tr><?php foreach ($preview['headers'] as $i => $h): ?><td><small><?= e(mb_strimwidth((string) ($r[$i] ?? ''), 0, 60, '…')) ?></small></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
          </table>
        </div>
        <div class="btn-row end">
          <button name="cancel" value="1" class="btn btn-ghost" formnovalidate>Discard</button>
          <button class="btn btn-primary" data-busy="Importing…"><?= icon('upload') ?>Import <?= number_format($preview['count']) ?> rows</button>
        </div>
      </form>
    <?php else: ?>
      <form method="post" action="<?= e(url('import/upload')) ?>" enctype="multipart/form-data" class="card dropzone" data-dropzone>
        <?= csrf_field() ?>
        <?= icon('upload') ?>
        <h2>Upload a Wakili file list</h2>
        <p class="muted">CSV or Excel (.xlsx). Drop it here or choose a file.</p>
        <input type="file" name="file" accept=".csv,.xlsx,.txt" required>
        <button class="btn btn-primary">Upload and preview</button>
      </form>
    <?php endif; ?>

    <section class="card">
      <header class="card-head"><h2>History</h2></header>
      <?php if (!$runs): ?><div class="empty-sm"><p>No imports or syncs yet.</p></div><?php else: ?>
        <table class="table responsive">
          <thead><tr><th>When</th><th>Source</th><th>New</th><th>Updated</th><th>Result</th></tr></thead>
          <tbody><?php foreach ($runs as $r): ?>
            <tr>
              <td data-label="When"><?= e(fmt_datetime($r['started_at'])) ?><br><small class="muted"><?= e($r['name'] ?: 'Scheduled') ?></small></td>
              <td data-label="Source"><?= $r['source'] === 'wakili' ? 'Live sync' : 'File: ' . e($r['message']) ?></td>
              <td data-label="New"><?= (int) $r['created'] ?></td>
              <td data-label="Updated"><?= (int) $r['updated'] ?></td>
              <td data-label="Result"><?= $r['status'] === 'ok' ? '<span class="badge badge-green">OK</span>' : ($r['status'] === 'failed' ? '<span class="badge badge-red" title="' . e($r['message']) . '">Failed</span>' : '<span class="badge badge-grey">Running</span>') ?></td>
            </tr>
          <?php endforeach; ?></tbody>
        </table>
      <?php endif; ?>
    </section>
  </div>

  <aside class="stack-lg">
    <section class="card">
      <header class="card-head"><h2>Live sync</h2><?= setting('wakili_sync_enabled') === '1' ? '<span class="badge badge-green">On</span>' : '<span class="badge badge-grey">Off</span>' ?></header>
      <p class="muted small">Wakili has no API for this account, so a scheduled job signs in with a dedicated read-only Wakili user and reads the Manage Files list (about 37 pages). New files appear here within the sync interval.</p>
      <dl class="details">
        <dt>Last sync</dt><dd><?= $lastSync ? e(fmt_datetime($lastSync)) : 'Never' ?></dd>
        <dt>Account</dt><dd><?= $syncReady ? 'Configured' : '<span class="text-orange">Not set in config.php</span>' ?></dd>
      </dl>
      <?php if (can('sync.manage')): ?>
        <form method="post" action="<?= e(url('sync/run')) ?>"><?= csrf_field() ?><button class="btn btn-primary btn-block" <?= $syncReady ? '' : 'disabled' ?> data-busy="Syncing, about a minute…"><?= icon('refresh') ?>Sync now</button></form>
      <?php endif; ?>
    </section>
    <section class="card">
      <header class="card-head"><h2>Wakili columns recognised</h2></header>
      <p class="muted small">File No, Client, File Name, Date Opened, Responsible Advocate, Assisting Associate, Most Recent Progress, Date Closed, Status. Wakili statuses map to Open, Dormant, Closed or Archived; the original status is kept on each file.</p>
    </section>
  </aside>
</div>
