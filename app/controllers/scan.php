<?php
declare(strict_types=1);

/**
 * Phone camera opens https://.../s/{token}. The person is already signed in, so the file
 * moves to them at once and they see a confirmation with Undo. If they are signed out,
 * the router sends them to login and back here afterwards.
 */
function scan_token(string $token): void
{
    $file = row('SELECT f.*, u.name AS holder_name, u.desk_location AS holder_desk, u.extension AS holder_ext FROM files f LEFT JOIN users u ON u.id = f.current_holder_id WHERE f.qr_token = ?', [$token]);
    if (!$file) {
        view('scan_result', ['title' => 'Label not recognised', 'state' => 'unknown', 'file' => null, 'message' => 'This label is not linked to any file. It may have been replaced. Ask the registry to reprint it.']);
    }
    $result = scan_apply($file, 'take', 'qr');
    $fresh = row('SELECT f.*, u.name AS holder_name, u.desk_location AS holder_desk, u.extension AS holder_ext FROM files f LEFT JOIN users u ON u.id = f.current_holder_id WHERE f.id = ?', [$file['id']]);
    view('scan_result', ['title' => 'Scan', 'file' => $fresh] + $result);
}

/**
 * @return array{state:string,message:string,movement_id?:int,prev?:?string}
 */
function scan_apply(array $file, string $mode, string $method): array
{
    $me = current_user();
    $label = file_label($file);
    $prev = $file['current_holder_id'] ? ($file['holder_name'] ?? 'another person') : ($file['current_location'] ?: registry_name());

    if ($file['is_confidential'] && !can('files.view_confidential') && (int) $file['current_holder_id'] !== (int) $me['id']) {
        audit('scan.denied_confidential', 'file', (int) $file['id']);
        return ['state' => 'denied', 'message' => 'This is a confidential file. The registry has been notified of the scan attempt.'];
    }

    // Scanning the label of a missing file is proof it has been found.
    $wasMissing = !empty($file['missing_since']) && $mode !== 'lookup' && can('custody.scan');
    if ($wasMissing) {
        missing_clear($file, $method);
        $file['missing_since'] = null;
    }
    $found = $wasMissing ? ' It was reported missing and is now marked as found.' : '';

    if ($mode === 'return') {
        if ($err = custody_denied($file, 'return')) return ['state' => 'denied', 'message' => $err];
        if ($wasMissing && $file['current_holder_id'] === null) {
            $mid = custody_move($file, null, 'return', $method);
            return ['state' => 'returned', 'message' => "$label checked in to " . ($file['home_location'] ?: registry_name()) . '.' . $found, 'movement_id' => $mid, 'prev' => $prev];
        }
        if ($file['current_holder_id'] === null) return ['state' => 'noop', 'message' => "$label is already checked in at $prev."];
        $mid = custody_move($file, null, 'return', $method);
        scan_remember($mid, (int) $file['id']);
        return ['state' => 'returned', 'message' => "$label checked in to " . ($file['home_location'] ?: registry_name()) . '.' . $found, 'movement_id' => $mid, 'prev' => $prev];
    }

    if ($mode === 'lookup') {
        if (!empty($file['missing_since'])) return ['state' => 'lookup', 'message' => "$label is reported missing. Scan it in Take or Check-in mode to mark it found."];
        return ['state' => 'lookup', 'message' => "$label is " . ($file['current_holder_id'] ? "with $prev." : "at $prev.")];
    }

    // take
    if ($err = custody_denied($file, 'take')) return ['state' => 'denied', 'message' => $err];
    if ((int) $file['current_holder_id'] === (int) $me['id']) {
        return ['state' => $wasMissing ? 'found' : 'already', 'message' => ($wasMissing ? "$label was reported missing and is now marked as found. It is with you." : "You already hold $label.")];
    }
    $mid = custody_move($file, (int) $me['id'], 'scan_take', $method);
    scan_remember($mid, (int) $file['id']);
    return ['state' => $wasMissing ? 'found' : 'taken', 'message' => "$label is now in your custody." . $found, 'movement_id' => $mid, 'prev' => $prev];
}

function scan_remember(int $movementId, int $fileId): void
{
    $_SESSION['last_scan'] = ['movement_id' => $movementId, 'file_id' => $fileId, 'at' => time()];
}

