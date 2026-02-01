<?php
// tests/test_avatar.php - integration test for save_avatar
define('TESTING', true);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$failed = 0;
function ok($cond, $name) { global $failed; if ($cond) { echo "PASS: $name\n"; } else { echo "FAIL: $name\n"; $failed++; } }

// Create temp user
$role = $pdo->prepare("SELECT id FROM roles WHERE name = 'Employee' LIMIT 1"); $role->execute(); $roleId = $role->fetchColumn() ?: 3;
$email = 'test_avatar_' . time() . '@example.test';
$pw = password_hash('secret', PASSWORD_DEFAULT);
$pdo->prepare("INSERT INTO users (full_name, email, password_hash, role_id) VALUES (?, ?, ?, ?)")->execute(['Test Avatar', $email, $pw, $roleId]);
$userId = $pdo->lastInsertId();
$pdo->prepare("INSERT INTO profiles (user_id) VALUES (?)")->execute([$userId]);

// Prepare a small PNG image (1x1 transparent)
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR4nGNgYAAAAAMAASsJTYQAAAAASUVORK5CYII=');
$tmp = sys_get_temp_dir() . '/php_test_avatar_' . time() . '.png';
file_put_contents($tmp, $png);
$file = ['name' => 'avatar.png', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => filesize($tmp)];

$err = null;
$res = save_avatar($file, $userId, $err);
ok($res !== false, 'save_avatar returns filename (' . ($err ?? '') . ')');
if ($res !== false) {
    $path = __DIR__ . '/../uploads/avatar/' . $res;
    ok(file_exists($path), 'avatar file exists');
    $stmt = $pdo->prepare("SELECT avatar FROM profiles WHERE user_id = ?"); $stmt->execute([$userId]); $dbval = $stmt->fetchColumn();
    ok($dbval === $res, 'DB avatar updated');
    // cleanup
    @unlink($path);
}

// Cleanup DB
$pdo->prepare("DELETE FROM profiles WHERE user_id = ?")->execute([$userId]);
$pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$userId]);
@unlink($tmp);

if ($failed === 0) { echo "ALL TESTS PASSED\n"; exit(0);} else { echo "FAILED: $failed\n"; exit(1);}