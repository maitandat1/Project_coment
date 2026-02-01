<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$email = 'admin@example.com';
$new = '123';
$hash = password_hash($new, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE email = ?");
$stmt->execute([$hash, $email]);
if ($stmt->rowCount()) {
    echo "OK: Admin password updated for {$email}\n";
    if (function_exists('log_error')) log_error('Admin password changed for ' . $email, 'WARN');
    echo "Credentials: {$email} / {$new}\n";
    exit(0);
} else {
    echo "FAIL: Admin user not found or password unchanged\n"; exit(1);
}
