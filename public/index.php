<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

if (config('db') === null) {
    header('Location: install.php');
    exit;
}

migrate();

foreach (glob(APP . '/controllers/*.php') as $c) require $c;

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = base_path();
if ($base !== '' && str_starts_with($path, $base)) $path = substr($path, strlen($base));
$path = trim(rawurldecode($path), '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    foreach (require APP . '/routes.php' as [$m, $pattern, $handler, $guard]) {
        if ($m !== $method) continue;
        $regex = '#^' . strtr($pattern, [
            '{id}'    => '(?P<id>\d+)',
            '{token}' => '(?P<token>[A-Za-z0-9_-]{16,40})',   // QR label codes
            '{key}'   => '(?P<key>[A-Za-z0-9_-]{40,60})',     // emailed one-time links
        ]) . '$#';
        if (!preg_match($regex, $path, $mm)) continue;

        if ($guard === 'public') {
            // Reachable signed in or out (emailed links).
        } elseif ($guard === 'guest') {
            if (current_user()) redirect('');
        } elseif ($guard === 'auth') {
            require_login();
        } elseif ($guard === 'super_admin') {
            require_login();
            if (!is_super_admin()) abort(403, 'Only the Super Admin can manage roles and permissions.');
        } else {
            require_perm($guard);
        }
        if ($m === 'POST') verify_csrf();

        $args = array_filter($mm, 'is_string', ARRAY_FILTER_USE_KEY);
        $handler(...array_map(fn ($v) => ctype_digit($v) ? (int) $v : $v, array_values($args)));
        exit;
    }
    abort(404, 'That page does not exist.');
} catch (Throwable $e) {
    error_log((string) $e);
    if (config('debug')) {
        http_response_code(500);
        echo '<pre>' . e((string) $e) . '</pre>';
        exit;
    }
    abort(500, 'Something went wrong. The error has been logged.');
}
