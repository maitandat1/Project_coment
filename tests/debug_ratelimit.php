<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
$pdo->exec('CREATE TABLE IF NOT EXISTS login_attempts (ip_address VARCHAR(45) PRIMARY KEY, attempts INT DEFAULT 0, last_attempt_at TIMESTAMP NULL, locked_until TIMESTAMP NULL) ENGINE=InnoDB;');
for ($i=0;$i<6;$i++) {
    $_POST = ['email' => 'ratelimit_test@example.test', 'password' => 'wrongpass'];
    include __DIR__ . '/../auth/login.php';
}
$stmt = $pdo->prepare('SELECT * FROM login_attempts'); $stmt->execute(); print_r($stmt->fetchAll());
echo "\nLogs:\n".file_get_contents(__DIR__.'/../logs/app.log');
