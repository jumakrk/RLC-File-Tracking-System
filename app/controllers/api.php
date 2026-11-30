<?php
declare(strict_types=1);

/** Instant search for the command palette (Ctrl+K / "/"). Answers "where is it?" in one line. */
function api_search(): void
{
    $q = (string) input('q', '');
    if (mb_strlen($q) < 2) json_out(['ok' => true, 'files' => [], 'people' => []]);
    $qq = files_query(['q' => $q, 'status' => '', 'where' => '', 'area' => '', 'advocate' => '', 'sort' => 'recent']);
    $files = rows("SELECT f.*, u.name AS holder_name, u.desk_location AS holder_desk, u.extension AS holder_ext
        FROM files f LEFT JOIN users u ON u.id = f.current_holder_id WHERE {$qq['where']} ORDER BY {$qq['order']} LIMIT 8", $qq['params']);
    $out = array_map(fn ($f) => [
        'id'     => (int) $f['id'],
        'label'  => file_label($f),
        'title'  => $f['title'],
        'client' => $f['client_name'],
        'status' => $f['status'],
        'where'  => where_is($f),
        'url'    => url('files/' . $f['id']),
    ], $files);
    $people = [];
    if (can('users.view')) {
        $like = "%$q%";
        $people = array_map(fn ($p) => ['name' => $p['name'], 'sub' => trim(($p['department'] ?? '') . ' ' . ($p['desk_location'] ? '· ' . $p['desk_location'] : '')), 'holding' => (int) $p['holding'], 'url' => url('files?where=user:' . $p['id'])],
            rows('SELECT u.id, u.name, u.department, u.desk_location, (SELECT COUNT(*) FROM files f WHERE f.current_holder_id = u.id) holding FROM users u WHERE u.is_active = 1 AND u.password_hash IS NOT NULL AND u.name LIKE ? ORDER BY u.name LIMIT 4', [$like]));
    }
    json_out(['ok' => true, 'files' => $out, 'people' => $people]);
}

function api_notifications(): void
{
    $uid = current_user()['id'];
    $items = rows('SELECT id, type, title, body, link, read_at, created_at FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 20', [$uid]);
    foreach ($items as &$i) {
        $i['ago'] = time_ago($i['created_at']);
        $i['link'] = $i['link'] ? url($i['link']) : null;
    }
    json_out(['ok' => true, 'unread' => (int) val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [$uid]), 'items' => $items]);
}

function api_notifications_read(): void
{
    $id = (int) input('id', 0);
    if ($id) q('UPDATE notifications SET read_at = NOW() WHERE id = ? AND user_id = ?', [$id, current_user()['id']]);
    else q('UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL', [current_user()['id']]);
    json_out(['ok' => true]);
}

function api_users(): void
{
    json_out(['ok' => true, 'users' => rows('SELECT id, name, department FROM users WHERE is_active = 1 AND password_hash IS NOT NULL ORDER BY name')]);
}
