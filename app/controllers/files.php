<?php
declare(strict_types=1);

const FILE_STATUSES = ['open', 'dormant', 'closed', 'archived'];

function files_filters(): array
{
    return [
        'q'       => (string) input('q', ''),
        'status'  => (string) input('status', ''),
        'where'   => (string) input('where', ''),   // registry | out | overdue | me | user:ID
        'area'    => (string) input('area', ''),
        'advocate'=> (string) input('advocate', ''),
        'sort'    => (string) input('sort', 'recent'),
    ];
}

/** Builds WHERE + params shared by the list, search API, labels and export. */
function files_query(array $f): array
{
    $w = [file_where_visible('f')];
    $p = [];
    if ($f['q'] !== '') {
        $terms = preg_split('/\s+/', $f['q']) ?: [];
        foreach (array_slice($terms, 0, 6) as $t) {
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $t) . '%';
            $norm = norm_file_no($t);
            $w[] = '(f.file_no LIKE ? OR f.title LIKE ? OR f.client_name LIKE ? OR f.advocate_name LIKE ? OR f.wakili_ref = ?' . ($norm !== '' ? ' OR f.file_no_norm LIKE ?' : '') . ')';
            array_push($p, $like, $like, $like, $like, $t);
            if ($norm !== '') $p[] = '%' . $norm . '%';
        }
    }
    if (in_array($f['status'], FILE_STATUSES, true)) {
        $w[] = 'f.status = ?';
        $p[] = $f['status'];
    }
    switch (true) {
        case $f['where'] === 'registry': $w[] = 'f.current_holder_id IS NULL'; break;
        case $f['where'] === 'out':      $w[] = 'f.current_holder_id IS NOT NULL'; break;
        case $f['where'] === 'overdue':  $w[] = 'f.current_holder_id IS NOT NULL AND f.due_back_at < NOW() AND f.missing_since IS NULL'; break;
        case $f['where'] === 'missing':  $w[] = 'f.missing_since IS NOT NULL'; break;
        case $f['where'] === 'me':       $w[] = 'f.current_holder_id = ?'; $p[] = current_user()['id']; break;
        case str_starts_with($f['where'], 'user:'): $w[] = 'f.current_holder_id = ?'; $p[] = (int) substr($f['where'], 5); break;
    }
    if ($f['area'] !== '') { $w[] = 'f.practice_area = ?'; $p[] = $f['area']; }
    if ($f['advocate'] !== '') { $w[] = 'f.advocate_name = ?'; $p[] = $f['advocate']; }

    $order = [
        'recent'  => 'f.updated_at DESC, f.id DESC',
        'file_no' => 'f.file_no ASC, f.volume ASC',
        'client'  => 'f.client_name ASC',
        'opened'  => 'f.opened_on DESC',
        'due'     => 'f.due_back_at IS NULL, f.due_back_at ASC',
    ][$f['sort']] ?? 'f.updated_at DESC';

    // Exact file-number hits float to the top when searching.
    if ($f['q'] !== '') {
        $order = '(f.file_no_norm = ' . db()->quote(norm_file_no($f['q'])) . ') DESC, ' . $order;
    }
    return ['where' => implode(' AND ', $w), 'params' => $p, 'order' => $order];
}

