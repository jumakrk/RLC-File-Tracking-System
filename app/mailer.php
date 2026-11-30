<?php
declare(strict_types=1);

/**
 * Outgoing email.
 *
 * Drivers (config 'mail' => ['driver' => ...]):
 *  - graph: sends through the firm's own Microsoft 365 tenant using Microsoft Graph
 *           (OAuth client credentials). No third-party service, no mailbox password stored.
 *  - log:   writes each email to storage/mail/*.html instead of sending. For local testing.
 */
function send_mail(string $to, string $subject, string $html): bool
{
    $cfg = config('mail', []);
    $driver = $cfg['driver'] ?? 'log';
    try {
        if ($driver === 'graph') {
            graph_send_mail($cfg, $to, $subject, $html);
        } else {
            log_mail($to, $subject, $html);
        }
        audit('mail.sent', null, null, ['to' => $to, 'subject' => $subject, 'driver' => $driver]);
        return true;
    } catch (Throwable $e) {
        error_log('Mail to ' . $to . ' failed: ' . $e->getMessage());
        audit('mail.failed', null, null, ['to' => $to, 'subject' => $subject, 'error' => mb_substr($e->getMessage(), 0, 300)]);
        $GLOBALS['__mail_error'] = $e->getMessage();
        return false;
    }
}

function last_mail_error(): string
{
    return (string) ($GLOBALS['__mail_error'] ?? '');
}

function mail_driver_ready(): bool
{
    $c = config('mail', []);
    if (($c['driver'] ?? 'log') === 'log') return true;
    $g = $c['graph'] ?? [];
    return !empty($c['from']) && !empty($g['tenant_id']) && !empty($g['client_id']) && !empty($g['client_secret']);
}

function log_mail(string $to, string $subject, string $html): void
{
    $dir = ROOT . '/storage/mail';
    if (!is_dir($dir)) mkdir($dir, 0700, true);
    $name = date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.html';
    $head = "<!--\nTo: $to\nSubject: $subject\nDate: " . date('r') . "\n-->\n";
    file_put_contents("$dir/$name", $head . $html);
}

function graph_token(array $cfg): string
{
    $g = $cfg['graph'];
    $cache = ROOT . '/storage/graph-token.json';
    if (is_file($cache)) {
        $c = json_decode((string) file_get_contents($cache), true);
        if (!empty($c['token']) && ($c['exp'] ?? 0) > time() + 120 && ($c['cid'] ?? '') === $g['client_id']) return $c['token'];
    }
    $res = http_json('https://login.microsoftonline.com/' . rawurlencode($g['tenant_id']) . '/oauth2/v2.0/token', [
        'client_id'     => $g['client_id'],
        'client_secret' => $g['client_secret'],
        'scope'         => 'https://graph.microsoft.com/.default',
        'grant_type'    => 'client_credentials',
    ], null, true);
    if (empty($res['body']['access_token'])) {
        throw new RuntimeException('Microsoft 365 sign-in failed: ' . ($res['body']['error_description'] ?? ('HTTP ' . $res['code'])));
    }
    file_put_contents($cache, json_encode(['token' => $res['body']['access_token'], 'exp' => time() + (int) ($res['body']['expires_in'] ?? 3000), 'cid' => $g['client_id']]));
    @chmod($cache, 0600);
    return $res['body']['access_token'];
}

function graph_send_mail(array $cfg, string $to, string $subject, string $html): void
{
    $from = $cfg['from'];
    $payload = [
        'message' => [
            'subject'      => $subject,
            'body'         => ['contentType' => 'HTML', 'content' => $html],
            'toRecipients' => [['emailAddress' => ['address' => $to]]],
        ],
        'saveToSentItems' => true,
    ];
    $res = http_json('https://graph.microsoft.com/v1.0/users/' . rawurlencode($from) . '/sendMail', $payload, graph_token($cfg));
    if ($res['code'] !== 202) {
        $msg = $res['body']['error']['message'] ?? ('HTTP ' . $res['code']);
        if ($res['code'] === 403) $msg .= ' (check the app has the Application Mail.Send role scoped to ' . $from . ')';
        throw new RuntimeException('Microsoft 365 refused the email: ' . $msg);
    }
}

/** @return array{code:int, body:array} */
function http_json(string $url, array $data, ?string $bearer = null, bool $form = false): array
{
    $ch = curl_init($url);
    $headers = ['Accept: application/json'];
    if ($bearer) $headers[] = 'Authorization: Bearer ' . $bearer;
    if (!$form) $headers[] = 'Content-Type: application/json';
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $form ? http_build_query($data) : json_encode($data),
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
    ]);
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($raw === false) throw new RuntimeException('Could not reach Microsoft 365: ' . $err);
    return ['code' => $code, 'body' => json_decode((string) $raw, true) ?: []];
}

/** Branded, Outlook-safe email (tables and inline styles only). */
function mail_template(string $heading, string $introHtml, string $buttonLabel = '', string $buttonUrl = '', string $footnote = ''): string
{
    $logo = abs_url('assets/img/rlc-logo-colour.png');
    $btn = $buttonUrl === '' ? '' : '
        <tr><td style="padding:8px 0 24px">
          <a href="' . e($buttonUrl) . '" style="display:inline-block;background:#0047AB;color:#ffffff;text-decoration:none;font-weight:bold;padding:13px 26px;border-radius:8px;font-family:Arial,sans-serif;font-size:15px">' . e($buttonLabel) . '</a>
        </td></tr>
        <tr><td style="font-family:Arial,sans-serif;font-size:12px;color:#7b8798;padding-bottom:20px;word-break:break-all">If the button does not work, copy this link into your browser:<br><a href="' . e($buttonUrl) . '" style="color:#0047AB">' . e($buttonUrl) . '</a></td></tr>';
    return '<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head>
<body style="margin:0;padding:0;background:#f4f6f9">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6f9;padding:24px 12px"><tr><td align="center">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:12px;border-top:4px solid #FF5D00">
    <tr><td style="padding:28px 32px 8px"><img src="' . e($logo) . '" alt="RLC Advocates LLP" width="120" style="display:block;border:0"></td></tr>
    <tr><td style="padding:8px 32px 0">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
        <tr><td style="font-family:Arial,sans-serif;font-size:22px;font-weight:bold;color:#0A1628;padding-bottom:12px">' . e($heading) . '</td></tr>
        <tr><td style="font-family:Arial,sans-serif;font-size:15px;line-height:1.6;color:#334155;padding-bottom:20px">' . $introHtml . '</td></tr>
        ' . $btn . '
        ' . ($footnote !== '' ? '<tr><td style="font-family:Arial,sans-serif;font-size:13px;line-height:1.5;color:#7b8798;padding-bottom:24px">' . $footnote . '</td></tr>' : '') . '
      </table>
    </td></tr>
    <tr><td style="padding:16px 32px 24px;border-top:1px solid #e3e8ef;font-family:Arial,sans-serif;font-size:11px;line-height:1.5;color:#7b8798">
      RLC Advocates LLP · File Tracker<br>Blue Shield Towers, 5th Floor, Upperhill-Hospital Road · P.O. Box 3748-00200, Nairobi<br>
      This is an automated message. Do not reply to it.
    </td></tr>
  </table>
</td></tr></table>
</body></html>';
}
