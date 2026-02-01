<?php
require_once __DIR__ . '/../includes/db.php';

$users = [
    ['email' => 'manager@example.com', 'pass' => 'manager123', 'name' => 'Manager User', 'role' => 'Manager'],
    ['email' => 'employee@example.com', 'pass' => 'employee123', 'name' => 'Employee User', 'role' => 'Employee'],
];

foreach ($users as $u) {
    $r = $pdo->prepare("SELECT id FROM roles WHERE name = ?"); $r->execute([$u['role']]); $roleId = $r->fetchColumn();
    if (!$roleId) {
        echo "Role {$u['role']} not found. Run schema.sql first.\n";
        continue;
    }
    $q = $pdo->prepare("SELECT id FROM users WHERE email = ?"); $q->execute([$u['email']]);
    if ($q->fetchColumn()) {
        echo "User already exists: {$u['email']}\n";
        continue;
    }
    $ins = $pdo->prepare("INSERT INTO users (full_name, email, password_hash, role_id) VALUES (?, ?, ?, ?)");
    $ins->execute([$u['name'], $u['email'], password_hash($u['pass'], PASSWORD_DEFAULT), $roleId]);
    $uid = $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO profiles (user_id) VALUES (?)")->execute([$uid]);
    echo "Created {$u['role']}: {$u['email']} / password: {$u['pass']}\n";
}
?>