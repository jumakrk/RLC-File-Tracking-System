<?php
$me = current_user();
$path = trim(substr(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '', strlen(base_path())), '/');
$theme = $me['theme'] ?? 'system';
$nav = [
    ['Workspace', [
        ['', 'home', 'Dashboard', 'dashboard.view'],
        ['files', 'folder', 'All files', 'files.view'],
        ['files?where=missing', 'alert', 'Missing files', 'files.view'],
        ['my-files', 'user', 'My files', 'auth'],
        ['requests', 'inbox', 'Requests', 'requests.create'],
        ['scan', 'scan', 'Scan', 'custody.scan'],
    ]],
    ['Registry', [
        ['labels', 'printer', 'Print labels', 'labels.print'],
        ['reports', 'chart', 'Reports', 'reports.view'],
        ['import', 'refresh', 'Wakili import & sync', 'import.run'],
    ]],
    ['Administration', [
        ['people', 'users', 'People', 'users.view'],
        ['roles', 'shield', 'Roles & permissions', 'super_admin'],
        ['audit', 'log', 'Audit log', 'audit.view'],
        ['settings', 'settings', 'Settings', 'settings.manage'],
    ]],
];
$allowed = fn ($perm) => $perm === 'auth' || ($perm === 'super_admin' ? is_super_admin() : can($perm));
$where = (string) ($_GET['where'] ?? '');
$active = function ($href) use ($path, $where) {
    if ($href === '') return $path === '';
    if (str_contains($href, '?where=missing')) return $path === 'files' && $where === 'missing';
    if ($href === 'files' && $where === 'missing') return false;
    return $path === $href || str_starts_with($path, $href . '/');
};
$missingCount = (int) val('SELECT COUNT(*) FROM files WHERE missing_since IS NOT NULL');
$pending = (int) val("SELECT COUNT(*) FROM file_requests r JOIN files f ON f.id = r.file_id WHERE r.status = 'pending' AND f.current_holder_id = ?", [$me['id']]);
$myCount = (int) val('SELECT COUNT(*) FROM files WHERE current_holder_id = ?', [$me['id']]);
?><!doctype html>
<html lang="en-GB" <?= $theme !== 'system' ? 'data-theme="' . e($theme) . '"' : '' ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<meta name="base" content="<?= e(url('')) ?>">
<meta name="theme-color" content="<?= $theme === 'dark' ? '#0D1D1F' : '#F3F5F8' ?>">
<title><?= e(($title ?? 'Dashboard') . ' · RLC File Tracker') ?></title>
<link rel="icon" href="<?= e(asset('img/rlc-r-monogram.png')) ?>">
<link rel="manifest" href="<?= e(url('manifest.webmanifest')) ?>">
<link rel="preconnect" href="https://api.fontshare.com">
<link rel="stylesheet" href="https://api.fontshare.com/v2/css?f[]=satoshi@400,500,700&display=swap">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Red+Rose:wght@500;600;700&display=swap">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<script>
  (function(){try{var t=document.documentElement.getAttribute('data-theme')||localStorage.getItem('rlcft-theme');if(t&&t!=='system')document.documentElement.setAttribute('data-theme',t);
    if(!sessionStorage.getItem('rlcft-nav')){document.documentElement.classList.add('nav-intro');sessionStorage.setItem('rlcft-nav','1');}}catch(e){}})();
