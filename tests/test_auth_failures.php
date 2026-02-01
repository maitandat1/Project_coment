<?php
// tests/test_auth_failures.php - test registration/login failure logging
define('TESTING', true);
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/db.php';

$log = __DIR__ . '/../logs/app.log'; if (!is_dir(dirname($log))) mkdir(dirname($log),0755,true);
@unlink($log);

$failed = 0; function ok($c,$n){ global $failed; if ($c) echo "PASS: $n\n"; else { echo "FAIL: $n\n"; $failed++; }}

// 1) Attempt invalid registration (bad email)
$_POST = ['full_name' => 'Bad', 'email' => 'not-an-email', 'password' => 'pwd', 'terms' => 'on'];
ob_start(); include __DIR__ . '/../auth/register.php'; ob_end_clean();
ok(strpos(file_get_contents($log), 'Registration failed for email=not-an-email') !== false, 'register failure logged (bad email)');

// 2) Attempt registration with short password
$_POST = ['full_name' => 'Short', 'email' => 'short@example.test', 'password' => '123', 'terms' => 'on'];
ob_start(); include __DIR__ . '/../auth/register.php'; ob_end_clean();
ok(strpos(file_get_contents($log), 'Registration failed for email=short@example.test') !== false, 'register failure logged (short password)');

// 3) Attempt login with wrong password
// Create a temporary user
$r = $pdo->prepare("SELECT id FROM roles WHERE name = 'Employee'"); $r->execute(); $rid = $r->fetchColumn() ?: 3;
$pdo->prepare("INSERT INTO users (full_name, email, password_hash, role_id) VALUES (?, ?, ?, ?)")->execute(['Auth Test', 'auth_fail@example.test', password_hash('goodpass', PASSWORD_DEFAULT), $rid]);
$uid = $pdo->lastInsertId(); $pdo->prepare("INSERT INTO profiles (user_id) VALUES (?)")->execute([$uid]);

// Ensure no prior lockouts for local test IP (prevents flakiness)
$pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ?")->execute(['127.0.0.1']);

$_POST = ['email' => 'auth_fail@example.test', 'password' => 'wrongpass'];
ob_start(); include __DIR__ . '/../auth/login.php'; ob_end_clean();
ok(strpos(file_get_contents($log), 'User login failed email=auth_fail@example.test') !== false, 'login failure logged');

// Cleanup
$pdo->prepare("DELETE FROM profiles WHERE user_id = ?")->execute([$uid]);
$pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$uid]);

if ($failed === 0) { echo "ALL AUTH FAILURE TESTS PASSED\n"; exit(0);} else { echo "FAILED: $failed\n"; exit(1);}