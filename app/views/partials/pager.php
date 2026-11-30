<?php if ($pg['pages'] > 1):
  $base = strtok($_SERVER['REQUEST_URI'], '?');
  $from = max(1, $pg['page'] - 2);
  $to = min($pg['pages'], $pg['page'] + 2); ?>
<nav class="pager" aria-label="Pages">
  <a class="pg <?= $pg['page'] <= 1 ? 'is-disabled' : '' ?>" href="<?= e($base . query_with(['page' => $pg['page'] - 1])) ?>">‹</a>
  <?php if ($from > 1): ?><a class="pg" href="<?= e($base . query_with(['page' => 1])) ?>">1</a><?php if ($from > 2): ?><span class="pg-gap">…</span><?php endif; endif; ?>
  <?php for ($i = $from; $i <= $to; $i++): ?>
    <a class="pg <?= $i === $pg['page'] ? 'is-on' : '' ?>" href="<?= e($base . query_with(['page' => $i])) ?>"><?= $i ?></a>
  <?php endfor; ?>
  <?php if ($to < $pg['pages']): ?><?php if ($to < $pg['pages'] - 1): ?><span class="pg-gap">…</span><?php endif; ?><a class="pg" href="<?= e($base . query_with(['page' => $pg['pages']])) ?>"><?= $pg['pages'] ?></a><?php endif; ?>
  <a class="pg <?= $pg['page'] >= $pg['pages'] ? 'is-disabled' : '' ?>" href="<?= e($base . query_with(['page' => $pg['page'] + 1])) ?>">›</a>
</nav>
<?php endif; ?>
