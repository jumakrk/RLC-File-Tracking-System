<?php
declare(strict_types=1);

function dashboard(): void
{
    require_perm('dashboard.view');
    $me = current_user();
    $vis = file_where_visible('f');

    $stats = row("SELECT
        COUNT(*) AS total,
        SUM(f.current_holder_id IS NULL) AS in_registry,
        SUM(f.current_holder_id IS NOT NULL) AS checked_out,
        SUM(f.current_holder_id IS NOT NULL AND f.due_back_at < NOW() AND f.missing_since IS NULL) AS overdue,
        SUM(f.missing_since IS NOT NULL) AS missing,
        SUM(f.status = 'open') AS active
        FROM files f WHERE $vis") ?: [];
    $stats['requests'] = (int) val("SELECT COUNT(*) FROM file_requests WHERE status = 'pending'");
    $stats['moves_today'] = (int) val('SELECT COUNT(*) FROM file_movements WHERE created_at >= CURDATE()');

    $myFiles = rows("SELECT f.*, (SELECT COUNT(*) FROM file_requests r WHERE r.file_id = f.id AND r.status = 'pending') AS waiting
        FROM files f WHERE f.current_holder_id = ? ORDER BY f.due_back_at ASC LIMIT 8", [$me['id']]);

    $waitingOnMe = rows("SELECT r.*, f.file_no, f.volume, f.title, u.name AS requester
        FROM file_requests r JOIN files f ON f.id = r.file_id JOIN users u ON u.id = r.requested_by
        WHERE r.status = 'pending' AND f.current_holder_id = ? ORDER BY r.created_at LIMIT 6", [$me['id']]);

    $myRequests = rows("SELECT r.*, f.file_no, f.volume, f.title, f.current_location, h.name AS holder
        FROM file_requests r JOIN files f ON f.id = r.file_id LEFT JOIN users h ON h.id = f.current_holder_id
        WHERE r.status = 'pending' AND r.requested_by = ? ORDER BY r.created_at DESC LIMIT 6", [$me['id']]);

    $recent = rows("SELECT m.*, f.file_no, f.volume, f.title, fu.name AS from_name, tu.name AS to_name, bu.name AS by_name
        FROM file_movements m JOIN files f ON f.id = m.file_id
        LEFT JOIN users fu ON fu.id = m.from_user_id LEFT JOIN users tu ON tu.id = m.to_user_id LEFT JOIN users bu ON bu.id = m.by_user_id
        WHERE $vis " . (can('movements.view_all') ? '' : ' AND (m.to_user_id = ' . (int) $me['id'] . ' OR m.from_user_id = ' . (int) $me['id'] . ')') . "
        ORDER BY m.id DESC LIMIT 10");

    $holders = rows("SELECT u.id, u.name, COUNT(*) AS n, SUM(f.due_back_at < NOW()) AS overdue
        FROM files f JOIN users u ON u.id = f.current_holder_id WHERE $vis GROUP BY u.id, u.name ORDER BY n DESC LIMIT 7");

    $activity = [];
    foreach (rows('SELECT DATE(created_at) d, COUNT(*) n FROM file_movements WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY DATE(created_at)') as $r) {
        $activity[$r['d']] = (int) $r['n'];
    }
    $series = [];
    for ($i = 13; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-$i day"));
        $series[] = ['d' => $d, 'n' => $activity[$d] ?? 0];
    }

    view('dashboard', compact('stats', 'myFiles', 'waitingOnMe', 'myRequests', 'recent', 'holders', 'series') + ['title' => 'Dashboard']);
}
