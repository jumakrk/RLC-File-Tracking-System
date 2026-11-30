<?php
$me = current_user();
$hour = (int) date('G');
$greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$first = explode(' ', $me['name'])[0];
$max = max(1, max(array_column($series, 'n')));
?>
<?php $myOverdue = count(array_filter($myFiles, fn ($f) => $f['due_back_at'] && strtotime($f['due_back_at']) < time())); ?>
<section class="hero-band reveal">
  <svg class="hero-art" viewBox="0 0 260 260" aria-hidden="true"><circle cx="130" cy="130" r="120"/><circle cx="130" cy="130" r="88"/><circle cx="130" cy="130" r="56"/></svg>
  <div>
    <p class="eyebrow"><?= e(fmt_date(time())) ?></p>
    <h1 class="display"><?= e($greet) ?>, <?= e($first) ?>.</h1>
    <p class="muted">
      <?php if ($myFiles): ?>You hold <strong><?= count($myFiles) ?></strong> file<?= count($myFiles) === 1 ? '' : 's' ?><?php if ($waitingOnMe): ?> and <strong class="text-orange"><?= count($waitingOnMe) ?></strong> colleague<?= count($waitingOnMe) === 1 ? ' is' : 's are' ?> waiting on them<?php endif; ?>.
      <?php else: ?>You are not holding any files right now.<?php endif; ?>
    </p>
    <div class="hero-chips">
      <?php if ($myOverdue): ?><a href="<?= e(url('my-files?sort=due')) ?>" class="badge badge-red"><?= icon('clock', 'ic-xs') ?> <?= $myOverdue ?> of yours overdue</a><?php endif; ?>
      <?php if ((int) ($stats['missing'] ?? 0)): ?><a href="<?= e(url('files?where=missing')) ?>" class="badge badge-red"><?= icon('alert', 'ic-xs') ?> <?= (int) $stats['missing'] ?> missing in the firm</a><?php endif; ?>
      <?php if (($me['role_slug'] ?? '') === 'read_only'): ?><span class="badge badge-role role-read_only"><?= icon('eye', 'ic-xs') ?> Read-only access: ask the Super Admin to assign your role</span><?php endif; ?>
      <span class="badge badge-blue"><?= icon('refresh', 'ic-xs') ?> <?= (int) $stats['moves_today'] ?> moves today</span>
    </div>
  </div>
  <div class="hero-actions">
    <?php if (can('custody.scan')): ?><a href="<?= e(url('scan')) ?>" class="btn btn-orange btn-lg"><?= icon('scan') ?>Scan a file</a><?php endif; ?>
    <button class="btn btn-ghost btn-lg" data-palette><?= icon('search') ?>Find a file</button>
  </div>
</section>

<section class="stats">
  <?php
  $cards = [
      ['Total files', $stats['total'] ?? 0, 'folder', 'files', 'blue'],
      ['In the registry', $stats['in_registry'] ?? 0, 'pin', 'files?where=registry', 'green'],
      ['Checked out', $stats['checked_out'] ?? 0, 'handoff', 'files?where=out', 'navy'],
      ['Overdue', $stats['overdue'] ?? 0, 'clock', 'files?where=overdue', 'orange'],
      ['Missing', $stats['missing'] ?? 0, 'alert', 'files?where=missing', 'red'],
  ];
  foreach ($cards as $i => [$label, $n, $ic, $href, $tone]): ?>
    <a href="<?= e(url($href)) ?>" class="stat stat-<?= $tone ?> reveal" style="--d:<?= $i * 70 ?>ms">
      <span class="stat-icon"><?= icon($ic) ?></span>
      <span class="stat-label"><?= e($label) ?></span>
      <span class="stat-num" data-count="<?= (int) $n ?>"><?= number_format((int) $n) ?></span>
    </a>
  <?php endforeach; ?>
</section>

