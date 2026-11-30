<?php
declare(strict_types=1);

function reports_index(): void
{
    $overdue = rows('SELECT f.id, f.file_no, f.volume, f.title, f.due_back_at, f.checked_out_at, u.name AS holder, u.id AS holder_id
        FROM files f JOIN users u ON u.id = f.current_holder_id WHERE f.due_back_at < NOW() ORDER BY f.due_back_at LIMIT 200');
    $byHolder = rows('SELECT u.id, u.name, u.department, COUNT(*) n, SUM(f.due_back_at < NOW()) overdue, MIN(f.checked_out_at) oldest
        FROM files f JOIN users u ON u.id = f.current_holder_id GROUP BY u.id, u.name, u.department ORDER BY n DESC');
    $byStatus = rows('SELECT status, COUNT(*) n FROM files GROUP BY status ORDER BY n DESC');
    $byArea = rows("SELECT COALESCE(NULLIF(practice_area,''),'Unassigned') area, COUNT(*) n FROM files GROUP BY area ORDER BY n DESC LIMIT 12");
    $idle = rows("SELECT f.id, f.file_no, f.volume, f.title, f.updated_at FROM files f WHERE f.status = 'open'
        AND f.id NOT IN (SELECT file_id FROM file_movements WHERE created_at > DATE_SUB(NOW(), INTERVAL 180 DAY)) ORDER BY f.updated_at LIMIT 50");
    $noLabel = (int) val('SELECT COUNT(*) FROM files WHERE label_printed_at IS NULL');
    view('admin/reports', compact('overdue', 'byHolder', 'byStatus', 'byArea', 'idle', 'noLabel') + ['title' => 'Reports']);
}

function reports_export(): void
{
    $type = (string) input('type', 'files');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="rlc-' . preg_replace('/\W/', '', $type) . '-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // Excel-friendly UTF-8
    if ($type === 'movements') {
        fputcsv($out, ['Date', 'File No', 'Volume', 'Matter', 'Action', 'From', 'To', 'Location', 'By', 'Method', 'Note']);
        $st = q('SELECT m.created_at, f.file_no, f.volume, f.title, m.action, fu.name fn, tu.name tn, m.location, bu.name bn, m.method, m.note
            FROM file_movements m JOIN files f ON f.id = m.file_id LEFT JOIN users fu ON fu.id = m.from_user_id LEFT JOIN users tu ON tu.id = m.to_user_id LEFT JOIN users bu ON bu.id = m.by_user_id
            WHERE m.created_at >= ? ORDER BY m.id DESC', [date('Y-m-d', strtotime('-' . max(1, (int) input('days', 90)) . ' days'))]);
        while ($r = $st->fetch(PDO::FETCH_NUM)) fputcsv($out, $r);
    } else {
        fputcsv($out, ['File No', 'Volume', 'Matter', 'Client', 'Practice area', 'Advocate', 'Status', 'Where', 'Since', 'Due back', 'Wakili ref']);
        $f = files_filters();
        $qq = files_query($f);
        $st = q("SELECT f.file_no, f.volume, f.title, f.client_name, f.practice_area, f.advocate_name, f.status,
            COALESCE(u.name, f.current_location, f.home_location), f.checked_out_at, f.due_back_at, f.wakili_ref
            FROM files f LEFT JOIN users u ON u.id = f.current_holder_id WHERE {$qq['where']} ORDER BY {$qq['order']}", $qq['params']);
        while ($r = $st->fetch(PDO::FETCH_NUM)) fputcsv($out, $r);
    }
    audit('report.export', null, null, ['type' => $type]);
    exit;
}

function audit_index(): void
{
    $pg = paginate((int) val('SELECT COUNT(*) FROM audit_log'), 50, (int) input('page', 1));
    $logs = rows("SELECT a.*, u.name FROM audit_log a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 50 OFFSET {$pg['offset']}");
    view('admin/audit', ['title' => 'Audit log', 'logs' => $logs, 'pg' => $pg]);
}

function settings_index(): void
{
    view('admin/settings', [
        'title'     => 'Settings',
        'locations' => rows('SELECT * FROM locations ORDER BY is_registry DESC, name'),
        'runs'      => rows('SELECT * FROM sync_runs ORDER BY id DESC LIMIT 8'),
    ]);
}

function settings_update(): void
{
    set_setting('overdue_days', (string) max(1, min(90, (int) input('overdue_days', 7))));
    set_setting('undo_window_minutes', (string) max(1, min(60, (int) input('undo_window_minutes', 5))));
    set_setting('practice_areas', trim((string) input('practice_areas', '')));
    if (can('sync.manage')) set_setting('wakili_sync_enabled', input('wakili_sync_enabled') ? '1' : '0');

    $names = array_values(array_unique(array_filter(array_map('trim', explode("\n", (string) input('locations', ''))))));
    if ($names) {
        $registry = trim((string) input('registry', $names[0]));
        foreach ($names as $n) q('INSERT IGNORE INTO locations (name) VALUES (?)', [mb_substr($n, 0, 120)]);
        $in = implode(',', array_fill(0, count($names), '?'));
        q("DELETE FROM locations WHERE name NOT IN ($in)", $names);
        q('UPDATE locations SET is_registry = (name = ?)', [in_array($registry, $names, true) ? $registry : $names[0]]);
    }
    audit('settings.update');
    flash('success', 'Settings saved.');
    redirect('settings');
}
