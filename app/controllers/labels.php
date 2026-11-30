<?php
declare(strict_types=1);

function labels_index(): void
{
    $f = files_filters();
    $onlyNew = input('unprinted') === '1';
    $qq = files_query($f);
    $where = $qq['where'] . ($onlyNew ? ' AND f.label_printed_at IS NULL' : '');
    $total = (int) val("SELECT COUNT(*) FROM files f WHERE $where", $qq['params']);
    $pg = paginate($total, 50, (int) input('page', 1));
    $files = rows("SELECT f.id, f.file_no, f.volume, f.title, f.client_name, f.label_printed_at, f.status FROM files f WHERE $where ORDER BY {$qq['order']} LIMIT 50 OFFSET {$pg['offset']}", $qq['params']);
    $unprinted = (int) val('SELECT COUNT(*) FROM files WHERE label_printed_at IS NULL');
    view('files/labels', ['title' => 'Print labels', 'files' => $files, 'pg' => $pg, 'f' => $f, 'onlyNew' => $onlyNew, 'unprinted' => $unprinted]);
}

function labels_print(): void
{
    $ids = array_values(array_filter(array_map('intval', explode(',', (string) input('ids', '')))));
    if (!$ids) {
        flash('error', 'Select at least one file.');
        redirect('labels');
    }
    $ids = array_slice($ids, 0, 400);
    $in = implode(',', array_fill(0, count($ids), '?'));
    $files = rows("SELECT f.* FROM files f WHERE f.id IN ($in) AND " . file_where_visible('f') . ' ORDER BY f.file_no, f.volume', $ids);
    q("UPDATE files SET label_printed_at = NOW() WHERE id IN ($in)", $ids);
    audit('labels.print', 'file', null, ['count' => count($files)]);
    $layout = (string) input('layout', 'a4'); // a4 (two Wakili-style labels per A4 page) or single (one per page)
    view('files/labels_print', ['files' => $files, 'layout' => in_array($layout, ['a4', 'single'], true) ? $layout : 'a4', 'skip' => $layout === 'single' ? 0 : max(0, min(1, (int) input('skip', 0)))], null);
}
