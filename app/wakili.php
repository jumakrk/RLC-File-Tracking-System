<?php
declare(strict_types=1);

/**
 * Wakili CMS integration.
 *
 * Wakili has no public API or webhooks for this account, so there are two routes in:
 *  1. Import: upload a CSV or XLSX of the file list (any column order; headers are auto-mapped).
 *  2. Sync: a cron job signs in to Wakili with a dedicated read-only account and reads the
 *     "Manage Files" list (files/manage_files.php, 50 rows a page). It only ever issues GET
 *     requests for the list after login. It never submits Wakili's action forms.
 *
 * Both routes upsert into `files` by Wakili file id, then by file number. They update matter
 * details only; custody (who holds the file, where it sits) is owned by this system.
 */

const WAKILI_HEADER_MAP = [
    'file_no'         => ['file no', 'file number', 'fileno', 'file ref', 'our ref', 'reference'],
    'client_name'     => ['client', 'client name'],
    'title'           => ['file name', 'filename', 'matter', 'matter name', 'description', 'title'],
    'opened_on'       => ['date opened', 'dateopened', 'opened', 'open date'],
    'advocate_name'   => ['responsible advocate', 'responsibleadvocate', 'advocate', 'responsible lawyer'],
    'assisting_name'  => ['assisting associate', 'assistingassociate', 'associate'],
    'authorizing_name'=> ['authorizing lawyer', 'authorising lawyer', 'authorizinglawyer', 'approval partner', 'approving partner', 'authorizing partner'],
    'latest_progress' => ['most recent progress', 'mostrecentprogress', 'progress'],
    'closed_on'       => ['date closed', 'dateclosed', 'closed'],
    'wakili_status'   => ['status', 'file status'],
    'practice_area'   => ['law type', 'file type', 'practice area', 'department', 'category'],
    'wakili_ref'      => ['file id', 'wakili id', 'id'],
    'home_location'   => ['box no', 'box', 'shelf', 'location', 'cabinet'],
];

function wakili_guess_field(string $header): ?string
{
    $h = mb_strtolower(trim(preg_replace('/\s+/', ' ', $header)));
    foreach (WAKILI_HEADER_MAP as $field => $names) {
        if (in_array($h, $names, true)) return $field;
    }
    return null;
}

function wakili_status_map(?string $raw): string
{
    $s = mb_strtolower(trim((string) $raw));
    if ($s === '') return 'open';
    if (str_contains($s, 'archiv')) return 'archived';
    if (str_contains($s, 'dormant')) return 'dormant';
    if ($s === 'closed' || $s === 'rejected') return 'closed';
    return 'open'; // Opened, In Progress, Pending Approval, Pending Closure, In Abeyance
}

function wakili_date(?string $v): ?string
{
    $v = trim((string) $v);
    if ($v === '') return null;
    if (is_numeric($v) && (float) $v > 20000 && (float) $v < 80000) { // Excel serial date
        return date('Y-m-d', (int) (((float) $v - 25569) * 86400));
    }
    foreach (['d-m-Y', 'd/m/Y', 'Y-m-d', 'd-m-y', 'd M Y', 'j F Y'] as $fmt) {
        $d = DateTime::createFromFormat('!' . $fmt, $v);
        if ($d && $d->format($fmt) === $v) return $d->format('Y-m-d');
    }
    $t = strtotime($v);
    return $t ? date('Y-m-d', $t) : null;
}

