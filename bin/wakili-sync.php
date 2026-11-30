<?php
// cPanel cron (every 30 minutes, office hours):
//   */30 7-19 * * 1-6 /usr/local/bin/php /home/CPANELUSER/file-tracker/bin/wakili-sync.php >> /home/CPANELUSER/file-tracker/storage/logs/sync.log 2>&1
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';
require APP . '/wakili.php';

if (setting('wakili_sync_enabled') !== '1') {
    echo date('c') . " sync disabled in Settings\n";
    exit(0);
}
try {
    $t = wakili_sync(null, fn ($m) => print(date('c') . " $m\n"));
    echo date('c') . " done: {$t['created']} new, {$t['updated']} updated, {$t['skipped']} skipped\n";
} catch (Throwable $e) {
    echo date('c') . ' FAILED: ' . $e->getMessage() . "\n";
    exit(1);
}
