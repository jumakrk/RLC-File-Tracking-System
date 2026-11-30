<?php
declare(strict_types=1);

require_once APP . '/wakili.php';

function import_index(): void
{
    $pending = $_SESSION['import'] ?? null;
    $preview = null;
    if ($pending && is_file($pending['path'])) {
        [$headers, $rows] = read_table_file($pending['path'], $pending['ext']);
        $preview = ['headers' => $headers, 'rows' => array_slice($rows, 0, 6), 'count' => count($rows), 'guess' => array_map('wakili_guess_field', $headers), 'name' => $pending['name']];
    }
    view('admin/import', [
        'title'    => 'Import from Wakili',
        'preview'  => $preview,
        'fields'   => array_keys(WAKILI_HEADER_MAP),
        'runs'     => rows('SELECT s.*, u.name FROM sync_runs s LEFT JOIN users u ON u.id = s.user_id ORDER BY s.id DESC LIMIT 10'),
        'lastSync' => setting('wakili_last_sync'),
        'syncReady'=> !empty(config('wakili')['username']),
    ]);
}

function import_upload(): void
{
    $f = $_FILES['file'] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
        flash('error', 'Choose a CSV or Excel (.xlsx) file to upload.');
        redirect('import');
    }
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['csv', 'txt', 'xlsx'], true) || $f['size'] > 20 * 1024 * 1024) {
        flash('error', 'Upload a .csv or .xlsx file under 20 MB. Older .xls files: open in Excel and Save As .xlsx.');
        redirect('import');
    }
    $dest = ROOT . '/storage/imports/' . bin2hex(random_bytes(8)) . '.' . $ext;
    move_uploaded_file($f['tmp_name'], $dest);
    if (!empty($_SESSION['import']['path'])) @unlink($_SESSION['import']['path']);
    $_SESSION['import'] = ['path' => $dest, 'ext' => $ext, 'name' => $f['name']];
    redirect('import');
}

function import_run(): void
{
    $pending = $_SESSION['import'] ?? null;
    if (!$pending || !is_file($pending['path'])) {
        flash('error', 'Upload the file again.');
        redirect('import');
    }
    if (input('cancel')) {
        @unlink($pending['path']);
        unset($_SESSION['import']);
        redirect('import');
    }
    $map = array_filter((array) ($_POST['map'] ?? []), fn ($v) => $v !== '' && array_key_exists($v, WAKILI_HEADER_MAP));
    if (!in_array('file_no', $map, true)) {
        flash('error', 'Map one column to "file_no". It is how files are matched.');
        redirect('import');
    }
    @set_time_limit(300);
    [, $rows] = read_table_file($pending['path'], $pending['ext']);
    $runId = insert('sync_runs', ['source' => 'csv', 'started_at' => date('Y-m-d H:i:s'), 'user_id' => current_user()['id'], 'message' => $pending['name']]);
    $tally = ['created' => 0, 'updated' => 0, 'skipped' => 0];
    db()->beginTransaction();
    foreach ($rows as $line) {
        $r = [];
        foreach ($map as $col => $field) $r[$field] = $line[(int) $col] ?? '';
        $tally[wakili_upsert($r, 'import')]++;
    }
    db()->commit();
    update('sync_runs', ['finished_at' => date('Y-m-d H:i:s'), 'status' => 'ok'] + $tally, 'id = ?', [$runId]);
    audit('import.run', null, null, $tally + ['file' => $pending['name']]);
    @unlink($pending['path']);
    unset($_SESSION['import']);
    flash('success', "Import complete: {$tally['created']} new, {$tally['updated']} updated, {$tally['skipped']} skipped.");
    redirect('import');
}

function sync_run(): void
{
    @set_time_limit(600);
    try {
        $t = wakili_sync((int) current_user()['id']);
        audit('sync.run', null, null, $t);
        flash('success', "Wakili sync complete: {$t['created']} new, {$t['updated']} updated.");
    } catch (Throwable $e) {
        flash('error', 'Wakili sync failed: ' . $e->getMessage());
    }
    redirect('import');
}