/** @return 'created'|'updated'|'skipped' */
function wakili_upsert(array $r, string $source): string
{
    $fileNo = trim((string) ($r['file_no'] ?? ''));
    if ($fileNo === '') return 'skipped';
    $clean = fn ($v, $len = 255) => ($v = trim(preg_replace('/\s+/u', ' ', (string) $v))) === '' ? null : mb_substr($v, 0, $len);

    $data = [
        'title'           => $clean($r['title'] ?? '') ?? $fileNo,
        'client_name'     => $clean($r['client_name'] ?? ''),
        'advocate_name'   => $clean($r['advocate_name'] ?? '', 120),
        'assisting_name'  => $clean($r['assisting_name'] ?? '', 120),
        'authorizing_name'=> $clean($r['authorizing_name'] ?? '', 120),
        'latest_progress' => isset($r['latest_progress']) ? (mb_substr(trim((string) $r['latest_progress']), 0, 2000) ?: null) : null,
        'opened_on'       => wakili_date($r['opened_on'] ?? null),
        'closed_on'       => wakili_date($r['closed_on'] ?? null),
        'wakili_status'   => $clean($r['wakili_status'] ?? '', 60),
        'status'          => wakili_status_map($r['wakili_status'] ?? null),
        'wakili_synced_at'=> date('Y-m-d H:i:s'),
    ];
    if (!empty($r['practice_area'])) $data['practice_area'] = $clean($r['practice_area'], 120);
    if (!empty($r['wakili_ref'])) $data['wakili_ref'] = $clean($r['wakili_ref'], 80);
    // Don't blank out fields Wakili didn't send.
    $data = array_filter($data, fn ($v) => $v !== null);

    if ($data['advocate_name'] ?? null) {
        $aid = val('SELECT id FROM users WHERE name = ? LIMIT 1', [$data['advocate_name']]);
        if ($aid) $data['advocate_id'] = (int) $aid;
    }

    $existing = null;
    if (!empty($data['wakili_ref'])) $existing = row('SELECT id FROM files WHERE wakili_ref = ? ORDER BY volume LIMIT 1', [$data['wakili_ref']]);
    $existing ??= row('SELECT id FROM files WHERE file_no = ? AND volume = 1', [$fileNo]);

    if ($existing) {
        $data['updated_at'] = date('Y-m-d H:i:s');
        update('files', $data, 'id = ?', [$existing['id']]);
        return 'updated';
    }
    $home = $clean($r['home_location'] ?? '', 120);
    $id = insert('files', $data + [
        'file_no'          => mb_substr($fileNo, 0, 80),
        'file_no_norm'     => norm_file_no($fileNo),
        'volume'           => 1,
        'qr_token'         => new_qr_token(),
        'home_location'    => $home,
        'current_location' => $home ?: registry_name(),
        'created_at'       => date('Y-m-d H:i:s'),
        'updated_at'       => date('Y-m-d H:i:s'),
    ]);
    insert('file_movements', ['file_id' => $id, 'action' => 'created', 'location' => $home ?: registry_name(), 'method' => 'system', 'note' => 'Imported from Wakili (' . $source . ')', 'ip' => client_ip()]);
    return 'created';
}

// ---------------------------------------------------------------------------
// File readers
// ---------------------------------------------------------------------------

/** @return array{0: string[], 1: array<int, string[]>} headers and rows */
function read_table_file(string $path, string $ext): array
{
    return strtolower($ext) === 'xlsx' ? read_xlsx($path) : read_csv($path);
}

function read_csv(string $path): array
{
    $fh = fopen($path, 'r');
    $first = fgets($fh) ?: '';
    $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
    $delim = substr_count($first, ';') > substr_count($first, ',') ? ';' : (substr_count($first, "\t") > substr_count($first, ',') ? "\t" : ',');
    $headers = str_getcsv(trim($first), $delim);
    $rows = [];
    while (($r = fgetcsv($fh, 0, $delim)) !== false) {
        if (count(array_filter($r, fn ($c) => trim((string) $c) !== '')) === 0) continue;
        $rows[] = $r;
    }
    fclose($fh);
    return [$headers, $rows];
}

/** Minimal XLSX reader (first sheet) using ZipArchive; no external libraries needed on cPanel. */
function read_xlsx(string $path): array
{
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) throw new RuntimeException('Could not open the Excel file.');
    $shared = [];
    if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
        $sx = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NONET);
        foreach ($sx->si as $si) {
            $t = '';
            if (isset($si->t)) $t = (string) $si->t;
            foreach ($si->r as $run) $t .= (string) $run->t;
            $shared[] = $t;
        }
    }
    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    if ($sheet === false) throw new RuntimeException('The Excel file has no first sheet.');
    $sx = simplexml_load_string($sheet, 'SimpleXMLElement', LIBXML_NONET);
    $out = [];
    foreach ($sx->sheetData->row as $row) {
        $cells = [];
        foreach ($row->c as $c) {
            $ref = (string) $c['r'];
            $col = 0;
            foreach (str_split(preg_replace('/\d/', '', $ref)) as $ch) $col = $col * 26 + (ord($ch) - 64);
            $type = (string) $c['t'];
            $v = $type === 's' ? ($shared[(int) $c->v] ?? '') : ($type === 'inlineStr' ? (string) $c->is->t : (string) $c->v);
            $cells[$col - 1] = $v;
        }
        if (!$cells) continue;
        $max = max(array_keys($cells));
        $line = [];
        for ($i = 0; $i <= $max; $i++) $line[] = $cells[$i] ?? '';
        $out[] = $line;
    }
    $headers = array_shift($out) ?? [];
    return [$headers, $out];
}

// ---------------------------------------------------------------------------
// Live sync (cron)
// ---------------------------------------------------------------------------

function wakili_http(string $url, ?array $post, string $jar): string
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 5,
        CURLOPT_COOKIEJAR      => $jar,
        CURLOPT_COOKIEFILE     => $jar,
        CURLOPT_TIMEOUT        => 60,
        CURLOPT_USERAGENT      => 'RLC-FileTracker/1.0 (read-only sync)',
    ]);
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $body = curl_exec($ch);
    $err = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($body === false || $code >= 400) throw new RuntimeException("Wakili request failed ($code) $err");
    return (string) $body;
}

