<?php
declare(strict_types=1);

/**
 * Single place where a file changes hands. Every custody change goes through here so the
 * movement log, due dates, requests, watchers and notifications stay consistent.
 *
 * $toUserId null means the file goes to a physical location (registry, archive, court).
 */
function custody_move(array $file, ?int $toUserId, string $action, string $method = 'manual', string $note = '', ?string $location = null): int
{
    $me = current_user();
    $fromUserId = $file['current_holder_id'] !== null ? (int) $file['current_holder_id'] : null;
    $days = max(1, (int) setting('overdue_days', 7));

    db()->beginTransaction();
    try {
        if ($toUserId === null) {
            $location = $location ?: ($file['home_location'] ?: registry_name());
            q('UPDATE files SET current_holder_id = NULL, current_location = ?, checked_out_at = NULL, due_back_at = NULL, updated_at = NOW() WHERE id = ?', [$location, $file['id']]);
        } else {
            q('UPDATE files SET current_holder_id = ?, current_location = NULL, checked_out_at = NOW(), due_back_at = DATE_ADD(NOW(), INTERVAL ? DAY), updated_at = NOW() WHERE id = ?', [$toUserId, $days, $file['id']]);
        }
        $movementId = insert('file_movements', [
            'file_id'      => $file['id'],
            'action'       => $action,
            'from_user_id' => $fromUserId,
            'to_user_id'   => $toUserId,
            'location'     => $toUserId === null ? $location : null,
            'by_user_id'   => $me['id'] ?? null,
            'method'       => $method,
            'note'         => $note !== '' ? mb_substr($note, 0, 255) : null,
            'ip'           => client_ip(),
        ]);
        if ($toUserId !== null) {
            q("UPDATE file_requests SET status = 'fulfilled', closed_at = NOW() WHERE file_id = ? AND requested_by = ? AND status = 'pending'", [$file['id'], $toUserId]);
        }
        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }

    custody_notify($file, $fromUserId, $toUserId, $location, $action);
    return $movementId;
}

function registry_name(): string
{
    static $n = null;
    return $n ??= (string) (val('SELECT name FROM locations WHERE is_registry = 1 ORDER BY id LIMIT 1') ?: 'Main Registry');
}

function custody_notify(array $file, ?int $from, ?int $to, ?string $location, string $action): void
{
    $me = current_user();
    $myId = (int) ($me['id'] ?? 0);
    $actor = $me['name'] ?? 'System';
    $label = $file['file_no'] . ($file['volume'] > 1 ? ' Vol ' . $file['volume'] : '');
    $link = 'files/' . $file['id'];
    $toName = $to ? (string) val('SELECT name FROM users WHERE id = ?', [$to]) : $location;
    $sent = [$myId => true];

    if ($from && !isset($sent[$from]) && $action !== 'undo') {
        notify($from, 'custody', "$label has left your custody", "$actor moved it to $toName.", $link);
        $sent[$from] = true;
    }
    if ($to && !isset($sent[$to])) {
        notify($to, 'custody', "$label is now with you", "$actor handed you this file.", $link);
        $sent[$to] = true;
    }
    // People waiting on the file learn where it is now.
    foreach (rows("SELECT DISTINCT requested_by FROM file_requests WHERE file_id = ? AND status = 'pending'", [$file['id']]) as $r) {
        $uid = (int) $r['requested_by'];
        if (isset($sent[$uid])) continue;
        notify($uid, 'request', "$label you requested has moved", "Now with $toName.", $link);
        $sent[$uid] = true;
    }
    foreach (rows('SELECT user_id FROM file_watchers WHERE file_id = ?', [$file['id']]) as $w) {
        $uid = (int) $w['user_id'];
        if (isset($sent[$uid])) continue;
        notify($uid, 'watch', "$label moved", "Now with $toName.", $link);
        $sent[$uid] = true;
    }
}

function file_label(array $f): string
{
    return $f['file_no'] . ((int) $f['volume'] > 1 ? ' · Vol ' . (int) $f['volume'] : '');
}

/** Can the current user move this file in the given way? Returns an error message or null. */
function custody_denied(array $file, string $how): ?string
{
    $me = current_user();
    $holdsIt = (int) ($file['current_holder_id'] ?? 0) === (int) $me['id'];
    switch ($how) {
        case 'take':
            if (!can('custody.scan')) return 'Your role cannot take custody of files.';
            return null;
        case 'transfer':
            if (!can('custody.transfer')) return 'Your role cannot hand files over.';
            if (!$holdsIt && !can('custody.override')) return 'Only the person holding this file, or the registry, can hand it over.';
            return null;
        case 'return':
            if (!can('custody.return')) return 'Your role cannot return files to the registry.';
            if (!$holdsIt && $file['current_holder_id'] !== null && !can('custody.override')) return 'Only the holder or the registry can check this file back in.';
            return null;
    }
    return 'Not allowed.';
}

function file_where_visible(string $alias = 'f'): string
{
    return can('files.view_confidential') ? '1=1' : "($alias.is_confidential = 0 OR $alias.current_holder_id = " . (int) current_user()['id'] . ')';
}

function find_file(int $id): array
{
    $f = row('SELECT f.*, u.name AS holder_name, u.desk_location AS holder_desk, u.extension AS holder_ext
              FROM files f LEFT JOIN users u ON u.id = f.current_holder_id
              WHERE f.id = ? AND ' . file_where_visible('f'), [$id]);
    if (!$f) abort(404, 'That file does not exist or you do not have access to it.');
    return $f;
}

function where_is(array $f): array
{
    if (!empty($f['missing_since'])) {
        $last = $f['current_holder_id'] ? 'Last with ' . ($f['holder_name'] ?? 'a colleague') : 'Last at ' . ($f['current_location'] ?: ($f['home_location'] ?: registry_name()));
        return ['kind' => 'missing', 'text' => 'Missing', 'sub' => $last . ' · reported ' . time_ago($f['missing_since']), 'since' => null, 'overdue' => false, 'missing' => true];
    }
    if ($f['current_holder_id']) {
        $overdue = $f['due_back_at'] && strtotime($f['due_back_at']) < time();
        return [
            'kind'    => 'person',
            'text'    => $f['holder_name'] ?? 'Staff member',
            'sub'     => trim(($f['holder_desk'] ?? '') . (!empty($f['holder_ext']) ? ' · Ext ' . $f['holder_ext'] : ''), ' ·'),
            'since'   => $f['checked_out_at'],
            'overdue' => $overdue,
        ];
    }
    return ['kind' => 'place', 'text' => $f['current_location'] ?: ($f['home_location'] ?: registry_name()), 'sub' => $f['home_location'] && $f['home_location'] !== $f['current_location'] ? 'Home: ' . $f['home_location'] : '', 'since' => null, 'overdue' => false];
}
