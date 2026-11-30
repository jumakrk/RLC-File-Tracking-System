<?php
declare(strict_types=1);

// [method, pattern, handler, guard]
// guard: 'guest' (no login), 'auth' (any signed-in user), or a permission slug.
return [
    ['GET',  '',                         'dashboard',            'auth'],
    ['GET',  'login',                    'login_form',           'guest'],
    ['POST', 'login',                    'login_post',           'guest'],
    ['POST', 'logout',                   'logout_post',          'auth'],
    ['GET',  'forgot-password',          'forgot_form',          'guest'],
    ['POST', 'forgot-password',          'forgot_post',          'guest'],
    ['GET',  'password/{key}',           'password_form',        'public'],
    ['POST', 'password/{key}',           'password_post',        'public'],
    ['GET',  'dev/outbox',               'outbox_index',         'public'],
    ['GET',  'setup',                    'setup_form',           'guest'],
    ['POST', 'setup',                    'setup_post',           'guest'],

    // QR labels encode /s/{token}. Signed in: custody moves to you immediately.
    ['GET',  's/{token}',                'scan_token',           'auth'],
    ['GET',  'scan',                     'scanner_page',         'custody.scan'],
    ['POST', 'api/scan',                 'api_scan',             'auth'],
    ['POST', 'scan/undo',                'scan_undo',            'auth'],

    ['GET',  'files',                    'files_index',          'files.view'],
    ['GET',  'files/new',                'files_create',         'files.create'],
    ['POST', 'files',                    'files_store',          'files.create'],
    ['GET',  'files/{id}',               'files_show',           'files.view'],
    ['GET',  'files/{id}/edit',          'files_edit',           'files.edit'],
    ['POST', 'files/{id}',               'files_update',         'files.edit'],
    ['POST', 'files/{id}/delete',        'files_delete',         'files.delete'],
    ['POST', 'files/{id}/take',          'files_take',           'custody.scan'],
    ['POST', 'files/{id}/transfer',      'files_transfer',       'custody.transfer'],
    ['POST', 'files/{id}/return',        'files_return',         'custody.return'],
    ['POST', 'files/{id}/status',        'files_status',         'files.status'],
    ['POST', 'files/{id}/request',       'files_request',        'requests.create'],
    ['POST', 'files/{id}/watch',         'files_watch',          'files.view'],
    ['POST', 'files/{id}/regenerate-qr', 'files_regenerate_qr',  'labels.print'],
    ['POST', 'files/{id}/nudge',         'files_nudge',          'requests.create'],
    ['POST', 'files/{id}/missing',       'files_report_missing', 'files.missing'],
    ['POST', 'files/{id}/found',         'files_mark_found',     'files.missing'],

    ['GET',  'my-files',                 'my_files',             'auth'],
    ['GET',  'requests',                 'requests_index',       'requests.create'],
    ['POST', 'requests/{id}/cancel',     'requests_cancel',      'requests.create'],

    ['GET',  'labels',                   'labels_index',         'labels.print'],
    ['GET',  'labels/print',             'labels_print',         'labels.print'],

    ['GET',  'people',                   'people_index',         'users.view'],
    ['GET',  'users/new',                'users_create',         'users.manage'],
    ['POST', 'users',                    'users_store',          'users.manage'],
    ['GET',  'users/{id}/edit',          'users_edit',           'users.manage'],
    ['POST', 'users/{id}',               'users_update',         'users.manage'],
    ['POST', 'users/{id}/invite',        'users_resend_invite',  'users.manage'],
    ['POST', 'users/{id}/cancel-invite', 'users_cancel_invite',  'users.manage'],
    ['POST', 'users/{id}/send-reset',    'users_send_reset',     'users.manage'],
    ['GET',  'profile',                  'profile',              'auth'],
    ['POST', 'profile',                  'profile_update',       'auth'],
    ['POST', 'profile/theme',            'profile_theme',        'auth'],

    ['GET',  'roles',                    'roles_index',          'super_admin'],
    ['POST', 'roles',                    'roles_update',         'super_admin'],

    ['GET',  'reports',                  'reports_index',        'reports.view'],
    ['GET',  'reports/export',           'reports_export',       'reports.view'],
    ['GET',  'audit',                    'audit_index',          'audit.view'],

    ['GET',  'import',                   'import_index',         'import.run'],
    ['POST', 'import/upload',            'import_upload',        'import.run'],
    ['POST', 'import/run',               'import_run',           'import.run'],
    ['POST', 'sync/run',                 'sync_run',             'sync.manage'],

    ['GET',  'settings',                 'settings_index',       'settings.manage'],
    ['POST', 'settings',                 'settings_update',      'settings.manage'],
    ['POST', 'settings/test-email',      'settings_test_email',  'settings.manage'],

    ['GET',  'api/search',               'api_search',           'files.view'],
    ['GET',  'api/notifications',        'api_notifications',    'auth'],
    ['POST', 'api/notifications/read',   'api_notifications_read', 'auth'],
    ['GET',  'api/users',                'api_users',            'auth'],
];
