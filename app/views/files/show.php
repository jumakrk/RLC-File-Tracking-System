<?php
$me = current_user();
$w = where_is($file);
$mine = (int) $file['current_holder_id'] === (int) $me['id'];
$canTransfer = !custody_denied($file, 'transfer');
$canReturn = $file['current_holder_id'] !== null && !custody_denied($file, 'return');
?>
<nav class="crumbs"><a href="<?= e(url('files')) ?>">Files</a><span>/</span><span><?= e(file_label($file)) ?></span></nav>

<?php if ($file['missing_since']):
  $reporter = $file['missing_reported_by'] ? val('SELECT name FROM users WHERE id = ?', [$file['missing_reported_by']]) : null; ?>
  <section class="missing-banner reveal" role="alert">
    <span class="missing-pulse"><?= icon('alert') ?></span>
    <div class="missing-text">
      <strong>This file is reported missing</strong>
      <span>Reported <?= e(time_ago($file['missing_since'])) ?><?= $reporter ? ' by ' . e($reporter) : '' ?> · <?= e($w['sub']) ?><?= $file['missing_note'] ? ' · “' . e($file['missing_note']) . '”' : '' ?></span>
      <small>Whoever finds it can scan its label to mark it found automatically.</small>
    </div>
    <?php if (can('files.missing')): ?><button class="btn btn-primary" data-open="#dlg-found"><?= icon('check') ?>Mark as found</button><?php endif; ?>
  </section>
<?php endif; ?>

<section class="file-hero card reveal">
  <div class="file-hero-main">
    <div class="file-hero-top">
      <span class="file-no lg"><?= e(file_label($file)) ?></span>
      <?= status_badge($file['status']) ?>
      <?php if ($file['wakili_status'] && strcasecmp($file['wakili_status'], $file['status']) !== 0): ?><span class="badge badge-outline">Wakili: <?= e($file['wakili_status']) ?></span><?php endif; ?>
      <?php if ($file['is_confidential']): ?><span class="badge badge-red"><?= icon('lock', 'ic-xs') ?> Confidential</span><?php endif; ?>
    </div>
    <h1><?= e($file['title']) ?></h1>
    <p class="muted"><?= e($file['client_name']) ?><?= $file['advocate_name'] ? ' · ' . e($file['advocate_name']) : '' ?><?= $file['assisting_name'] ? ' (assisted by ' . e($file['assisting_name']) . ')' : '' ?></p>
  </div>

  <div class="whereabouts <?= $w['overdue'] ? 'is-overdue' : '' ?> <?= $w['kind'] === 'missing' ? 'is-missing' : '' ?>">
    <span class="whereabouts-label"><?= icon('pin') ?> Right now</span>
    <div class="whereabouts-who">
      <?php if ($w['kind'] === 'person'): ?><span class="avatar lg"><?= e(initials($w['text'])) ?></span><?php elseif ($w['kind'] === 'missing'): ?><span class="avatar lg missing"><?= icon('alert') ?></span><?php else: ?><span class="avatar lg place"><?= icon('folder') ?></span><?php endif; ?>
      <div>
        <strong><?= $mine ? 'With you' : e($w['text']) ?></strong>
        <small><?= e($w['sub']) ?></small>
        <?php if ($w['since']): ?><small><?= $w['overdue'] ? '<b class="text-orange">Overdue</b> · ' : '' ?>since <?= e(fmt_datetime($w['since'])) ?><?php if ($file['due_back_at']): ?> · due <?= e(fmt_date($file['due_back_at'])) ?><?php endif; ?></small><?php endif; ?>
      </div>
    </div>
    <div class="whereabouts-actions">
      <?php if (!$mine && can('custody.scan')): ?>
        <button class="btn btn-orange" data-action="<?= e(url('files/' . $file['id'] . '/take')) ?>" data-confirm="Take <?= e(file_label($file)) ?> into your custody? The current holder will be notified." data-confirm-title="Take this file" data-confirm-ok="Take file" data-reload><?= icon('handoff') ?>Take file</button>
      <?php endif; ?>
      <?php if ($canReturn): ?>
        <button class="btn btn-ghost" data-open="#dlg-return"><?= icon('return') ?>Check in</button>
      <?php endif; ?>
      <?php if (!$mine && $file['current_holder_id'] && can('requests.create')): ?>
        <?php if ($myRequest): ?>
          <button class="btn btn-ghost" data-action="<?= e(url('files/' . $file['id'] . '/nudge')) ?>"><?= icon('bell') ?>Nudge holder</button>
        <?php else: ?>
          <button class="btn btn-ghost" data-open="#dlg-request"><?= icon('inbox') ?>Request</button>
        <?php endif; ?>
      <?php elseif (!$mine && !$file['current_holder_id'] && can('requests.create') && !$myRequest): ?>
        <button class="btn btn-ghost" data-open="#dlg-request"><?= icon('inbox') ?>Ask registry</button>
      <?php endif; ?>
    </div>
  </div>