/** Parses table#File_List from a Wakili Manage Files page. */
function wakili_parse_list(string $html): array
{
    // Wakili prints each row's hidden file_idN / file_noN inputs AFTER the </tr>, so map them by index first.
    $ids = [];
    if (preg_match_all('/name="file_id(\d+)"\s+value="(\d+)"/', $html, $m1, PREG_SET_ORDER)
        && preg_match_all('/name="file_no(\d+)"\s+value="([^"]*)"/', $html, $m2, PREG_SET_ORDER)) {
        $byIndex = [];
        foreach ($m1 as $m) $byIndex[$m[1]] = $m[2];
        foreach ($m2 as $m) if (isset($byIndex[$m[1]])) $ids[html_entity_decode($m[2])] = $byIndex[$m[1]];
    }
    // Names are split with <br> ("Faith<br>Wangui"); keep them as spaces.
    $html = preg_replace('#<br\s*/?>#i', "\n", $html);

    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?>' . $html, LIBXML_NONET);
    libxml_clear_errors();
    $xp = new DOMXPath($doc);
    $table = $xp->query('//table[@id="File_List"]')->item(0);
    if (!$table) return [];

    $headers = [];
    $out = [];
    foreach ($xp->query('.//tr', $table) as $i => $tr) {
        $cells = [];
        foreach ($xp->query('./td|./th', $tr) as $td) $cells[] = $td;
        if ($i === 0) {
            foreach ($cells as $k => $td) $headers[$k] = wakili_guess_field(preg_replace('/\s+/', ' ', preg_replace('/(?<=[a-z])(?=[A-Z])/', ' ', trim($td->textContent))));
            continue;
        }
        if (count($cells) < 5) continue;
        $r = [];
        foreach ($cells as $k => $td) {
            $field = $headers[$k] ?? null;
            if (!$field) continue;
            if ($field === 'wakili_status') {
                $b = $xp->query('.//b', $td)->item(0);
                $r[$field] = trim($b ? $b->textContent : strtok($td->textContent, "\n"));
            } elseif ($field === 'latest_progress') {
                $r[$field] = trim(preg_replace("/\n{3,}/", "\n\n", preg_replace('/[ \t]+/', ' ', $td->textContent)));
            } else {
                $r[$field] = trim(preg_replace('/\s+/', ' ', $td->textContent));
            }
        }
        if (!empty($r['file_no'])) {
            if (isset($ids[$r['file_no']])) $r['wakili_ref'] = $ids[$r['file_no']];
            $out[] = $r;
        }
    }
    return $out;
}

function wakili_sync(?int $userId = null, ?callable $log = null): array
{
    $cfg = config('wakili', []);
    if (empty($cfg['username']) || empty($cfg['password'])) throw new RuntimeException('Wakili sync account is not configured in config.php.');
    $log ??= fn ($m) => null;
    $runId = insert('sync_runs', ['source' => 'wakili', 'started_at' => date('Y-m-d H:i:s'), 'user_id' => $userId]);
    $jar = ROOT . '/storage/wakili-cookies.txt';
    @unlink($jar);
    $base = rtrim($cfg['base_url'], '/');
    $tally = ['created' => 0, 'updated' => 0, 'skipped' => 0];
    try {
        wakili_http($base . $cfg['login_path'], [$cfg['user_field'] => $cfg['username'], $cfg['pass_field'] => $cfg['password'], 'login' => 'Login'], $jar);
        $seen = [];
        for ($page = 1; $page <= (int) ($cfg['max_pages'] ?? 80); $page++) {
            $html = wakili_http($base . $cfg['list_path'] . '?page=' . $page, null, $jar);
            if ($page === 1 && str_contains($html, 'loginde.php')) throw new RuntimeException('Wakili rejected the sync login. Check the credentials and that 2-factor authentication is off for that account.');
            $rows = wakili_parse_list($html);
            if (!$rows) break;
            $sig = md5(json_encode(array_column($rows, 'file_no')));
            if (isset($seen[$sig])) break; // Wakili returned the same page again: end of list
            $seen[$sig] = true;
            foreach ($rows as $r) $tally[wakili_upsert($r, 'sync')]++;
            $log("page $page: " . count($rows) . ' rows');
            usleep(800000); // be polite to Wakili
        }
        update('sync_runs', ['finished_at' => date('Y-m-d H:i:s'), 'status' => 'ok'] + $tally, 'id = ?', [$runId]);
        set_setting('wakili_last_sync', date('Y-m-d H:i:s'));
    } catch (Throwable $e) {
        update('sync_runs', ['finished_at' => date('Y-m-d H:i:s'), 'status' => 'failed', 'message' => mb_substr($e->getMessage(), 0, 1000)] + $tally, 'id = ?', [$runId]);
        @unlink($jar);
        throw $e;
    }
    @unlink($jar);
    return $tally;
}
