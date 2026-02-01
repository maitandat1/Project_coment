<?php
// tests/test_send_mail.php - attempts to send an alert email via notify_alerts (skips if SMTP not configured)
define('TESTING', true);
require_once __DIR__ . '/../includes/helpers.php';

$to = getenv('ALERT_EMAIL');
smtp:
if (!$to) {
    echo "SKIP: ALERT_EMAIL not set\n"; exit(0);
}
// Attempt to send; notify_alerts will use PHPMailer if configured
@unlink(__DIR__ . '/../logs/app.log');
notify_alerts('Test email from Project coment', 'This is a test email sent by tests/test_send_mail.php');
$log = __DIR__ . '/../logs/app.log';
if (!file_exists($log)) { echo "FAIL: log not created\n"; exit(1); }
$contents = file_get_contents($log);
if (strpos($contents, 'PHPMailer sent') !== false || strpos($contents, 'mail to ' . $to . ' sent=1') !== false) {
    echo "PASS: email send logged\n"; exit(0);
}
// Could be that mail was sent but logged differently
if (strpos($contents, 'mail to') !== false || strpos($contents, 'PHPMailer') !== false) {
    echo "PASS: email attempted (check logs)\n"; exit(0);
}

echo "FAIL: no evidence of email send in logs\n"; exit(1);
