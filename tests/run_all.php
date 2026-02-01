<?php
// tests/run_all.php - run all test_*.php scripts and summarize
$tests = glob(__DIR__ . '/test_*.php');
$php = PHP_BINARY;
$results = [];
$reportLines = [];
foreach ($tests as $t) {
    $name = basename($t);
    echo "Running: " . $name . "\n";
    $cmd = escapeshellarg($php) . ' ' . escapeshellarg($t);
    $out = [];
    $ret = 0;
    exec($cmd, $out, $ret);
    echo implode("\n", $out) . "\n";
    $results[$name] = ['exit' => $ret, 'output' => $out];
    $status = ($ret === 0) ? 'PASS' : 'FAIL';
    $reportLines[] = "$name: $status";
    $reportLines = array_merge($reportLines, array_map(function($l){ return '  ' . $l; }, $out));
    $reportLines[] = str_repeat('-', 40);
}
file_put_contents(__DIR__ . '/report.txt', implode("\n", $reportLines));
echo "Report saved to tests/report.txt\n";

// If failures exist, notify via configured channels
$failed = array_filter($results, function($r){ return $r['exit'] !== 0; });
if (count($failed) > 0) {
    $subject = 'Test suite failures in Project coment';
    $body = file_get_contents(__DIR__ . '/report.txt');
    // append recent logs to body for context (if available)
    $logfile = __DIR__ . '/../logs/app.log';
    if (file_exists($logfile)) {
        $logs = file_get_contents($logfile);
        $body .= "\n\n--- Last logs ---\n" . substr($logs, -10000);
    }
    if (function_exists('notify_alerts')) {
        notify_alerts($subject, $body);
        echo "Alerts sent (if ALERT_EMAIL/WEBHOOK_URL configured)\n";
    } else {
        echo "notify_alerts not available\n";
    }
} else {
    echo "All tests passed — no alerts sent.\n";
}

$failed = array_filter($results, function($r){ return $r['exit'] !== 0; });
if (count($failed) === 0) {
    echo "ALL TESTS PASSED (" . count($results) . ")\n";
    exit(0);
}

echo "FAILED TESTS: \n";
foreach ($failed as $name => $r) {
    echo " - $name (exit={$r['exit']})\n";
}
exit(1);
