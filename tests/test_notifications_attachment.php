<?php
// tests/test_notifications_attachment.php - ensure zip attachment was created & logged when PHPMailer present
define('TESTING', true);
require_once __DIR__ . '/../includes/helpers.php';

$log = __DIR__ . '/../logs/app.log'; if (!is_dir(dirname($log))) mkdir(dirname($log),0755,true);
@unlink($log);

// Ensure stub autoload (we created vendor/autoload.php stub) is present
if (!file_exists(__DIR__ . '/../vendor/autoload.php')) { echo "SKIP: composer autoload missing\n"; exit(0); }

// Set ALERT_EMAIL so notify_alerts uses PHPMailer path
putenv('ALERT_EMAIL=devnull@example.test');
notify_alerts('Test attach', 'Body attach test');
$contents = file_get_contents($log);
if (strpos($contents, 'zip created at') !== false || strpos($contents, 'attached plain log at') !== false) {
    echo "PASS: attach creation logged\n"; exit(0);
}
echo "FAIL: attach creation not logged\n"; exit(1);
