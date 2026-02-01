<?php
// tests/test_logging.php - tests for log_error and rotation
define('TESTING', true);
require_once __DIR__ . '/../includes/helpers.php';

$logdir = __DIR__ . '/../logs/'; if (!is_dir($logdir)) mkdir($logdir,0755,true);
$logfile = $logdir . 'app.log';
@unlink($logfile); // start fresh

log_error('test log entry');
ok(function_exists('file_exists') && file_exists($logfile), 'log file created');
$contents = file_get_contents($logfile);
ok(strpos($contents, 'test log entry') !== false, 'log contains message');

// force large file to trigger rotation
file_put_contents($logfile, str_repeat('A', 6 * 1024 * 1024));
log_error('rotate test');
$rotated = glob($logfile . '.*');
ok(count($rotated) > 0, 'log rotated when large');

function ok($c,$n){ if($c) echo "PASS: $n\n"; else { echo "FAIL: $n\n"; exit(1);} }

echo "done\n";