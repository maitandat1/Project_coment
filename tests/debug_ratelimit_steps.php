<?php
// Debug: include login.php multiple times and report attempts after each
require_once __DIR__ . '/../includes/db.php';
$pdo->exec('CREATE TABLE IF NOT EXISTS login_attempts (ip_address VARCHAR(45) PRIMARY KEY, attempts INT DEFAULT 0, last_attempt_at TIMESTAMP NULL, locked_until TIMESTAMP NULL) ENGINE=InnoDB;');
$email = 'ratelimit_debug@example.test';
// ensure test user exists
$r = $pdo->prepare("SELECT id FROM roles WHERE name = 'Employee'"); $r->execute(); $rid = $r->fetchColumn() ?: 3;
$pdo->prepare("DELETE FROM users WHERE email = ?")->execute([$email]);
$pdo->prepare("INSERT INTO users (full_name, email, password_hash, role_id) VALUES (?, ?, ?, ?)")->execute(['RateLimit Debug', $email, password_hash('goodpass', PASSWORD_DEFAULT), $rid]);
$uid = $pdo->lastInsertId(); $pdo->prepare("INSERT INTO profiles (user_id) VALUES (?)")->execute([$uid]);

for ($i=1; $i<=6; $i++) {
    $_POST = ['email' => $email, 'password' => 'wrongpass'];
    // simulate remote addr
    $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
    ob_start(); include __DIR__ . '/../auth/login.php'; $out = ob_get_clean();
    $stmt = $pdo->prepare('SELECT * FROM login_attempts WHERE ip_address = ?'); $stmt->execute([$_SERVER['REMOTE_ADDR']]); $row = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "After attempt $i: "; print_r($row);
}

$stmt = $pdo->prepare('SELECT * FROM login_attempts'); $stmt->execute(); print_r($stmt->fetchAll());
?>