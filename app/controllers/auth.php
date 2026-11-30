<?php
declare(strict_types=1);

function login_form(): void
{
    view('auth/login', ['scanPending' => str_contains((string) ($_SESSION['intended'] ?? ''), '/s/')], 'layout_guest');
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
    $isScan = str_contains($to, '/s/');
    if (!$isScan && (int) val('SELECT must_change_pw FROM users WHERE id = ?', [$_SESSION['uid']]) === 1) {
        flash('info', 'Set a new password before you continue.');
        redirect('profile');
    }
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
