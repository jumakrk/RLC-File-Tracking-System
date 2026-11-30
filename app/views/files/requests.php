<?php $me = current_user(); ?>
<header class="page-head">
  <div><h1>File requests</h1><p class="muted"><?= count($list) ?> open request<?= count($list) === 1 ? '' : 's' ?></p></div>
  <?php if (can('requests.manage')): ?>
    <div class="seg">
      <a href="<?= e(url('requests')) ?>" class="<?= $all ? 'is-on' : '' ?>">All</a>
      <a href="<?= e(url('requests?scope=mine')) ?>" class="<?= !$all ? 'is-on' : '' ?>">Mine</a>
    </div>
  <?php endif; ?>
</header>
<?php if (!$list): ?>
  <div class="empty-state card"><?= icon('inbox') ?><h2>No open requests</h2><p class="muted">Request a file from its page and you will be told the moment it moves.</p></div>
<?php else: ?>
<div class="table-card card">
  <table class="table responsive">
    <thead><tr><th>File</th><th>Requested by</th><th>Currently</th><th>Needed by</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($list as $r):
        $late = $r['needed_by'] && strtotime($r['needed_by']) < strtotime('today'); ?>
        <tr>
          <td data-label="File"><a class="cell-file" href="<?= e(url('files/' . $r['file_id'])) ?>"><span class="file-no"><?= e(file_label($r)) ?></span><span class="cell-title"><?= e($r['title']) ?></span></a></td>
          <td data-label="Requested by"><?= e($r['requester']) ?><br><small class="muted"><?= e(time_ago($r['created_at'])) ?></small></td>
          <td data-label="Currently"><?= $r['holder'] ? e($r['holder']) : e($r['current_location'] ?: registry_name()) ?></td>
          <td data-label="Needed by"><?= $r['needed_by'] ? '<span class="badge ' . ($late ? 'badge-red' : 'badge-grey') . '">' . e(fmt_date($r['needed_by'])) . '</span>' : '<span class="muted">—</span>' ?></td>
          <td class="cell-actions">
            <?php if ((int) $r['current_holder_id'] === (int) $me['id'] || (!$r['current_holder_id'] && can('custody.override'))): ?>
              <a class="btn btn-sm btn-primary" href="<?= e(url('files/' . $r['file_id'] . '#handover')) ?>">Hand over</a>
            <?php endif; ?>
            <?php if ((int) $r['requested_by'] === (int) $me['id'] || can('requests.manage')): ?>
              <form method="post" action="<?= e(url('requests/' . $r['id'] . '/cancel')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-ghost">Cancel</button></form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
