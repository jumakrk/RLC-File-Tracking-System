<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="base" content="<?= e(url('')) ?>">
<meta name="theme-color" content="#F3F5F8" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#0D1D1F" media="(prefers-color-scheme: dark)">
<title><?= e(($title ?? 'Sign in') . ' · RLC File Tracker') ?></title>
<link rel="icon" href="<?= e(asset('img/rlc-r-monogram.png')) ?>">
<link rel="stylesheet" href="https://api.fontshare.com/v2/css?f[]=satoshi@400,500,700&display=swap">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Red+Rose:wght@500;600;700&display=swap">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<script>(function(){try{var t=localStorage.getItem('rlcft-theme');if(t&&t!=='system')document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>
</head>
<body class="guest">
<button class="icon-btn guest-theme" data-theme-toggle aria-label="Switch light or dark mode"><?= icon('moon', 'when-light') ?><?= icon('sun', 'when-dark') ?></button>
<?= $content ?>
<div class="toasts" id="toasts" aria-live="polite"></div>
<?= flash_script() ?>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