</section>

<div class="grid-file">
  <div class="stack-lg">
    <?php if ($canTransfer): ?>
    <section class="card reveal" id="handover">
      <header class="card-head"><h2>Hand over</h2></header>
      <form method="post" action="<?= e(url('files/' . $file['id'] . '/transfer')) ?>" class="handover">
        <?= csrf_field() ?>
        <label class="grow">To
          <select name="to_user_id" required data-searchable>
            <option value="">Choose a person…</option>
            <?php
            $requesterIds = array_column($requests, 'requested_by');
            foreach ($requests as $r): ?><option value="<?= (int) $r['requested_by'] ?>">★ <?= e($r['requester']) ?> (requested)</option><?php endforeach; ?>
            <?php foreach ($people as $p): if (in_array($p['id'], $requesterIds)) continue; ?>
              <option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?><?= $p['department'] ? ' · ' . e($p['department']) : '' ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="grow">Note <span class="muted">(optional)</span><input name="note" maxlength="255" placeholder="e.g. For hearing on Thursday"></label>
        <button class="btn btn-primary"><?= icon('handoff') ?>Hand over</button>
      </form>
    </section>
    <?php endif; ?>

    <?php if ($requests): ?>
    <section class="card reveal">
      <header class="card-head"><h2>Waiting for this file <span class="pill pill-orange"><?= count($requests) ?></span></h2></header>
      <ul class="list">
        <?php foreach ($requests as $r): ?>
          <li class="list-row">
            <span class="list-main"><strong><?= e($r['requester']) ?></strong><span class="list-title"><?= $r['needed_by'] ? 'Needs it by ' . e(fmt_date($r['needed_by'])) : 'Requested ' . e(time_ago($r['created_at'])) ?><?= $r['note'] ? ' · ' . e($r['note']) : '' ?></span></span>
            <?php if ((int) $r['requested_by'] === (int) $me['id'] || can('requests.manage')): ?>
              <form method="post" action="<?= e(url('requests/' . $r['id'] . '/cancel')) ?>"><?= csrf_field() ?><button class="link-btn">Cancel</button></form>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php endif; ?>

    <section class="card reveal">
      <header class="card-head"><h2>Movement history</h2><span class="muted small"><?= count($movements) ?> entries</span></header>
      <?php partial('timeline', ['items' => $movements]); ?>
    </section>
  </div>

  <aside class="stack-lg">
    <section class="card reveal qr-card">
      <div class="qr" data-qr="<?= e(abs_url('s/' . $file['qr_token'])) ?>" aria-label="QR code for this file"></div>
      <div>
        <strong>File label</strong>
        <p class="muted small"><?= $file['label_printed_at'] ? 'Printed ' . e(fmt_date($file['label_printed_at'])) : 'Not printed yet' ?></p>
        <div class="btn-row">
          <?php if (can('labels.print')): ?>
            <a class="btn btn-sm btn-primary" target="_blank" href="<?= e(url('labels/print?ids=' . $file['id'] . '&layout=single')) ?>"><?= icon('printer') ?>Print</a>
          <?php endif; ?>
          <button class="btn btn-sm btn-ghost" data-action="<?= e(url('files/' . $file['id'] . '/watch')) ?>" data-toggle-text="<?= $watching ? 'Watch' : 'Watching' ?>"><?= icon('star') ?><span><?= $watching ? 'Watching' : 'Watch' ?></span></button>
        </div>
      </div>
    </section>

    <section class="card reveal">
      <header class="card-head"><h2>Details</h2><?php if (can('files.edit')): ?><a href="<?= e(url('files/' . $file['id'] . '/edit')) ?>" class="link"><?= icon('edit') ?> Edit</a><?php endif; ?></header>
      <dl class="details">
        <dt>Client</dt><dd><?= e($file['client_name'] ?: '—') ?></dd>
        <dt>Law type</dt><dd><?= e($file['practice_area'] ?: '—') ?></dd>
        <dt>Responsible advocate</dt><dd><?= e($file['advocate_name'] ?: '—') ?></dd>
        <dt>Authorizing lawyer</dt><dd><?= e($file['authorizing_name'] ?: '—') ?></dd>
        <dt>Home location</dt><dd><?= e($file['home_location'] ?: registry_name()) ?></dd>
        <dt>Opened</dt><dd><?= e(fmt_date($file['opened_on']) ?: '—') ?></dd>
        <?php if ($file['closed_on']): ?><dt>Closed</dt><dd><?= e(fmt_date($file['closed_on'])) ?></dd><?php endif; ?>
        <dt>Wakili</dt><dd><?= $file['wakili_ref'] ? 'ID ' . e($file['wakili_ref']) . ($file['wakili_synced_at'] ? ' · synced ' . e(time_ago($file['wakili_synced_at'])) : '') : 'Not linked' ?></dd>
      </dl>
      <?php if ($file['latest_progress']): ?><div class="progress-note"><span class="eyebrow">Latest progress (Wakili)</span><p><?= nl2br(e($file['latest_progress'])) ?></p></div><?php endif; ?>
      <?php if ($file['notes']): ?><div class="progress-note"><span class="eyebrow">Notes</span><p><?= nl2br(e($file['notes'])) ?></p></div><?php endif; ?>
    </section>

    <?php if ($volumes): ?>
    <section class="card reveal">
      <header class="card-head"><h2>Other volumes</h2></header>
      <ul class="list">
        <?php foreach ($volumes as $v): ?>
          <li class="list-row"><a class="list-main" href="<?= e(url('files/' . $v['id'])) ?>"><span class="file-no">Vol <?= (int) $v['volume'] ?></span><span class="list-title"><?= $v['current_holder_id'] ? 'Checked out' : e($v['current_location'] ?: 'Registry') ?></span></a></li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php endif; ?>

    <?php if (can('files.status') || can('labels.print') || can('files.delete') || can('files.missing')): ?>
    <section class="card reveal">
      <header class="card-head"><h2>Manage</h2></header>
      <div class="stack">
        <?php if (can('files.status')): ?>
          <form method="post" action="<?= e(url('files/' . $file['id'] . '/status')) ?>" class="inline-form">
            <?= csrf_field() ?>
            <select name="status"><?php foreach (FILE_STATUSES as $s): ?><option value="<?= $s ?>" <?= $file['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select>
            <button class="btn btn-sm btn-ghost">Set status</button>
          </form>
        <?php endif; ?>
        <?php if (can('files.missing') && !$file['missing_since']): ?>
          <button class="btn btn-sm btn-danger btn-block" data-open="#dlg-missing"><?= icon('alert') ?>Report missing</button>
        <?php endif; ?>
        <?php if (can('labels.print')): ?>
          <form method="post" action="<?= e(url('files/' . $file['id'] . '/regenerate-qr')) ?>" data-confirm="A new QR code will be issued and the label currently on the file will stop working. Print and stick on the new label straight away." data-confirm-title="Replace lost label" data-confirm-ok="Issue new code" data-confirm-danger><?= csrf_field() ?><button class="btn btn-sm btn-ghost btn-block"><?= icon('refresh') ?>Replace lost label</button></form>
        <?php endif; ?>
        <?php if (can('files.delete')): ?>
          <form method="post" action="<?= e(url('files/' . $file['id'] . '/delete')) ?>" data-confirm="This permanently deletes the file record and its entire movement history. It cannot be undone." data-confirm-title="Delete file record" data-confirm-ok="Delete permanently" data-confirm-danger><?= csrf_field() ?><button class="btn btn-sm btn-danger btn-block"><?= icon('trash') ?>Delete record</button></form>
        <?php endif; ?>
      </div>
    </section>
    <?php endif; ?>
  </aside>
</div>

<?php if (can('requests.create')): ?>
<dialog id="dlg-request" class="dialog">
  <form method="post" action="<?= e(url('files/' . $file['id'] . '/request')) ?>" class="stack">
    <?= csrf_field() ?>
    <h2>Request <?= e(file_label($file)) ?></h2>
    <p class="muted"><?= $file['current_holder_id'] ? e($w['text']) . ' will be notified.' : 'The registry will be notified.' ?> You will hear when the file moves.</p>
    <label>Needed by <span class="muted">(optional)</span><input type="date" name="needed_by" min="<?= date('Y-m-d') ?>"></label>
    <label>Note <span class="muted">(optional)</span><input name="note" maxlength="255" placeholder="e.g. Mention on Tuesday"></label>
    <div class="btn-row end"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-primary">Send request</button></div>
  </form>
</dialog>
<?php endif; ?>

<?php if (can('files.missing')): ?>
<dialog id="dlg-missing" class="dialog">
  <form method="post" action="<?= e(url('files/' . $file['id'] . '/missing')) ?>" class="stack">
    <?= csrf_field() ?>
    <h2>Report <?= e(file_label($file)) ?> missing</h2>
    <p class="muted">The registry, the responsible advocate, <?= $file['current_holder_id'] ? e($w['text']) . ' (current holder) ' : '' ?>and anyone watching the file will be alerted. Its last known location is kept so people know where to look.</p>
    <label>Where have you looked? <span class="muted">(optional)</span><input name="note" maxlength="255" placeholder="e.g. Not on Room 7 desk or in the registry"></label>
    <div class="btn-row end"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-danger-solid"><?= icon('alert') ?>Report missing</button></div>
  </form>
</dialog>

<dialog id="dlg-found" class="dialog">
  <form method="post" action="<?= e(url('files/' . $file['id'] . '/found')) ?>" class="stack">
    <?= csrf_field() ?>
    <h2>Mark <?= e(file_label($file)) ?> as found</h2>
    <label>Where is it now?
      <select name="found_with">
        <?php if (can('custody.scan')): ?><option value="me">With me</option><?php endif; ?>
        <?php foreach ($locations as $l): ?><option><?= e($l['name']) ?></option><?php endforeach; ?>
      </select>
    </label>
    <p class="muted small">Tip: scanning its QR label does this in one step.</p>
    <div class="btn-row end"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-primary"><?= icon('check') ?>Mark as found</button></div>
  </form>
</dialog>
<?php endif; ?>

<?php if ($canReturn): ?>
<dialog id="dlg-return" class="dialog">
  <form method="post" action="<?= e(url('files/' . $file['id'] . '/return')) ?>" class="stack">
    <?= csrf_field() ?>
    <h2>Check in <?= e(file_label($file)) ?></h2>
    <label>Where is it going?
      <select name="location">
        <?php foreach ($locations as $l): ?><option <?= $l['name'] === ($file['home_location'] ?: registry_name()) ? 'selected' : '' ?>><?= e($l['name']) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label>Note <span class="muted">(optional)</span><input name="note" maxlength="255"></label>
    <div class="btn-row end"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-primary">Check in</button></div>
  </form>
</dialog>
<?php endif; ?>
<?php $scripts = ['https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js']; ?>
