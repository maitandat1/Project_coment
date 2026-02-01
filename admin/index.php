<?php
// admin/index.php - Dashboard đơn giản cho Admin
require_once __DIR__ . '/../includes/auth.php';
require_role(['Admin']);
$user = current_user();
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Admin Dashboard</title></head>
<body>
<h1>Admin Dashboard</h1>
<p>Xin chào, <?= e($user['full_name']) ?></p>
<ul>
  <li><a href="users.php">Quản lý Users</a> (chưa triển khai đầy đủ)</li>
  <li><a href="../manager/departments.php">Quản lý Phòng ban</a></li>
</ul>
</body>
</html>