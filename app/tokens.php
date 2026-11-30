<?php
declare(strict_types=1);

/**
 * One-time links for invitations, password resets and Super Admin setup.
 * Only a SHA-256 hash is stored, so a database leak does not expose working links.
 */
const TOKEN_TTL_MINUTES = ['invite' => 72 * 60, 'setup' => 60, 'reset' => 30];

function token_create(int $userId, string $purpose): string
{
    // A new link replaces any older unused link of the same kind.
    q('UPDATE user_tokens SET used_at = NOW() WHERE user_id = ? AND purpose = ? AND used_at IS NULL', [$userId, $purpose]);
    $raw = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    insert('user_tokens', [
        'user_id'    => $userId,
        'purpose'    => $purpose,
        'token_hash' => hash('sha256', $raw),
        'expires_at' => date('Y-m-d H:i:s', time() + TOKEN_TTL_MINUTES[$purpose] * 60),
    ]);
    return $raw;
}

/** Returns the token row joined with its user, or null if invalid, used or expired. */
function token_find(string $raw): ?array
{
    if (!preg_match('/^[A-Za-z0-9_-]{40,60}$/', $raw)) return null;
    return row('SELECT t.*, u.name, u.email, u.is_active, u.email_verified_at, u.password_hash
        FROM user_tokens t JOIN users u ON u.id = t.user_id
        WHERE t.token_hash = ? AND t.used_at IS NULL AND t.expires_at > NOW()', [hash('sha256', $raw)]);
}

function token_consume(array $token): void
{
    q('UPDATE user_tokens SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$token['user_id']]);
}

function ttl_words(string $purpose): string
{
    $m = TOKEN_TTL_MINUTES[$purpose];
    return $m >= 1440 ? ($m / 1440) . ' days' : ($m >= 60 ? ($m / 60) . ' hour' . ($m > 60 ? 's' : '') : $m . ' minutes');
}

/** Sends the invitation (or setup) email. Returns false if the email could not be sent. */
function send_invitation(array $user, string $purpose = 'invite'): bool
{
    $raw = token_create((int) $user['id'], $purpose);
    $link = abs_url('password/' . $raw);
    $first = explode(' ', trim($user['name']))[0];
    $inviter = $purpose === 'invite' && current_user() ? e(current_user()['name']) . ' has added you' : 'You have been added';
    $html = mail_template(
        $purpose === 'setup' ? 'Set up your Super Admin account' : 'You have been invited to the File Tracker',
        'Dear ' . e($first) . ',<br><br>' . ($purpose === 'setup'
            ? 'This address is listed as a Super Admin for the RLC Advocates LLP File Tracker. Confirm it is yours and choose a password to finish setting up the account.'
            : $inviter . ' to the RLC Advocates LLP File Tracker, where you can find, scan and hand over physical files. Confirm this is your email address and choose a password to activate your account.'),
        'Confirm email and set password',
        $link,
        'This link works once and expires in ' . ttl_words($purpose) . '. If you were not expecting this email, you can ignore it.'
    );
    return send_mail($user['email'], $purpose === 'setup' ? 'Set up your File Tracker Super Admin account' : 'Your File Tracker invitation', $html);
}

function send_password_reset(array $user): bool
{
    $raw = token_create((int) $user['id'], 'reset');
    $html = mail_template(
        'Reset your password',
        'Dear ' . e(explode(' ', trim($user['name']))[0]) . ',<br><br>We received a request to reset the password for your File Tracker account. Choose a new password using the button below.',
        'Choose a new password',
        abs_url('password/' . $raw),
        'This link works once and expires in ' . ttl_words('reset') . '. If you did not ask for this, ignore this email; your password has not changed.'
    );
    return send_mail($user['email'], 'Reset your File Tracker password', $html);
}
