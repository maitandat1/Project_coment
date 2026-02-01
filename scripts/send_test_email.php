<?php
// scripts/send_test_email.php
// Usage (CLI):
// php scripts/send_test_email.php --to=you@example.com --subject="Test" --body="Hello" --smtp_host=smtp.example.com --smtp_user=user --smtp_pass=pass --smtp_port=587

$options = getopt('', ['to::','subject::','body::','smtp_host::','smtp_user::','smtp_pass::','smtp_port::']);
$to = $options['to'] ?? getenv('ALERT_EMAIL');
$subject = $options['subject'] ?? 'Test email from Project coment';
$body = $options['body'] ?? 'This is a test email sent by scripts/send_test_email.php';

if (isset($options['smtp_host'])) putenv('SMTP_HOST=' . $options['smtp_host']);
if (isset($options['smtp_port'])) putenv('SMTP_PORT=' . $options['smtp_port']);
if (isset($options['smtp_user'])) putenv('SMTP_USER=' . $options['smtp_user']);
if (isset($options['smtp_pass'])) putenv('SMTP_PASS=' . $options['smtp_pass']);
if ($to) putenv('ALERT_EMAIL=' . $to);

if (!$to) {
    fwrite(STDERR, "Error: destination email not set. Use --to or set ALERT_EMAIL env.\n");
    exit(2);
}

require_once __DIR__ . '/../includes/helpers.php';

// Call notify_alerts which will prefer PHPMailer if available
notify_alerts($subject, $body);

// Show recent log lines for feedback
$log = __DIR__ . '/../logs/app.log';
if (file_exists($log)) {
    $tail = shell_exec("powershell -NoProfile -Command \"Get-Content -Path '$log' -Tail 20 -Raw\"");
    echo "--- Last log entries ---\n" . ($tail ?: file_get_contents($log));
} else {
    echo "No log file found; check your configuration.\n";
}
