<?php $w = where_is($file); ?>
<span class="where where-<?= $w['kind'] ?> <?= $w['overdue'] ? 'is-overdue' : '' ?>">
  <?php if ($w['kind'] === 'person'): ?>
    <span class="avatar xs"><?= e(initials($w['text'])) ?></span>
  <?php elseif ($w['kind'] === 'missing'): ?>
    <span class="where-missing-icon"><?= icon('alert') ?></span>
  <?php else: ?>
    <?= icon('pin') ?>
  <?php endif; ?>
  <span class="where-text">
    <strong><?= e($w['text']) ?></strong>
    <small><?= $w['since'] ? e(time_ago($w['since'])) : '' ?><?= $w['sub'] ? ($w['since'] ? ' · ' : '') . e($w['sub']) : '' ?><?= $w['overdue'] ? ' · overdue' : '' ?></small>
  </span>
</span>
