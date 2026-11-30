<?php
// Local testing only: creates one demo user per role and fictional files with movements.
// Usage: php bin/seed-demo.php   (never run against production)
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__) . '/app/bootstrap.php';

$pw = password_hash('Demo12345!', PASSWORD_DEFAULT);
$people = [
    ['Super Admin Demo', 'superadmin@example.test', 'super_admin', 'Administration', '5th Floor, Reception wing', '100'],
    ['Admin Demo', 'admin@example.test', 'admin', 'Administration', '5th Floor, Room 2', '101'],
    ['Registrar Demo', 'registrar@example.test', 'registrar', 'Registry', '5th Floor, Registry', '110'],
    ['Secretary Demo', 'secretary@example.test', 'secretary', 'Litigation', '5th Floor, Room 6', '120'],
    ['Advocate One', 'advocate1@example.test', 'advocate', 'Litigation', '5th Floor, Room 7', '130'],
    ['Advocate Two', 'advocate2@example.test', 'advocate', 'Conveyancing', '5th Floor, Room 9', '131'],
    ['Advocate Three', 'advocate3@example.test', 'advocate', 'Corporate', '5th Floor, Room 11', '132'],
    ['Holding Over Demo', 'holdingover@example.test', 'holding_over', 'Litigation', '5th Floor, Room 12', '133'],
    ['Pupil Demo', 'pupil@example.test', 'pupil', 'Litigation', '5th Floor, Pupils room', '140'],
    ['Read Only Demo', 'readonly@example.test', 'read_only', 'Finance', '4th Floor, Accounts', '150'],
];
$ids = [];
foreach ($people as [$n, $e, $role, $dept, $desk, $ext]) {
    $rid = (int) val('SELECT id FROM roles WHERE slug = ?', [$role]);
    $id = (int) val('SELECT id FROM users WHERE email = ?', [$e]);
    if (!$id) $id = insert('users', ['name' => $n, 'email' => $e, 'role_id' => $rid, 'password_hash' => $pw, 'department' => $dept, 'desk_location' => $desk, 'extension' => $ext, 'email_verified_at' => date('Y-m-d H:i:s')]);
    $ids[$role === 'advocate' ? $n : $role] = $id;
}

$clients = ['Alpha Holdings Limited', 'Beta Manufacturing Limited', 'Gamma Bank PLC', 'Delta Hotels Limited', 'Epsilon Estate (Deceased)', 'Zeta Insurance Company', 'Eta Developers Limited', 'Theta Tech Limited'];
$matters = ['Nairobi HCCC No. %d of 2024 %s v Respondent', 'Sale of LR No. 209/%d', 'Facility Letter and Charge, KES %d,000,000.00', 'Employment claim ELRC No. %d of 2025', 'Succession Cause No. %d of 2023', 'Trademark application No. %d', 'Lease of Office Suite %d', 'Arbitration ref. %d/2025'];
$areas = practice_areas();
$statuses = ['open', 'open', 'open', 'open', 'dormant', 'closed', 'archived'];
$holders = array_values($ids);
$advocates = ['Advocate One', 'Advocate Two', 'Advocate Three'];

if ((int) val('SELECT COUNT(*) FROM files') < 10) {
    for ($i = 1; $i <= 60; $i++) {
        $c = $clients[$i % count($clients)];
        $no = sprintf('%d/%d/%s/%d/%s', 80 + ($i % 8), $i, ['FW', 'JK', 'MN', 'PA'][$i % 4], 2020 + ($i % 6), strtoupper(substr(md5((string) $i), 0, 4)));
        $id = insert('files', [
            'file_no' => $no, 'file_no_norm' => norm_file_no($no), 'volume' => 1,
            'title' => sprintf($matters[$i % count($matters)], 100 + $i * 7, explode(' ', $c)[0]),
            'client_name' => $c, 'practice_area' => $areas[$i % count($areas)], 'advocate_name' => $advocates[$i % 3],
            'advocate_id' => $ids[$advocates[$i % 3]], 'status' => $statuses[$i % count($statuses)],
            'home_location' => 'Main Registry', 'current_location' => 'Main Registry', 'qr_token' => new_qr_token(),
            'opened_on' => date('Y-m-d', strtotime("-$i weeks")), 'wakili_ref' => (string) (300 + $i),
            'wakili_status' => ['Opened', 'In Progress', 'In Abeyance'][$i % 3], 'created_at' => date('Y-m-d H:i:s', strtotime("-$i weeks")), 'updated_at' => date('Y-m-d H:i:s'),
            'is_confidential' => $i % 17 === 0 ? 1 : 0,
        ]);
        insert('file_movements', ['file_id' => $id, 'action' => 'created', 'location' => 'Main Registry', 'method' => 'system', 'created_at' => date('Y-m-d H:i:s', strtotime("-$i weeks"))]);
        if ($i % 3 !== 0) {
            $h = $holders[$i % count($holders)];
            $daysAgo = $i % 13;
            $at = date('Y-m-d H:i:s', strtotime("-$daysAgo days -" . ($i % 7) . ' hours'));
            q('UPDATE files SET current_holder_id = ?, current_location = NULL, checked_out_at = ?, due_back_at = DATE_ADD(?, INTERVAL 7 DAY) WHERE id = ?', [$h, $at, $at, $id]);
            insert('file_movements', ['file_id' => $id, 'action' => $i % 2 ? 'scan_take' : 'transfer', 'to_user_id' => $h, 'by_user_id' => $h, 'method' => $i % 2 ? 'qr' : 'manual', 'created_at' => $at]);
        }
    }
    // A couple of open requests
    $f = rows('SELECT id, current_holder_id FROM files WHERE current_holder_id IS NOT NULL LIMIT 3');
    foreach ($f as $k => $r) {
        $req = $holders[($k + 3) % count($holders)];
        if ($req !== (int) $r['current_holder_id']) insert('file_requests', ['file_id' => $r['id'], 'requested_by' => $req, 'needed_by' => date('Y-m-d', strtotime('+' . ($k + 1) . ' days')), 'note' => 'For hearing']);
    }
}
echo "Seeded. Sign in as superadmin@example.test / Demo12345! (other roles: admin@, registrar@, secretary@, advocate1@example.test)\n";