function files_index(): void
{
    $f = files_filters();
    $qq = files_query($f);
    $total = (int) val("SELECT COUNT(*) FROM files f WHERE {$qq['where']}", $qq['params']);
    $pg = paginate($total, 25, (int) input('page', 1));
    $files = rows("SELECT f.*, u.name AS holder_name, u.desk_location AS holder_desk, u.extension AS holder_ext
        FROM files f LEFT JOIN users u ON u.id = f.current_holder_id
        WHERE {$qq['where']} ORDER BY {$qq['order']} LIMIT {$pg['per']} OFFSET {$pg['offset']}", $qq['params']);
    $holders = rows('SELECT id, name FROM users WHERE is_active = 1 AND password_hash IS NOT NULL ORDER BY name');
    $advocates = array_column(rows("SELECT DISTINCT advocate_name FROM files WHERE advocate_name IS NOT NULL AND advocate_name <> '' ORDER BY advocate_name"), 'advocate_name');
    view('files/index', ['title' => 'Files', 'files' => $files, 'pg' => $pg, 'f' => $f, 'holders' => $holders, 'advocates' => $advocates]);
}

function my_files(): void
{
    $_GET['where'] = 'me';
    $_GET['sort'] = $_GET['sort'] ?? 'due';
    files_index();
}

function files_show(int $id): void
{
    $file = find_file($id);
    $me = current_user();
    $movements = rows('SELECT m.*, fu.name AS from_name, tu.name AS to_name, bu.name AS by_name
        FROM file_movements m LEFT JOIN users fu ON fu.id = m.from_user_id LEFT JOIN users tu ON tu.id = m.to_user_id LEFT JOIN users bu ON bu.id = m.by_user_id
        WHERE m.file_id = ? ORDER BY m.id DESC LIMIT 100', [$id]);
    $requests = rows("SELECT r.*, u.name AS requester FROM file_requests r JOIN users u ON u.id = r.requested_by WHERE r.file_id = ? AND r.status = 'pending' ORDER BY r.created_at", [$id]);
    $volumes = rows('SELECT id, volume, current_holder_id, current_location FROM files WHERE file_no = ? AND id <> ? ORDER BY volume', [$file['file_no'], $id]);
    $watching = (bool) val('SELECT 1 FROM file_watchers WHERE user_id = ? AND file_id = ?', [$me['id'], $id]);
    $myRequest = (bool) val("SELECT 1 FROM file_requests WHERE file_id = ? AND requested_by = ? AND status = 'pending'", [$id, $me['id']]);
    $people = rows('SELECT id, name, department FROM users WHERE is_active = 1 AND password_hash IS NOT NULL AND id <> ? ORDER BY name', [$me['id']]);
    $locations = rows('SELECT name FROM locations ORDER BY is_registry DESC, name');
    view('files/show', compact('file', 'movements', 'requests', 'volumes', 'watching', 'myRequest', 'people', 'locations') + ['title' => file_label($file)]);
}

function files_create(): void
{
    $locations = rows('SELECT name FROM locations ORDER BY is_registry DESC, name');
    $advocates = rows('SELECT id, name FROM users WHERE is_active = 1 ORDER BY name');
    view('files/form', ['title' => 'Open file record', 'file' => null, 'locations' => $locations, 'advocates' => $advocates]);
}

function files_edit(int $id): void
{
    $file = find_file($id);
    $locations = rows('SELECT name FROM locations ORDER BY is_registry DESC, name');
    $advocates = rows('SELECT id, name FROM users WHERE is_active = 1 ORDER BY name');
    view('files/form', ['title' => 'Edit ' . file_label($file), 'file' => $file, 'locations' => $locations, 'advocates' => $advocates]);
}

function files_payload(): array
{
    $advocateId = (int) input('advocate_id', 0) ?: null;
    $advocateName = $advocateId ? (string) val('SELECT name FROM users WHERE id = ?', [$advocateId]) : (string) input('advocate_name', '');
    $status = (string) input('status', 'open');
    return [
        'file_no'         => mb_substr((string) input('file_no', ''), 0, 80),
        'file_no_norm'    => norm_file_no((string) input('file_no', '')),
        'volume'          => max(1, (int) input('volume', 1)),
        'title'           => mb_substr((string) input('title', ''), 0, 255),
        'client_name'     => mb_substr((string) input('client_name', ''), 0, 255) ?: null,
        'practice_area'   => (string) input('practice_area', '') ?: null,
        'advocate_id'     => $advocateId,
        'advocate_name'   => $advocateName ?: null,
        'authorizing_name'=> mb_substr((string) input('authorizing_name', ''), 0, 120) ?: null,
        'status'          => in_array($status, FILE_STATUSES, true) ? $status : 'open',
        'home_location'   => (string) input('home_location', '') ?: null,
        'is_confidential' => input('is_confidential') ? 1 : 0,
        'wakili_ref'      => (string) input('wakili_ref', '') ?: null,
        'opened_on'       => (string) input('opened_on', '') ?: null,
        'notes'           => (string) input('notes', '') ?: null,
    ];
}

function files_validate(array $d, ?int $ignoreId = null): ?string
{
    if ($d['file_no'] === '' || $d['title'] === '') return 'File number and matter title are required.';
    $dupe = val('SELECT id FROM files WHERE file_no = ? AND volume = ? AND id <> ?', [$d['file_no'], $d['volume'], $ignoreId ?? 0]);
    if ($dupe) return 'File ' . $d['file_no'] . ' volume ' . $d['volume'] . ' already exists.';
    return null;
}

function files_store(): void
{
    $d = files_payload();
    if ($err = files_validate($d)) {
        keep_old();
        flash('error', $err);
        redirect('files/new');
    }
    $d += ['qr_token' => new_qr_token(), 'created_by' => current_user()['id'], 'current_location' => $d['home_location'] ?: registry_name(), 'updated_at' => date('Y-m-d H:i:s')];
    $id = insert('files', $d);
    insert('file_movements', ['file_id' => $id, 'action' => 'created', 'location' => $d['current_location'], 'by_user_id' => current_user()['id'], 'method' => 'manual', 'ip' => client_ip()]);
    audit('file.create', 'file', $id, ['file_no' => $d['file_no']]);
    clear_old();
    flash('success', 'File record opened. Print its QR label next.');
    redirect('files/' . $id);
}

function files_update(int $id): void
{
    $file = find_file($id);
    $d = files_payload();
    if ($err = files_validate($d, $id)) {
        keep_old();
        flash('error', $err);
        redirect("files/$id/edit");
    }
    $d['updated_at'] = date('Y-m-d H:i:s');
    if ($d['status'] !== $file['status'] && !can('files.status')) $d['status'] = $file['status'];
    update('files', $d, 'id = ?', [$id]);
    audit('file.update', 'file', $id, array_diff_assoc(array_map('strval', $d), array_map('strval', array_intersect_key($file, $d))));
    clear_old();
    flash('success', 'File details saved.');
    redirect('files/' . $id);
}

function files_delete(int $id): void
{
    $file = find_file($id);
    q('DELETE FROM files WHERE id = ?', [$id]);
    audit('file.delete', 'file', $id, ['file_no' => $file['file_no'], 'title' => $file['title']]);
    flash('success', file_label($file) . ' deleted.');
    redirect('files');
}

function custody_respond(array $file, string $msg, ?int $movementId = null): never
{
    // Any custody change made from a button can be undone for a few minutes, like a scan.
    if ($movementId) scan_remember($movementId, (int) $file['id']);
    if (wants_json()) {
        $fresh = find_file((int) $file['id']);
        json_out(['ok' => true, 'message' => $msg, 'movement_id' => $movementId, 'where' => where_is($fresh)]);
    }
    flash('success', $msg);
    redirect('files/' . $file['id']);
}

function custody_fail(string $msg, int $fileId): never
{
    if (wants_json()) json_out(['ok' => false, 'error' => $msg], 403);
    flash('error', $msg);
    redirect('files/' . $fileId);
}

function files_take(int $id): void
{
    $file = find_file($id);
    if ($err = custody_denied($file, 'take')) custody_fail($err, $id);
    // Physically taking a missing file means it has been found.
    $wasMissing = (bool) $file['missing_since'];
    if ($wasMissing) missing_clear($file, 'manual');
    if ((int) $file['current_holder_id'] === (int) current_user()['id']) custody_respond($file, $wasMissing ? 'Marked as found. It is with you.' : 'You already hold this file.');
    $mid = custody_move($file, (int) current_user()['id'], 'take', 'manual', (string) input('note', ''));
    custody_respond($file, file_label($file) . ($wasMissing ? ' marked as found and is now with you.' : ' is now with you.'), $mid);
}

function files_transfer(int $id): void
{
    $file = find_file($id);
    if ($err = custody_denied($file, 'transfer')) custody_fail($err, $id);
    $to = (int) input('to_user_id', 0);
    $target = row('SELECT id, name FROM users WHERE id = ? AND is_active = 1 AND password_hash IS NOT NULL', [$to]);
    if (!$target) custody_fail('Choose who is receiving the file.', $id);
    $mid = custody_move($file, $to, 'transfer', 'manual', (string) input('note', ''));
    custody_respond($file, file_label($file) . ' handed to ' . $target['name'] . '.', $mid);
}

function files_return(int $id): void
{
    $file = find_file($id);
    if ($err = custody_denied($file, 'return')) custody_fail($err, $id);
    $loc = (string) input('location', '');
    if ($loc !== '' && !val('SELECT 1 FROM locations WHERE name = ?', [$loc])) $loc = '';
    $mid = custody_move($file, null, 'return', 'manual', (string) input('note', ''), $loc ?: null);
    custody_respond($file, file_label($file) . ' checked in to ' . ($loc ?: ($file['home_location'] ?: registry_name())) . '.', $mid);
}

function files_status(int $id): void
{
    $file = find_file($id);
    $status = (string) input('status', '');
    if (!in_array($status, FILE_STATUSES, true)) custody_fail('Unknown status.', $id);
    update('files', ['status' => $status, 'closed_on' => in_array($status, ['closed', 'archived'], true) ? date('Y-m-d') : null, 'updated_at' => date('Y-m-d H:i:s')], 'id = ?', [$id]);
    insert('file_movements', ['file_id' => $id, 'action' => 'status', 'by_user_id' => current_user()['id'], 'note' => 'Status changed to ' . $status, 'method' => 'manual', 'ip' => client_ip()]);
    audit('file.status', 'file', $id, ['from' => $file['status'], 'to' => $status]);
    flash('success', 'Status changed to ' . $status . '.');
    redirect('files/' . $id);
}

function files_request(int $id): void
{
    $file = find_file($id);
    $me = current_user();
    if ((int) $file['current_holder_id'] === (int) $me['id']) custody_fail('You already hold this file.', $id);
    if (val("SELECT 1 FROM file_requests WHERE file_id = ? AND requested_by = ? AND status = 'pending'", [$id, $me['id']])) {
        custody_fail('You have already requested this file.', $id);
    }
    $needed = (string) input('needed_by', '');
    insert('file_requests', ['file_id' => $id, 'requested_by' => $me['id'], 'needed_by' => $needed ?: null, 'note' => mb_substr((string) input('note', ''), 0, 255) ?: null]);
    $body = $me['name'] . ' needs this file' . ($needed ? ' by ' . fmt_date($needed) : '') . '.';
    if ($file['current_holder_id']) {
        notify((int) $file['current_holder_id'], 'request', 'File requested: ' . file_label($file), $body, 'files/' . $id);
    } else {
        // In the registry: tell everyone who can issue files.
        foreach (rows("SELECT DISTINCT u.id FROM users u JOIN role_permissions rp ON rp.role_id = u.role_id JOIN permissions p ON p.id = rp.permission_id
                       WHERE u.is_active = 1 AND u.password_hash IS NOT NULL AND p.slug = 'requests.manage' AND u.id <> ?", [$me['id']]) as $u) {
            notify((int) $u['id'], 'request', 'Registry request: ' . file_label($file), $body, 'files/' . $id);
        }
    }
    audit('request.create', 'file', $id);
    custody_respond($file, 'Request sent. You will be notified when the file moves.');
}

function files_nudge(int $id): void
{
    $file = find_file($id);
    if (!$file['current_holder_id']) custody_fail('This file is not checked out.', $id);
    $key = 'nudge_' . $id;
    if (($_SESSION[$key] ?? 0) > time() - 3600) custody_fail('You nudged the holder within the last hour.', $id);
    $_SESSION[$key] = time();
    notify((int) $file['current_holder_id'], 'nudge', 'Reminder: ' . file_label($file), current_user()['name'] . ' is asking for this file back.', 'files/' . $id);
    custody_respond($file, 'Reminder sent to the holder.');
}

function files_watch(int $id): void
{
    find_file($id);
    $uid = current_user()['id'];
    if (val('SELECT 1 FROM file_watchers WHERE user_id = ? AND file_id = ?', [$uid, $id])) {
        q('DELETE FROM file_watchers WHERE user_id = ? AND file_id = ?', [$uid, $id]);
        $on = false;
    } else {
        insert('file_watchers', ['user_id' => $uid, 'file_id' => $id]);
        $on = true;
    }
    if (wants_json()) json_out(['ok' => true, 'watching' => $on]);
    flash('success', $on ? 'You will be notified whenever this file moves.' : 'Stopped watching this file.');
    redirect('files/' . $id);
}

function files_regenerate_qr(int $id): void
{
    $file = find_file($id);
    update('files', ['qr_token' => new_qr_token(), 'label_printed_at' => null], 'id = ?', [$id]);
    audit('file.qr_regenerated', 'file', $id);
    flash('success', 'New QR code issued. The old label no longer works; print a replacement.');
    redirect('files/' . $id);
}

function requests_index(): void
{
    $me = current_user();
    $all = can('requests.manage') && input('scope') !== 'mine';
    $list = rows("SELECT r.*, f.file_no, f.volume, f.title, f.current_holder_id, f.current_location, u.name AS requester, h.name AS holder
        FROM file_requests r JOIN files f ON f.id = r.file_id JOIN users u ON u.id = r.requested_by LEFT JOIN users h ON h.id = f.current_holder_id
        WHERE r.status = 'pending' " . ($all ? '' : 'AND (r.requested_by = ? OR f.current_holder_id = ?)') . '
        ORDER BY r.needed_by IS NULL, r.needed_by, r.created_at', $all ? [] : [$me['id'], $me['id']]);
    view('files/requests', ['title' => 'File requests', 'list' => $list, 'all' => $all]);
}

function requests_cancel(int $id): void
{
    $r = row('SELECT * FROM file_requests WHERE id = ?', [$id]);
    if (!$r || ((int) $r['requested_by'] !== (int) current_user()['id'] && !can('requests.manage'))) abort(404);
    update('file_requests', ['status' => 'cancelled', 'closed_at' => date('Y-m-d H:i:s')], 'id = ?', [$id]);
    flash('success', 'Request cancelled.');
    back('requests');
}

// ---------------------------------------------------------------------------
// Lost / missing files
// ---------------------------------------------------------------------------

/** People who should hear about a missing file: holder, responsible advocate, watchers, registry staff. */
function missing_audience(array $file): array
{
    $ids = [];
    if ($file['current_holder_id']) $ids[] = (int) $file['current_holder_id'];
    if (!empty($file['advocate_id'])) $ids[] = (int) $file['advocate_id'];
    foreach (rows('SELECT user_id FROM file_watchers WHERE file_id = ?', [$file['id']]) as $w) $ids[] = (int) $w['user_id'];
    foreach (rows("SELECT DISTINCT u.id FROM users u JOIN role_permissions rp ON rp.role_id = u.role_id JOIN permissions p ON p.id = rp.permission_id
                   WHERE u.is_active = 1 AND u.password_hash IS NOT NULL AND p.slug = 'requests.manage'") as $u) $ids[] = (int) $u['id'];
    return array_values(array_diff(array_unique($ids), [(int) current_user()['id']]));
}

function files_report_missing(int $id): void
{
    $file = find_file($id);
    if ($file['missing_since']) custody_fail('This file is already reported missing.', $id);
    $note = mb_substr((string) input('note', ''), 0, 255);
    $me = current_user();
    update('files', ['missing_since' => date('Y-m-d H:i:s'), 'missing_reported_by' => $me['id'], 'missing_note' => $note ?: null, 'updated_at' => date('Y-m-d H:i:s')], 'id = ?', [$id]);
    $w = where_is($file);
    insert('file_movements', ['file_id' => $id, 'action' => 'missing', 'from_user_id' => $file['current_holder_id'], 'location' => $file['current_holder_id'] ? null : $w['text'],
        'by_user_id' => $me['id'], 'method' => 'manual', 'note' => $note ?: null, 'ip' => client_ip()]);
    $last = $w['kind'] === 'person' ? 'last with ' . $w['text'] : 'last at ' . $w['text'];
    foreach (missing_audience($file) as $uid) {
        notify($uid, 'missing', file_label($file) . ' reported missing', $me['name'] . ' could not find it (' . $last . ').' . ($note ? ' “' . $note . '”' : ''), 'files/' . $id);
    }
    audit('file.missing', 'file', $id, ['note' => $note]);
    custody_respond($file, file_label($file) . ' reported missing. The registry, the advocate and watchers have been alerted.');
}

/** Clears the missing flag and logs who found it. Custody is set separately by the caller. */
function missing_clear(array $file, string $how): void
{
    $me = current_user();
    update('files', ['missing_since' => null, 'missing_reported_by' => null, 'missing_note' => null], 'id = ?', [$file['id']]);
    insert('file_movements', ['file_id' => $file['id'], 'action' => 'found', 'by_user_id' => $me['id'], 'method' => $how === 'qr' ? 'qr' : 'manual',
        'note' => $how === 'qr' ? 'Found by scanning its label' : null, 'ip' => client_ip()]);
    $reporter = (int) ($file['missing_reported_by'] ?? 0);
    $notify = array_unique(array_merge(missing_audience($file), $reporter ? [$reporter] : []));
    foreach ($notify as $uid) {
        if ($uid === (int) $me['id']) continue;
        notify($uid, 'found', file_label($file) . ' has been found', 'Found by ' . $me['name'] . '.', 'files/' . $file['id']);
    }
    audit('file.found', 'file', (int) $file['id'], ['how' => $how]);
}

function files_mark_found(int $id): void
{
    $file = find_file($id);
    if (!$file['missing_since']) custody_fail('This file is not reported missing.', $id);
    missing_clear($file, 'manual');
    $where = (string) input('found_with', 'me');
    if ($where === 'me' && can('custody.scan')) {
        $mid = custody_move($file, (int) current_user()['id'], 'take', 'manual', 'Taken when found');
        custody_respond($file, file_label($file) . ' marked as found and is now with you.', $mid);
    }
    $loc = val('SELECT name FROM locations WHERE name = ?', [$where]) ?: registry_name();
    $mid = custody_move($file, null, 'return', 'manual', 'Returned when found', (string) $loc);
    custody_respond($file, file_label($file) . ' marked as found and checked in to ' . $loc . '.', $mid);
}
