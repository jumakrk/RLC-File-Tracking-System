<?php
// Copy to config.php (the web installer does this for you) and fill in.
// config.php is git-ignored: it holds secrets.
return [
    'app_name'  => 'RLC File Tracker',
    // Full public URL of the app, no trailing slash. QR labels encode this, so set it
    // before printing labels, e.g. https://files.rlcadvocates.co.ke
    'url'       => 'https://files.rlcadvocates.co.ke',
    'timezone'  => 'Africa/Nairobi',
    'debug'     => false,

    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'cpaneluser_filetracker',
        'user' => 'cpaneluser_ft',
        'pass' => '',
    ],

    'session_lifetime_minutes' => 600, // a working day; scanning needs people to stay signed in
    'login_max_attempts'       => 6,   // per 15 minutes per email or IP

    // Wakili CMS sync (see README, "Wakili CMS"). Use a dedicated read-only Wakili account.
    'wakili' => [
        'base_url'   => 'https://rlc.wakilicms.com',
        'username'   => '',
        'password'   => '',
        // Confirmed from WakiliCMS 9.1.1 on 30 November 2026 (read-only inspection).
        'login_path' => '/loginde.php?location=',
        'list_path'  => '/files/manage_files.php',  // 50 rows per page, ?page=N
        'user_field' => 'username',
        'pass_field' => 'password',
        'max_pages'  => 80,
        // The sync account must NOT have 2-factor authentication enabled, or login will fail.
    ],
];
