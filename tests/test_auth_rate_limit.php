<?php
// tests/test_auth_rate_limit.php - simulate multiple failed logins to trigger lockout
define('TESTING', true);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$log = __DIR__ . '/../logs/app.log'; if (!is_dir(dirname($log))) mkdir(dirname($log),0755,true);
@unlink($log);

// Ensure a temp user exists
$r = $pdo->prepare("SELECT id FROM roles WHERE name = 'Employee'"); $r->execute(); $rid = $r->fetchColumn() ?: 3;
$email = 'ratelimit_' . time() . '@example.test';
$pdo->prepare("INSERT INTO users (full_name, email, password_hash, role_id) VALUES (?, ?, ?, ?)")->execute(['RateLimit Test', $email, password_hash('goodpass', PASSWORD_DEFAULT), $rid]);
$uid = $pdo->lastInsertId(); $pdo->prepare("INSERT INTO profiles (user_id) VALUES (?)")->execute([$uid]);

// Clear any prior attempts for this IP to avoid flakiness
$pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ?")->execute(['127.0.0.1']);
// Simulate 6 failed login attempts via including login.php with POST
for ($i=0;$i<6;$i++) {
    $_POST = ['email' => $email, 'password' => 'wrongpass'];
    $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
    ob_start(); include __DIR__ . '/../auth/login.php'; $out = ob_get_clean();
}
// Check logs for lockout
$contents = file_get_contents($log);
if (strpos($contents, 'User locked out') !== false) {
    echo "PASS: lockout logged\n"; exit(0);
}
echo "FAIL: lockout not logged\n"; exit(1);
