<?php
declare(strict_types=1);

/** True while any Super Admin listed in config.php has not activated their account yet. */
function super_admin_setup_open(): bool
{
    $emails = config_super_admins();
    if (!$emails) return false;
    $in = implode(',', array_fill(0, count($emails), '?'));
    return (int) val("SELECT COUNT(*) FROM users WHERE email IN ($in) AND password_hash IS NOT NULL", $emails) < count($emails);
}

function login_form(): void
{
    view('auth/login', [
        'scanPending' => str_contains((string) ($_SESSION['intended'] ?? ''), '/s/'),
        'setupOpen'   => super_admin_setup_open(),
    ], 'layout_guest');
}

function login_post(): void
{
    $err = attempt_login((string) input('email', ''), (string) ($_POST['password'] ?? ''));
    if ($err) {
        keep_old();
        flash('error', $err);
        redirect('login');
    }
    clear_old();
    $to = (string) ($_SESSION['intended'] ?? '');
    unset($_SESSION['intended']);
    if ($to !== '' && str_starts_with($to, '/') && !str_starts_with($to, '//')) {
        header('Location: ' . $to);
        exit;
    }
    redirect('');
}

function logout_post(): void
{
    logout();
    flash('success', 'You have signed out.');
    redirect('login');
}

// ---------------------------------------------------------------------------
// Forgotten password
// ---------------------------------------------------------------------------

function forgot_form(): void
{
    view('auth/forgot', ['title' => 'Reset password'], 'layout_guest');
}

function forgot_post(): void
{
    $email = mb_strtolower((string) input('email', ''));
    // Same answer whether or not the account exists, so the page cannot be used to probe for staff emails.
    $answer = 'If that email belongs to an active File Tracker account, a reset link is on its way. Check your inbox (and junk folder) in the next few minutes.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || throttled('reset:' . $email, 3, 60) || throttled('reset-ip:' . client_ip(), 10, 60)) {
        flash('success', $answer);
        redirect('forgot-password');
    }
    $u = row('SELECT * FROM users WHERE email = ? AND is_active = 1', [$email]);
    if ($u) {
        // Someone who never accepted their invitation gets a fresh invitation instead.
        $u['password_hash'] ? send_password_reset($u) : send_invitation($u, 'invite');
        audit('auth.reset_requested', 'user', (int) $u['id']);
    }
    flash('success', $answer);
    redirect('forgot-password');
}

// ---------------------------------------------------------------------------
// Emailed links: invitation, Super Admin setup, password reset
// ---------------------------------------------------------------------------

function password_form(string $token): void
{
    $t = token_find($token);
    if (!$t || !$t['is_active']) {
        view('auth/link_invalid', ['title' => 'Link expired'], 'layout_guest');
    }
    view('auth/set_password', ['title' => 'Set your password', 't' => $t, 'token' => $token], 'layout_guest');
}

function password_post(string $token): void
{
    $t = token_find($token);
    if (!$t || !$t['is_active']) {
        view('auth/link_invalid', ['title' => 'Link expired'], 'layout_guest');
    }
    $pw = (string) ($_POST['password'] ?? '');
    if ($p = password_problem($pw)) {
        flash('error', $p);
        redirect('password/' . $token);
    }
    if ($pw !== (string) ($_POST['confirm'] ?? '')) {
        flash('error', 'The two passwords do not match.');
        redirect('password/' . $token);
    }
    $firstTime = $t['email_verified_at'] === null;
    update('users', [
        'password_hash'     => password_hash($pw, PASSWORD_DEFAULT),
        'email_verified_at' => $t['email_verified_at'] ?? date('Y-m-d H:i:s'),
        'must_change_pw'    => 0,
        'updated_at'        => date('Y-m-d H:i:s'),
    ], 'id = ?', [$t['user_id']]);
    token_consume($t);
    login_user((int) $t['user_id']);
    audit($firstTime ? 'auth.account_activated' : 'auth.password_reset', 'user', (int) $t['user_id'], ['via' => $t['purpose']]);

    if ($firstTime && $t['purpose'] === 'invite' && ($inviter = (int) val('SELECT invited_by FROM users WHERE id = ?', [$t['user_id']]))) {
        notify($inviter, 'account', $t['name'] . ' has joined', 'They verified their email and set a password.', 'people');
    }
    flash('success', $firstTime ? 'Welcome, your account is active.' : 'Password changed. You are signed in.');
    redirect('');
}

// ---------------------------------------------------------------------------
// First Super Admin (email comes from config.php, never from the code)
// ---------------------------------------------------------------------------

function setup_form(): void
{
    if (!config_super_admins()) redirect('login');
    view('auth/setup', ['title' => 'Super Admin setup'], 'layout_guest');
}

/** Any address listed in config 'super_admins' can activate here. The link only ever goes to that inbox. */
function setup_post(): void
{
    if (!config_super_admins()) redirect('login');
    $email = mb_strtolower((string) input('email', ''));
    $name = trim((string) input('name', ''));
    $answer = 'If that address is a configured Super Admin, a setup link has been sent to it. Open it on any device to finish.';
    if ($name === '' || throttled('setup:' . client_ip(), 5, 60)) {
        flash('success', $answer);
        redirect('setup');
    }
    if (is_config_super_admin($email)) {
        $u = row('SELECT * FROM users WHERE email = ?', [$email]);
        if (!$u) {
            $id = insert('users', [
                'name'       => mb_substr($name, 0, 120),
                'email'      => $email,
                'role_id'    => (int) val("SELECT id FROM roles WHERE slug = 'super_admin'"),
                'department' => 'Administration',
                'invited_at' => date('Y-m-d H:i:s'),
            ]);
            $u = row('SELECT * FROM users WHERE id = ?', [$id]);
        }
        if ($u['is_active']) {
            // Already activated: send a password reset instead of a second setup.
            $u['password_hash'] ? send_password_reset($u) : send_invitation($u, 'setup');
        }
        audit('auth.setup_requested', 'user', (int) $u['id']);
    }
    flash('success', $answer);
    redirect('setup');
}

// ---------------------------------------------------------------------------
// Local outbox: read emails saved by the 'log' mail driver.
// Only when mail is in local test mode AND the request comes from this computer,
// so it can never expose reset links on a live server.
// ---------------------------------------------------------------------------

function outbox_allowed(): bool
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return (config('mail')['driver'] ?? 'log') === 'log' && in_array($ip, ['127.0.0.1', '::1'], true);
}

function outbox_index(): void
{
    if (!outbox_allowed()) abort(404);
    $dir = ROOT . '/storage/mail';
    $file = basename((string) input('f', ''));
    if ($file !== '' && preg_match('/^[\w-]+\.html$/', $file) && is_file("$dir/$file")) {
        header('Content-Type: text/html; charset=utf-8');
        readfile("$dir/$file");
        exit;
    }
    $mails = [];
    foreach (glob("$dir/*.html") ?: [] as $p) {
        $head = (string) file_get_contents($p, false, null, 0, 400);
        preg_match('/^To: (.*)$/m', $head, $to);
        preg_match('/^Subject: (.*)$/m', $head, $sub);
        $mails[] = ['f' => basename($p), 'to' => $to[1] ?? '', 'subject' => $sub[1] ?? '', 'at' => filemtime($p)];
    }
    usort($mails, fn ($a, $b) => $b['at'] <=> $a['at']);
    view('auth/outbox', ['title' => 'Local outbox', 'mails' => array_slice($mails, 0, 50)], 'layout_guest');
}