</script>
</head>
<body>
<div class="app">
  <aside class="sidebar" id="sidebar">
    <a href="<?= e(url('')) ?>" class="brand">
      <img src="<?= e(asset('img/rlc-logo-colour.png')) ?>" alt="RLC Advocates LLP" class="brand-logo only-light">
      <img src="<?= e(asset('img/rlc-logo-reversed.png')) ?>" alt="RLC Advocates LLP" class="brand-logo only-dark">
      <span class="brand-tag">File Tracker</span>
    </a>
    <nav class="nav">
      <?php foreach ($nav as [$group, $items]):
        $items = array_filter($items, fn ($i) => $allowed($i[3]));
        if (!$items) continue; ?>
        <div class="nav-group"><?= e($group) ?></div>
        <?php foreach ($items as [$href, $ic, $label]): ?>
          <a href="<?= e(url($href)) ?>" class="nav-link <?= $active($href) ? 'is-active' : '' ?>">
            <?= icon($ic) ?><span><?= e($label) ?></span>
            <?php if ($href === 'requests' && $pending): ?><em class="pill pill-orange"><?= $pending ?></em><?php endif; ?>
            <?php if ($href === 'my-files' && $myCount): ?><em class="pill"><?= $myCount ?></em><?php endif; ?>
            <?php if (str_contains($href, 'missing') && $missingCount): ?><em class="pill pill-red"><?= $missingCount ?></em><?php endif; ?>
          </a>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-foot">
      <a href="<?= e(url('profile')) ?>" class="me-card">
        <span class="avatar"><?= e(initials($me['name'])) ?></span>
        <span class="me-meta"><strong><?= e($me['name']) ?></strong><small><?= e($me['role_name']) ?></small></span>
      </a>
    </div>
  </aside>
  <div class="scrim" data-close-sidebar></div>

  <div class="main">
    <header class="topbar">
      <button class="icon-btn only-mobile" data-open-sidebar aria-label="Open menu"><?= icon('menu') ?></button>
      <button class="search-trigger" data-palette aria-label="Search files">
        <?= icon('search') ?><span>Find a file, client or person</span><kbd>Ctrl K</kbd>
      </button>
      <div class="topbar-actions">
        <?php if (can('custody.scan')): ?>
          <a href="<?= e(url('scan')) ?>" class="btn btn-orange btn-scan only-desktop"><?= icon('scan') ?><span>Scan</span></a>
        <?php endif; ?>
        <button class="icon-btn" data-theme-toggle aria-label="Toggle dark mode"><?= icon('moon', 'when-light') ?><?= icon('sun', 'when-dark') ?></button>
        <div class="dropdown" data-notifications>
          <button class="icon-btn" data-dropdown aria-label="Notifications"><?= icon('bell') ?><span class="dot" hidden></span></button>
          <div class="dropdown-panel notif-panel">
            <div class="dropdown-head"><strong>Notifications</strong><button class="link-btn" data-mark-all>Mark all read</button></div>
            <div class="notif-list"><div class="empty-sm">Loading…</div></div>
          </div>
        </div>
        <div class="dropdown">
          <button class="avatar avatar-btn" data-dropdown aria-label="Account"><?= e(initials($me['name'])) ?></button>
          <div class="dropdown-panel">
            <div class="dropdown-head"><span><strong><?= e($me['name']) ?></strong><small class="muted"><?= e($me['email']) ?></small></span></div>
            <a href="<?= e(url('profile')) ?>" class="dropdown-item"><?= icon('user') ?>My profile</a>
            <a href="<?= e(url('my-files')) ?>" class="dropdown-item"><?= icon('folder') ?>Files I hold</a>
            <form method="post" action="<?= e(url('logout')) ?>"><?= csrf_field() ?><button class="dropdown-item"><?= icon('logout') ?>Sign out</button></form>
          </div>
        </div>
      </div>
    </header>

    <main class="content" id="content">
      <?php foreach (take_flashes() as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>" data-autodismiss><?= e($f['msg']) ?></div>
      <?php endforeach; ?>
      <?= $content ?>
    </main>
  </div>
</div>

<nav class="bottom-nav">
  <a href="<?= e(url('')) ?>" class="<?= $active('') ? 'is-active' : '' ?>"><?= icon('home') ?><span>Home</span></a>
  <a href="<?= e(url('files')) ?>" class="<?= $active('files') ? 'is-active' : '' ?>"><?= icon('folder') ?><span>Files</span></a>
  <?php if (can('custody.scan')): ?><a href="<?= e(url('scan')) ?>" class="bn-scan" aria-label="Scan"><?= icon('scan') ?></a><?php endif; ?>
  <a href="<?= e(url('my-files')) ?>" class="<?= $active('my-files') ? 'is-active' : '' ?>"><?= icon('user') ?><span>Mine</span></a>
  <button data-palette><?= icon('search') ?><span>Search</span></button>
</nav>

<div class="palette" id="palette" hidden>
  <div class="palette-box" role="dialog" aria-label="Search">
    <div class="palette-input"><?= icon('search') ?><input type="search" placeholder="File number, client, matter or person…" autocomplete="off" spellcheck="false"><kbd>Esc</kbd></div>
    <div class="palette-results"><div class="palette-hint">Type at least 2 characters. Try a file number like <b>83/1</b> or a client name.</div></div>
  </div>
</div>
<div class="toasts" id="toasts" aria-live="polite"></div>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<?php foreach (($scripts ?? []) as $s): ?><script src="<?= e($s) ?>" defer></script><?php endforeach; ?>
</body>
</html>
