<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
$log = __DIR__ . '/../logs/app.log'; @unlink($log);
// Create temp user
$r = $pdo->prepare("SELECT id FROM roles WHERE name = 'Employee'"); $r->execute(); $rid = $r->fetchColumn() ?: 3;
$pdo->prepare("INSERT INTO users (full_name, email, password_hash, role_id) VALUES (?, ?, ?, ?)")->execute(['Auth Debug', 'auth_fail_debug@example.test', password_hash('goodpass', PASSWORD_DEFAULT), $rid]);
$uid = $pdo->lastInsertId(); $pdo->prepare("INSERT INTO profiles (user_id) VALUES (?)")->execute([$uid]);

$_POST = ['email' => 'auth_fail_debug@example.test', 'password' => 'wrongpass'];
ob_start(); include __DIR__ . '/../auth/login.php'; ob_end_clean();

echo "Log contents:\n" . file_get_contents($log);
// cleanup
$pdo->prepare("DELETE FROM profiles WHERE user_id = ?")->execute([$uid]);
$pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$uid]);
?>