function scanner_page(): void
{
    view('scanner', ['title' => 'Scan files']);
}

/** In-app scanner (camera or USB/Bluetooth barcode gun) posts here. */
function api_scan(): void
{
    $raw = (string) input('code', '');
    $mode = (string) input('mode', 'take');
    if (!in_array($mode, ['take', 'return', 'lookup'], true)) $mode = 'take';
    if (in_array($mode, ['return'], true) && !can('custody.desk_mode') && !can('custody.return')) {
        json_out(['ok' => false, 'error' => 'Your role cannot check files in.'], 403);
    }

    // Accept full label URLs (…/s/TOKEN), bare tokens, or a typed file number.
    $token = preg_match('#/s/([A-Za-z0-9_-]{16,40})#', $raw, $m) ? $m[1] : (preg_match('#^[A-Za-z0-9_-]{24}$#', $raw) ? $raw : null);
    if ($token) {
        $file = row('SELECT f.*, u.name AS holder_name FROM files f LEFT JOIN users u ON u.id = f.current_holder_id WHERE f.qr_token = ?', [$token]);
    } else {
        $file = row('SELECT f.*, u.name AS holder_name FROM files f LEFT JOIN users u ON u.id = f.current_holder_id WHERE f.file_no_norm = ? ORDER BY f.volume LIMIT 1', [norm_file_no($raw)]);
    }
    if (!$file) json_out(['ok' => false, 'error' => 'No file matches that label.'], 404);

    $res = scan_apply($file, $mode, $token ? 'qr' : 'manual');
    $fresh = row('SELECT f.*, u.name AS holder_name, u.desk_location AS holder_desk, u.extension AS holder_ext FROM files f LEFT JOIN users u ON u.id = f.current_holder_id WHERE f.id = ?', [$file['id']]);
    json_out([
        'ok'      => !in_array($res['state'], ['denied'], true),
        'state'   => $res['state'],
        'message' => $res['message'],
        'file'    => ['id' => (int) $fresh['id'], 'label' => file_label($fresh), 'title' => $fresh['title'], 'client' => $fresh['client_name'], 'url' => url('files/' . $fresh['id'])],
        'where'   => where_is($fresh),
        'undo'    => isset($res['movement_id']),
    ]);
}

/** Reverses the person's own last scan within the undo window. */
function scan_undo(): void
{
    $last = $_SESSION['last_scan'] ?? null;
    $window = (int) setting('undo_window_minutes', 5) * 60;
    if (!$last || $last['at'] < time() - $window) {
        if (wants_json()) json_out(['ok' => false, 'error' => 'Nothing to undo.'], 400);
        flash('error', 'Nothing to undo, or the undo window has passed.');
        redirect('');
    }
    $m = row('SELECT * FROM file_movements WHERE id = ?', [$last['movement_id']]);
    $file = row('SELECT * FROM files WHERE id = ?', [$last['file_id']]);
    $latest = (int) val('SELECT MAX(id) FROM file_movements WHERE file_id = ?', [$last['file_id']]);
    if (!$m || !$file || $latest !== (int) $m['id']) {
        unset($_SESSION['last_scan']);
        if (wants_json()) json_out(['ok' => false, 'error' => 'The file has moved again since; undo is no longer possible.'], 409);
        flash('error', 'The file has moved again since; undo is no longer possible.');
        redirect('files/' . $last['file_id']);
    }
    $prevHolder = $m['from_user_id'] !== null ? (int) $m['from_user_id'] : null;
    $prevLocation = null;
    if ($prevHolder === null) {
        $prevLocation = val('SELECT location FROM file_movements WHERE file_id = ? AND id < ? AND location IS NOT NULL ORDER BY id DESC LIMIT 1', [$file['id'], $m['id']]) ?: null;
    }
    custody_move($file, $prevHolder, 'undo', 'manual', 'Undid scan #' . $m['id'], $prevLocation);
    unset($_SESSION['last_scan']);
    if (wants_json()) json_out(['ok' => true, 'message' => 'Undone. ' . file_label($file) . ' is back where it was.']);
    flash('success', 'Undone. ' . file_label($file) . ' is back where it was.');
    redirect('files/' . $file['id']);
}
