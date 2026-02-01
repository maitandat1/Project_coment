<?php
// tests/test_notifications.php - test notify_alerts logging behavior
define('TESTING', true);
require_once __DIR__ . '/../includes/helpers.php';

$log = __DIR__ . '/../logs/app.log'; if (!is_dir(dirname($log))) mkdir(dirname($log),0755,true);
@unlink($log);

// 1) No env configured -> should log a WARN about no config
notify_alerts('Test subject', 'Test body');
$contents = file_get_contents($log);
if (strpos($contents, 'no ALERT_EMAIL or WEBHOOK_URL configured') !== false) {
    echo "PASS: no config logged\n";
} else { echo "FAIL: expected no-config log\n"; exit(1); }

// 2) Set a dummy webhook (invalid port) and ensure webhook call is attempted and logged
putenv('WEBHOOK_URL=http://localhost:1/dummy');
notify_alerts('Test2', 'Body2');
$contents = file_get_contents($log);
if (strpos($contents, 'webhook response code=') !== false) {
    echo "PASS: webhook attempt logged\n"; exit(0);
}
echo "FAIL: webhook attempt not logged\n"; exit(1);