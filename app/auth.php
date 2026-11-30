<?php
declare(strict_types=1);

function current_user(): ?array
{
    static $user = false;
    if ($user !== false) return $user;
    $user = null;
    $id = $_SESSION['uid'] ?? null;
    if (!$id || !config('db')) return null;
    try {
        $u = row('SELECT u.*, r.slug AS role_slug, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ? AND u.is_active = 1', [$id]);
    } catch (Throwable $e) {
        return null;
    }
    if (!$u) {
        unset($_SESSION['uid']);
        return null;
    }
    $u['permissions'] = array_flip(array_column(
        rows('SELECT p.slug FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = ?', [$u['role_id']]),
        'slug'
    ));
    $user = $u;
    return $user;
}

function is_super_admin(): bool
{
    return (current_user()['role_slug'] ?? '') === 'super_admin';
}

function can(string $perm): bool
{
    $u = current_user();
    if (!$u) return false;
    if ($u['role_slug'] === 'super_admin') return true;
    return isset($u['permissions'][$perm]);
}

function require_login(): void
{
    if (!current_user()) {
        $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? url('');
        if (wants_json()) json_out(['ok' => false, 'error' => 'Please sign in again.'], 401);
        redirect('login');
    }
}

function require_perm(string $perm): void
{
    require_login();
    if (!can($perm)) abort(403, 'Your role does not have access to this. Ask the Super Admin if you need it.');
}

function too_many_attempts(string $email): bool
{
    $max = (int) config('login_max_attempts', 6);
    $n = (int) val('SELECT COUNT(*) FROM login_attempts WHERE (email = ? OR ip = ?) AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)', [$email, client_ip()]);
    return $n >= $max;
}

function attempt_login(string $email, string $password): ?string
{
    $email = mb_strtolower(trim($email));
    if (too_many_attempts($email)) {
        return 'Too many attempts. Wait 15 minutes and try again.';
    }
    $u = row('SELECT * FROM users WHERE email = ?', [$email]);
    if (!$u || !password_verify($password, $u['password_hash'])) {
        insert('login_attempts', ['email' => $email, 'ip' => client_ip()]);
        return 'Email or password is incorrect.';
    }
    if (!$u['is_active']) {
        return 'This account is deactivated. Contact the administrator.';
    }
    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
        update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], 'id = ?', [$u['id']]);
    }
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $u['id'];
    q('DELETE FROM login_attempts WHERE email = ?', [$email]);
    update('users', ['last_login_at' => date('Y-m-d H:i:s')], 'id = ?', [$u['id']]);
    audit('auth.login', 'user', (int) $u['id']);
    return null;
}

function logout(): void
{
    audit('auth.logout', 'user', current_user()['id'] ?? null);
    $_SESSION = [];
    session_regenerate_id(true);
}

function password_problem(string $pw): ?string
{
    if (mb_strlen($pw) < 10) return 'Use at least 10 characters.';
    if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) return 'Mix letters and numbers.';
    return null;
}