<div class="grid-dash">
  <section class="card reveal">
    <header class="card-head">
      <h2>Files with you</h2>
      <a href="<?= e(url('my-files')) ?>" class="link">View all <?= icon('arrow-right') ?></a>
    </header>
    <?php if (!$myFiles): ?>
      <div class="empty-sm"><?= icon('folder') ?><p>Nothing on your desk. Scan a label to take a file.</p></div>
    <?php else: ?>
      <ul class="list">
        <?php foreach ($myFiles as $f):
          $over = $f['due_back_at'] && strtotime($f['due_back_at']) < time(); ?>
          <li class="list-row">
            <a href="<?= e(url('files/' . $f['id'])) ?>" class="list-main">
              <span class="file-no"><?= e(file_label($f)) ?></span>
              <span class="list-title"><?= e($f['title']) ?></span>
            </a>
            <span class="list-side">
              <?php if ($f['waiting']): ?><span class="badge badge-orange"><?= (int) $f['waiting'] ?> waiting</span><?php endif; ?>
              <span class="badge <?= $over ? 'badge-red' : 'badge-grey' ?>"><?= $over ? 'Overdue' : 'Due ' . e(date('j M', strtotime($f['due_back_at']))) ?></span>
              <?php if (can('custody.return')): ?>
                <button class="icon-btn sm" title="Return to registry" data-action="<?= e(url('files/' . $f['id'] . '/return')) ?>" data-confirm="Check <?= e(file_label($f)) ?> back in to the registry? It will leave your custody." data-confirm-title="Return to registry" data-confirm-ok="Check in"><?= icon('return') ?></button>
              <?php endif; ?>
            </span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="card reveal">
    <header class="card-head"><h2>People waiting on you</h2></header>
    <?php if (!$waitingOnMe): ?>
      <div class="empty-sm"><?= icon('check') ?><p>No one is waiting for a file you hold.</p></div>
    <?php else: ?>
      <ul class="list">
        <?php foreach ($waitingOnMe as $r): ?>
          <li class="list-row">
            <a href="<?= e(url('files/' . $r['file_id'])) ?>" class="list-main">
              <span class="file-no"><?= e(file_label($r)) ?></span>
              <span class="list-title"><?= e($r['requester']) ?><?= $r['needed_by'] ? ' · needs it by ' . e(fmt_date($r['needed_by'])) : '' ?></span>
            </a>
            <a href="<?= e(url('files/' . $r['file_id'] . '#handover')) ?>" class="btn btn-sm btn-primary">Hand over</a>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="card reveal">
    <header class="card-head"><h2>Activity, last 14 days</h2><span class="muted small"><?= (int) $stats['moves_today'] ?> moves today</span></header>
    <div class="bars" role="img" aria-label="File movements per day">
      <?php foreach ($series as $i => $s): ?>
        <span class="bar" style="--h:<?= round($s['n'] / $max * 100) ?>%; --d:<?= $i * 30 ?>ms" title="<?= e(fmt_date($s['d'])) ?>: <?= (int) $s['n'] ?> moves"><i></i><b><?= e(date('D', strtotime($s['d']))[0]) ?></b></span>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="card reveal">
    <header class="card-head"><h2>Who has the most files</h2><?php if (can('reports.view')): ?><a href="<?= e(url('reports')) ?>" class="link">Reports <?= icon('arrow-right') ?></a><?php endif; ?></header>
    <?php if (!$holders): ?><div class="empty-sm"><p>All files are in the registry.</p></div><?php else:
      $top = max(1, (int) $holders[0]['n']); ?>
      <ul class="hbar-list">
        <?php foreach ($holders as $h): ?>
          <li>
            <a href="<?= e(url('files?where=user:' . $h['id'])) ?>"><span class="avatar sm"><?= e(initials($h['name'])) ?></span><?= e($h['name']) ?></a>
            <span class="hbar"><i style="--w:<?= round($h['n'] / $top * 100) ?>%"></i></span>
            <span class="hbar-n"><?= (int) $h['n'] ?><?php if ($h['overdue']): ?> <em class="text-orange">· <?= (int) $h['overdue'] ?> late</em><?php endif; ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="card card-wide reveal">
    <header class="card-head"><h2>Recent movements</h2><?php if (can('reports.view')): ?><a href="<?= e(url('reports/export?type=movements')) ?>" class="link"><?= icon('download') ?> Export</a><?php endif; ?></header>
    <?php partial('timeline', ['items' => $recent, 'showFile' => true]); ?>
  </section>

  <?php if ($myRequests): ?>
  <section class="card reveal">
    <header class="card-head"><h2>Files you asked for</h2><a href="<?= e(url('requests')) ?>" class="link">All requests <?= icon('arrow-right') ?></a></header>
    <ul class="list">
      <?php foreach ($myRequests as $r): ?>
        <li class="list-row">
          <a href="<?= e(url('files/' . $r['file_id'])) ?>" class="list-main">
            <span class="file-no"><?= e(file_label($r)) ?></span>
            <span class="list-title"><?= icon('pin') ?> <?= e($r['holder'] ?: ($r['current_location'] ?: 'Registry')) ?></span>
          </a>
          <span class="muted small"><?= e(time_ago($r['created_at'])) ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>
</div>
