<?php
// tests/test_helpers.php - simple tests for helpers
define('TESTING', true);
require_once __DIR__ . '/../includes/helpers.php';

$failed = 0;
function assert_eq($a, $b, $name) {
    global $failed;
    if ($a === $b) {
        echo "PASS: $name\n";
        return true;
    }
    echo "FAIL: $name - expected ('" . var_export($b, true) . "') got ('" . var_export($a, true) . "')\n";
    $failed++;
    return false;
}

// Test sanitize_filename
assert_eq(sanitize_filename('../etc/passwd'), '.._etc_passwd', 'sanitize_filename preserves dots and replaces slashes');

// Test max_upload_size
$ms = max_upload_size();
if (is_int($ms) && $ms > 0) echo "PASS: max_upload_size returns positive int ({$ms})\n"; else { echo "FAIL: max_upload_size\n"; $failed++; }

// Test flash
flash('t', 'v');
assert_eq(flash('t'), 'v', 'flash set/get');
assert_eq(flash('t'), null, 'flash cleared after get');

// Test save_uploaded_file success
$tmpdir = __DIR__ . '/tmp_uploads';
@mkdir($tmpdir, 0755, true);
$tf = sys_get_temp_dir() . '/php_test_tmp_' . time();
file_put_contents($tf, "hello world");
$file = ['name' => 'test.txt', 'tmp_name' => $tf, 'error' => UPLOAD_ERR_OK, 'size' => filesize($tf)];
$res = save_uploaded_file($file, $tmpdir, ['text/plain'], 1024, 't_');
if ($res['success']) {
    echo "PASS: save_uploaded_file success -> " . $res['filename'] . "\n";
    // cleanup
    @unlink($tmpdir . '/' . $res['filename']);
} else { echo "FAIL: save_uploaded_file should succeed: " . ($res['error'] ?? '') . "\n"; $failed++; }

// Test save_uploaded_file size fail
file_put_contents($tf, str_repeat('A', 2000));
$file['tmp_name'] = $tf; $file['size'] = filesize($tf);
$res2 = save_uploaded_file($file, $tmpdir, ['text/plain'], 10, 't_');
if (!$res2['success']) echo "PASS: save_uploaded_file respects max size\n"; else { echo "FAIL: save_uploaded_file should fail size\n"; $failed++; }

// Summary
if ($failed === 0) { echo "ALL TESTS PASSED\n"; exit(0); } else { echo "FAILED: {$failed}\n"; exit(1); }
