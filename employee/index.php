<?php
// employee/index.php - Dashboard người dùng bình thường
require_once __DIR__ . '/../includes/auth.php';
require_role(['Employee','Manager','Admin']);
$user = current_user();
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Employee Dashboard</title></head>
<body>
<h1>Dashboard</h1>
<p>Xin chào, <?= e($user['full_name']) ?> (<?= e($user['role_name']) ?>)</p>
<p><a href="../profile/view.php?id=<?= $user['id'] ?>">Xem Profile</a></p>
<p><a href="../auth/logout.php">Đăng xuất</a></p>
</body>
</html>