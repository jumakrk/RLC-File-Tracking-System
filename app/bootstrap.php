<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('APP', __DIR__);

$GLOBALS['__config'] = is_file(ROOT . '/config/config.php') ? require ROOT . '/config/config.php' : null;

require APP . '/helpers.php';
require APP . '/db.php';
require APP . '/auth.php';
require APP . '/custody.php';
require APP . '/icons.php';
require APP . '/migrate.php';
require APP . '/mailer.php';
require APP . '/tokens.php';

date_default_timezone_set((string) config('timezone', 'Africa/Nairobi'));
error_reporting(E_ALL);
ini_set('display_errors', config('debug') ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', ROOT . '/storage/logs/php-error.log');

if (PHP_SAPI !== 'cli') {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $lifetime = (int) config('session_lifetime_minutes', 600) * 60;
    ini_set('session.gc_maxlifetime', (string) $lifetime);
    session_name('rlcft');
    session_set_cookie_params([
        'lifetime' => $lifetime,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Permissions-Policy: camera=(self), microphone=(), geolocation=()');
}
