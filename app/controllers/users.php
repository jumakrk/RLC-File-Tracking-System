<?php
declare(strict_types=1);

function people_index(): void
{
    $q = (string) input('q', '');
    $params = [];
    $where = 'u.is_active = 1';
    if (can('users.manage') && input('show') === 'all') $where = '1=1';
    if ($q !== '') {
        $where .= ' AND (u.name LIKE ? OR u.email LIKE ? OR u.department LIKE ?)';
        $like = "%$q%";
        array_push($params, $like, $like, $like);
    }
    $people = rows("SELECT u.*, r.name AS role_name, r.slug AS role_slug,
        (SELECT COUNT(*) FROM files f WHERE f.current_holder_id = u.id) AS holding,
        (SELECT COUNT(*) FROM files f WHERE f.current_holder_id = u.id AND f.due_back_at < NOW()) AS overdue
        FROM users u JOIN roles r ON r.id = u.role_id WHERE $where ORDER BY r.rank_order, u.name", $params);
    view('users/index', ['title' => 'People', 'people' => $people, 'q' => $q]);
}

function users_create(): void
{
    view('users/form', ['title' => 'Add person', 'user' => null, 'roles' => roles_assignable()]);
}

function users_edit(int $id): void
{
    $user = row('SELECT * FROM users WHERE id = ?', [$id]) ?? abort(404);
    if ($user && !is_super_admin() && (int) val('SELECT rank_order FROM roles WHERE id = ?', [$user['role_id']]) === 1) {
        abort(403, 'Only the Super Admin can edit a Super Admin account.');
    }
    view('users/form', ['title' => 'Edit ' . $user['name'], 'user' => $user, 'roles' => roles_assignable()]);
}

/** Only the Super Admin chooses roles. Everyone else creates plain Users. */
function roles_assignable(): array
{
    return is_super_admin() ? rows('SELECT id, name, slug FROM roles ORDER BY rank_order') : [];
}

function user_payload(): array
{
    return [
        'name'          => mb_substr((string) input('name', ''), 0, 120),
        'email'         => mb_strtolower((string) input('email', '')),
        'phone'         => (string) input('phone', '') ?: null,
        'extension'     => (string) input('extension', '') ?: null,
        'department'    => (string) input('department', '') ?: null,
        'desk_location' => (string) input('desk_location', '') ?: null,
    ];
}

function users_store(): void
{
    $d = user_payload();
    if ($d['name'] === '' || !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
        keep_old();
        flash('error', 'Name and a valid email are required.');
        redirect('users/new');
    }
    if (val('SELECT 1 FROM users WHERE email = ?', [$d['email']])) {
        keep_old();
        flash('error', 'Someone already uses that email.');
        redirect('users/new');
    }
    $roleId = is_super_admin() && input('role_id') ? (int) input('role_id') : (int) val("SELECT id FROM roles WHERE slug = 'user'");
    $temp = (string) input('password', '');
    if ($temp === '') $temp = substr(strtr(base64_encode(random_bytes(9)), '+/', 'Xy'), 0, 12) . '7';
    if ($p = password_problem($temp)) {
        keep_old();
        flash('error', $p);
        redirect('users/new');
    }
    $id = insert('users', $d + ['role_id' => $roleId, 'password_hash' => password_hash($temp, PASSWORD_DEFAULT), 'must_change_pw' => 1]);
    audit('user.create', 'user', $id, ['email' => $d['email'], 'role_id' => $roleId]);
    clear_old();
    $_SESSION['temp_password'] = ['for' => $d['name'], 'pw' => $temp];
    flash('success', $d['name'] . ' added. Share the temporary password privately; they must change it on first sign-in.');
    redirect('people');
}

function users_update(int $id): void
{
    $user = row('SELECT u.*, r.slug AS role_slug FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?', [$id]) ?? abort(404);
    if ($user['role_slug'] === 'super_admin' && !is_super_admin()) abort(403, 'Only the Super Admin can edit a Super Admin account.');
    $d = user_payload();
    if ($d['name'] === '' || !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
        flash('error', 'Name and a valid email are required.');
        redirect("users/$id/edit");
    }
    if (val('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$d['email'], $id])) {
        flash('error', 'Someone else already uses that email.');
        redirect("users/$id/edit");
    }
    $isSelf = (int) current_user()['id'] === $id;
    $d['is_active'] = $isSelf ? 1 : (input('is_active') ? 1 : 0);

    if (is_super_admin() && input('role_id')) {
        $newRole = (int) input('role_id');
        if ($isSelf && $newRole !== (int) $user['role_id']) {
            $others = (int) val("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.slug = 'super_admin' AND u.is_active = 1 AND u.id <> ?", [$id]);
            if ($others === 0) {
                flash('error', 'You are the only Super Admin. Promote someone else before changing your own role.');
                redirect("users/$id/edit");
            }
        }
        if ($newRole !== (int) $user['role_id']) {
            audit('user.role_change', 'user', $id, ['from' => $user['role_id'], 'to' => $newRole]);
            notify($id, 'account', 'Your role has changed', 'You are now ' . val('SELECT name FROM roles WHERE id = ?', [$newRole]) . '.', 'profile');
        }
        $d['role_id'] = $newRole;
    }

    $pw = (string) input('password', '');
    if ($pw !== '') {
        if ($p = password_problem($pw)) {
            flash('error', $p);
            redirect("users/$id/edit");
        }
        $d['password_hash'] = password_hash($pw, PASSWORD_DEFAULT);
        $d['must_change_pw'] = 1;
        audit('user.password_reset', 'user', $id);
    }
    $d['updated_at'] = date('Y-m-d H:i:s');
    update('users', $d, 'id = ?', [$id]);
    if (!$d['is_active'] && $user['is_active']) {
        $held = (int) val('SELECT COUNT(*) FROM files WHERE current_holder_id = ?', [$id]);
        audit('user.deactivate', 'user', $id, ['files_held' => $held]);
        if ($held) flash('info', $user['name'] . " still holds $held file(s). Recover them and check them in.");
    }
    flash('success', 'Saved.');
    redirect('people');
}

function profile(): void
{
    $me = current_user();
    $stats = row('SELECT
        (SELECT COUNT(*) FROM files WHERE current_holder_id = ?) AS holding,
        (SELECT COUNT(*) FROM file_movements WHERE by_user_id = ? AND method = "qr") AS scans,
        (SELECT COUNT(*) FROM file_watchers WHERE user_id = ?) AS watching', [$me['id'], $me['id'], $me['id']]);
    $watched = rows('SELECT f.id, f.file_no, f.volume, f.title FROM file_watchers w JOIN files f ON f.id = w.file_id WHERE w.user_id = ? ORDER BY f.file_no', [$me['id']]);
    view('users/profile', ['title' => 'My profile', 'me' => $me, 'stats' => $stats, 'watched' => $watched]);
}

function profile_update(): void
{
    $me = current_user();
    $d = [
        'phone'         => (string) input('phone', '') ?: null,
        'extension'     => (string) input('extension', '') ?: null,
        'desk_location' => (string) input('desk_location', '') ?: null,
        'updated_at'    => date('Y-m-d H:i:s'),
    ];
    $new = (string) ($_POST['new_password'] ?? '');
    if ($new !== '') {
        if (!password_verify((string) ($_POST['current_password'] ?? ''), $me['password_hash'])) {
            flash('error', 'Your current password is incorrect.');
            redirect('profile');
        }
        if ($p = password_problem($new)) {
            flash('error', $p);
            redirect('profile');
        }
        if ($new !== (string) ($_POST['confirm_password'] ?? '')) {
            flash('error', 'The new passwords do not match.');
            redirect('profile');
        }
        $d['password_hash'] = password_hash($new, PASSWORD_DEFAULT);
        $d['must_change_pw'] = 0;
        audit('user.password_change', 'user', (int) $me['id']);
    }
    update('users', $d, 'id = ?', [$me['id']]);
    flash('success', 'Profile saved.');
    redirect('profile');
}

function profile_theme(): void
{
    $t = (string) input('theme', 'system');
    if (!in_array($t, ['light', 'dark', 'system'], true)) $t = 'system';
    update('users', ['theme' => $t], 'id = ?', [current_user()['id']]);
    json_out(['ok' => true]);
}

function roles_index(): void
{
    $roles = rows('SELECT r.*, (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id AND u.is_active = 1) AS people FROM roles r ORDER BY rank_order');
    $perms = rows('SELECT * FROM permissions ORDER BY FIELD(group_name, "General","Files","Custody","Requests","Labels","Reports","People","Integration","System"), id');
    $grants = [];
    foreach (rows('SELECT role_id, permission_id FROM role_permissions') as $g) $grants[$g['role_id']][$g['permission_id']] = true;
    view('admin/roles', ['title' => 'Roles and permissions', 'roles' => $roles, 'perms' => $perms, 'grants' => $grants]);
}

function roles_update(): void
{
    $posted = $_POST['grant'] ?? [];
    $roles = rows("SELECT id, slug FROM roles WHERE slug <> 'super_admin'");
    $permIds = array_map('intval', array_column(rows('SELECT id FROM permissions'), 'id'));
    db()->beginTransaction();
    foreach ($roles as $r) {
        q('DELETE FROM role_permissions WHERE role_id = ?', [$r['id']]);
        foreach ((array) ($posted[$r['id']] ?? []) as $pid => $on) {
            if (in_array((int) $pid, $permIds, true)) insert('role_permissions', ['role_id' => $r['id'], 'permission_id' => (int) $pid]);
        }
    }
    db()->commit();
    audit('roles.update', 'role', null, ['grants' => $posted]);
    flash('success', 'Permissions saved. Changes apply on each person\'s next page load.');
    redirect('roles');
}
