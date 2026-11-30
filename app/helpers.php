<?php
declare(strict_types=1);

function config(string $key, $default = null)
{
    $c = $GLOBALS['__config'] ?? [];
    return $c[$key] ?? $default;
}

function e($v): string
{
    return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_path(): string
{
    $p = parse_url((string) config('url', ''), PHP_URL_PATH) ?: '';
    return rtrim($p, '/');
}

function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function abs_url(string $path = ''): string
{
    return rtrim((string) config('url', ''), '/') . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = ROOT . '/public/assets/' . $path;
    $v = is_file($file) ? filemtime($file) : 1;
    return url('assets/' . $path) . '?v=' . $v;
}

function redirect(string $path): never
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)));
    exit;
}

function back(string $fallback = ''): never
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = parse_url((string) config('url'), PHP_URL_HOST);
    if ($ref && parse_url($ref, PHP_URL_HOST) === $host) {
        header('Location: ' . $ref);
        exit;
    }
    redirect($fallback);
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function input(string $key, $default = null)
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function wants_json(): bool
{
    return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
        || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
}

function json_out($data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/** Hands pending flash messages to app.js, which shows them as toasts. Call once per page, in the layout. */
function flash_script(): string
{
    $f = array_map(fn ($m) => ['type' => in_array($m['type'], ['success', 'error', 'info', 'warning'], true) ? $m['type'] : 'info', 'msg' => (string) $m['msg']], take_flashes());
    return '<script type="application/json" id="flash-data">' . json_encode($f, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) . '</script>';
}

function old(string $key, $default = '')
{
    return $_SESSION['old'][$key] ?? $default;
}

function keep_old(): void
{
    $_SESSION['old'] = $_POST;
    unset($_SESSION['old']['password'], $_SESSION['old']['_csrf']);
}

function clear_old(): void
{
    unset($_SESSION['old']);
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $t = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        if (wants_json()) {
            json_out(['ok' => false, 'error' => 'Your session expired. Reload the page and try again.'], 419);
        }
        http_response_code(419);
        flash('error', 'Your session expired. Please try again.');
        back();
    }
}

function view(string $name, array $data = [], ?string $layout = 'layout'): never
{
    extract($data, EXTR_SKIP);
    ob_start();
    require APP . '/views/' . $name . '.php';
    $content = ob_get_clean();
    if ($layout) {
        require APP . '/views/' . $layout . '.php';
    } else {
        echo $content;
    }
    exit;
}

function partial(string $name, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require APP . '/views/partials/' . $name . '.php';
}

function abort(int $code, string $msg = ''): never
{
    http_response_code($code);
    if (wants_json()) {
        json_out(['ok' => false, 'error' => $msg ?: 'Error ' . $code], $code);
    }
    $title = [403 => 'Access restricted', 404 => 'Not found', 419 => 'Session expired'][$code] ?? 'Something went wrong';
    view('error', ['code' => $code, 'title' => $title, 'message' => $msg], current_user() ? 'layout' : 'layout_guest');
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'cli'), 0, 45);
}

/** Dates in house style: 20 October 2026 */
function fmt_date($dt): string
{
    if (!$dt) return '';
    $t = is_numeric($dt) ? (int) $dt : strtotime((string) $dt);
    return $t ? date('j F Y', $t) : '';
}

function fmt_datetime($dt): string
{
    if (!$dt) return '';
    $t = strtotime((string) $dt);
    return $t ? date('j F Y, H:i', $t) : '';
}

function time_ago($dt): string
{
    if (!$dt) return '';
    $diff = time() - strtotime((string) $dt);
    if ($diff < 45) return 'just now';
    if ($diff < 3600) return max(1, (int) round($diff / 60)) . ' min ago';
    if ($diff < 86400) return (int) round($diff / 3600) . ' h ago';
    if ($diff < 86400 * 7) {
        $d = (int) round($diff / 86400);
        return $d === 1 ? 'yesterday' : $d . ' days ago';
    }
    return fmt_date($dt);
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $i = '';
    foreach (array_slice($parts, 0, 2) as $p) $i .= mb_strtoupper(mb_substr($p, 0, 1));
    return $i ?: '?';
}

function norm_file_no(string $s): string
{
    return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $s));
}

function new_qr_token(): string
{
    // 24 chars, URL-safe, unguessable: labels cannot be forged by guessing.
    return rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
}

function audit(string $action, ?string $entity = null, ?int $entityId = null, array $details = []): void
{
    try {
        insert('audit_log', [
            'user_id'   => current_user()['id'] ?? null,
            'action'    => $action,
            'entity'    => $entity,
            'entity_id' => $entityId,
            'details'   => $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
            'ip'        => client_ip(),
        ]);
    } catch (Throwable $e) {
        error_log('audit failed: ' . $e->getMessage());
    }
}

function notify(int $userId, string $type, string $title, string $body = '', string $link = ''): void
{
    insert('notifications', ['user_id' => $userId, 'type' => $type, 'title' => mb_substr($title, 0, 160), 'body' => mb_substr($body, 0, 255), 'link' => $link]);
}

function status_badge(string $status): string
{
    $map = ['open' => 'green', 'dormant' => 'amber', 'closed' => 'grey', 'archived' => 'blue'];
    return '<span class="badge badge-' . ($map[$status] ?? 'grey') . '">' . e(ucfirst($status)) . '</span>';
}

function practice_areas(): array
{
    return array_values(array_filter(array_map('trim', explode("\n", (string) setting('practice_areas', '')))));
}

function paginate(int $total, int $perPage, int $page): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    return ['total' => $total, 'per' => $perPage, 'page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $perPage];
}

function query_with(array $changes): string
{
    $q = array_merge($_GET, $changes);
    unset($q['route']);
    $q = array_filter($q, fn ($v) => $v !== null && $v !== '');
    return $q ? '?' . http_build_query($q) : '?';
}
