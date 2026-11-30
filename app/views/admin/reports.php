<?php $totalStatus = max(1, array_sum(array_column($byStatus, 'n'))); ?>
<header class="page-head">
  <div><h1>Reports</h1><p class="muted">Snapshot as at <?= e(fmt_datetime(date('Y-m-d H:i:s'))) ?></p></div>
  <div class="page-actions">
    <a class="btn btn-ghost" href="<?= e(url('reports/export?type=files')) ?>"><?= icon('download') ?>All files (CSV)</a>
    <a class="btn btn-ghost" href="<?= e(url('reports/export?type=movements&days=90')) ?>"><?= icon('download') ?>Movements, 90 days</a>
  </div>
</header>

<div class="grid-dash">
  <section class="card card-wide <?= $missing ? 'card-alert' : '' ?>">
    <header class="card-head"><h2>Missing files <span class="pill pill-red"><?= count($missing) ?></span></h2><a class="link" href="<?= e(url('files?where=missing')) ?>">Open list <?= icon('arrow-right') ?></a></header>
    <?php if (!$missing): ?><div class="empty-sm"><?= icon('check') ?><p>No files are reported missing.</p></div><?php else: ?>
      <table class="table responsive">
        <thead><tr><th>File</th><th>Last known</th><th>Reported</th><th>Note</th></tr></thead>
        <tbody><?php foreach ($missing as $m): ?>
          <tr>
            <td data-label="File"><a class="cell-file" href="<?= e(url('files/' . $m['id'])) ?>"><span class="file-no"><?= e(file_label($m)) ?></span><span class="cell-title"><?= e($m['title']) ?></span></a></td>
            <td data-label="Last known"><?= e($m['last_holder'] ?: ($m['current_location'] ?: registry_name())) ?></td>
            <td data-label="Reported"><?= e(fmt_date($m['missing_since'])) ?><br><small class="muted">by <?= e($m['reporter'] ?: 'unknown') ?> · <?= e(time_ago($m['missing_since'])) ?></small></td>
            <td data-label="Note" class="cell-wrap"><small class="muted"><?= e($m['missing_note'] ?: '—') ?></small></td>
          </tr>
        <?php endforeach; ?></tbody>
      </table>
    <?php endif; ?>
  </section>

  <section class="card card-wide">
    <header class="card-head"><h2>Overdue files <span class="pill pill-orange"><?= count($overdue) ?></span></h2><span class="muted small">Out longer than <?= (int) setting('overdue_days', 7) ?> days</span></header>
    <?php if (!$overdue): ?><div class="empty-sm"><?= icon('check') ?><p>Nothing overdue.</p></div><?php else: ?>
      <table class="table responsive">
        <thead><tr><th>File</th><th>Held by</th><th>Out since</th><th>Days late</th></tr></thead>
        <tbody><?php foreach ($overdue as $o): ?>
          <tr>
            <td data-label="File"><a class="cell-file" href="<?= e(url('files/' . $o['id'])) ?>"><span class="file-no"><?= e(file_label($o)) ?></span><span class="cell-title"><?= e($o['title']) ?></span></a></td>
            <td data-label="Held by"><?= e($o['holder']) ?></td>
            <td data-label="Out since"><?= e(fmt_date($o['checked_out_at'])) ?></td>
            <td data-label="Days late"><span class="badge badge-red"><?= max(1, (int) floor((time() - strtotime($o['due_back_at'])) / 86400)) ?></span></td>
          </tr>
        <?php endforeach; ?></tbody>
      </table>
    <?php endif; ?>
  </section>

  <section class="card">
    <header class="card-head"><h2>Files by status</h2></header>
    <div class="stackbar"><?php foreach ($byStatus as $s): ?><i class="sb-<?= e($s['status']) ?>" style="--w:<?= round($s['n'] / $totalStatus * 100, 1) ?>%" title="<?= e(ucfirst($s['status'])) ?>: <?= (int) $s['n'] ?>"></i><?php endforeach; ?></div>
    <ul class="legend"><?php foreach ($byStatus as $s): ?><li><i class="sb-<?= e($s['status']) ?>"></i><?= e(ucfirst($s['status'])) ?> <strong><?= number_format((int) $s['n']) ?></strong></li><?php endforeach; ?></ul>
    <p class="muted small"><?= number_format($noLabel) ?> files still need a QR label. <?php if (can('labels.print')): ?><a class="link" href="<?= e(url('labels?unprinted=1')) ?>">Print them</a><?php endif; ?></p>
  </section>

  <section class="card">
    <header class="card-head"><h2>Practice areas</h2></header>
    <?php $top = max(1, (int) ($byArea[0]['n'] ?? 1)); ?>
    <ul class="hbar-list"><?php foreach ($byArea as $a): ?>
      <li><span><?= e($a['area']) ?></span><span class="hbar"><i style="--w:<?= round($a['n'] / $top * 100) ?>%"></i></span><span class="hbar-n"><?= (int) $a['n'] ?></span></li>
    <?php endforeach; ?></ul>
  </section>

  <section class="card">
    <header class="card-head"><h2>Who holds files</h2></header>
    <?php if (!$byHolder): ?><div class="empty-sm"><p>All files are in the registry.</p></div><?php else: ?>
      <ul class="list"><?php foreach ($byHolder as $h): ?>
        <li class="list-row"><a class="list-main" href="<?= e(url('files?where=user:' . $h['id'])) ?>"><strong><?= e($h['name']) ?></strong><span class="list-title"><?= e($h['department']) ?> · oldest since <?= e(fmt_date($h['oldest'])) ?></span></a>
          <span class="list-side"><span class="badge badge-grey"><?= (int) $h['n'] ?></span><?php if ($h['overdue']): ?><span class="badge badge-red"><?= (int) $h['overdue'] ?> late</span><?php endif; ?></span></li>
      <?php endforeach; ?></ul>
    <?php endif; ?>
  </section>

  <section class="card">
    <header class="card-head"><h2>Open but untouched 6+ months</h2></header>
    <p class="muted small">Candidates for dormant status or closure in Wakili.</p>
    <?php if (!$idle): ?><div class="empty-sm"><p>None.</p></div><?php else: ?>
      <ul class="list"><?php foreach ($idle as $i): ?><li class="list-row"><a class="list-main" href="<?= e(url('files/' . $i['id'])) ?>"><span class="file-no"><?= e(file_label($i)) ?></span><span class="list-title"><?= e($i['title']) ?></span></a></li><?php endforeach; ?></ul>
    <?php endif; ?>
  </section>
</div>
