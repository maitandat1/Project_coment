<?php
// seed_admin.php - Tạo user Admin mặc định (chạy 1 lần)
require_once __DIR__ . '/includes/db.php';

$adminEmail = 'admin@example.com';
$adminPass = 'admin123'; // hãy đổi lại sau khi tạo
$fullName = 'Administrator';

// Lấy role admin
$stmt = $pdo->prepare("SELECT id FROM roles WHERE name = ?");
$stmt->execute(['Admin']);
$roleId = $stmt->fetchColumn();
if (!$roleId) {
    echo "Role Admin chưa tồn tại, vui lòng chạy schema.sql trước.\n";
    exit(1);
}

// Kiểm tra tồn tại
$q = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$q->execute([$adminEmail]);
if ($q->fetchColumn()) {
    echo "Admin đã tồn tại: {$adminEmail}\n";
    exit;
}

$hash = password_hash($adminPass, PASSWORD_DEFAULT);
$ins = $pdo->prepare("INSERT INTO users (full_name, email, password_hash, role_id) VALUES (?, ?, ?, ?)");
$ins->execute([$fullName, $adminEmail, $hash, $roleId]);
$uid = $pdo->lastInsertId();

// Tạo profile
$pdo->prepare("INSERT INTO profiles (user_id) VALUES (?)")->execute([$uid]);

echo "Admin created: {$adminEmail} / password: {$adminPass} (hãy đổi ngay sau khi đăng nhập)\n";
?>