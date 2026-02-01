<?php
// profile/view.php
require_once __DIR__ . '/../includes/auth.php';
$user = current_user();
$viewId = (int)($_GET['id'] ?? ($user['id'] ?? 0));

$stmt = $pdo->prepare("SELECT u.*, r.name AS role_name, p.* FROM users u JOIN roles r ON u.role_id = r.id LEFT JOIN profiles p ON u.id = p.user_id WHERE u.id = ?");
$stmt->execute([$viewId]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$profile) { die('User không tồn tại'); }
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Profile</title></head>
<body>
<?php $msg = flash('success'); if ($msg): ?>
  <div style="color:green"><?= e($msg) ?></div>
<?php endif; ?>
<h1>Profile: <?= e($profile['full_name']) ?></h1>
<p>Email: <?= e($profile['email']) ?></p>
<p>Role: <?= e($profile['role_name']) ?></p>
<p>Phòng ban ID: <?= e($profile['department_id']) ?></p>
<p>Bio: <?= nl2br(e($profile['bio'])) ?></p>
<?php if (!empty($profile['avatar']) && file_exists(__DIR__ . '/../uploads/avatar/' . $profile['avatar'])): ?>
  <p><img src="../uploads/avatar/<?= e($profile['avatar']) ?>" alt="avatar" style="max-width:150px"></p>
<?php endif; ?>
<?php if (is_logged_in() && (current_user()['id'] == $viewId || current_user()['role_name'] === 'Admin')): ?>
  <p><a href="edit.php?id=<?= $viewId ?>">Chỉnh sửa</a></p>
<?php endif; ?>
</body>
</html>