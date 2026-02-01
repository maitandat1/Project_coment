<?php
// profile/edit.php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
$user = current_user();
if (!$user) { header('Location: /auth/login.php'); exit; }

$editingUserId = $user['id'];
if ($user['role_name'] === 'Admin' && !empty($_GET['id'])) {
    $editingUserId = (int)$_GET['id'];
}

// Lấy dữ liệu hiện tại
$stm = $pdo->prepare("SELECT u.*, p.* FROM users u LEFT JOIN profiles p ON u.id = p.user_id WHERE u.id = ?");
$stm->execute([$editingUserId]);
$profile = $stm->fetch(PDO::FETCH_ASSOC);
if (!$profile) die('Người dùng không tồn tại');

$err = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $bio = trim($_POST['bio'] ?? '');

    if ($full_name === '') $err = 'Họ tên không được bỏ trống';

    // Xử lý avatar - dùng helper save_avatar để kiểm tra MIME, kích thước và xóa avatar cũ an toàn
    if (!empty($_FILES['avatar']['name'])) {
        $f = $_FILES['avatar'];
        $filename = save_avatar($f, $editingUserId, $err);
        if ($filename === false) {
            // $err đã được set trong save_avatar
        }
    }

    if (!$err) {
        $u = $pdo->prepare("UPDATE users SET full_name = ? WHERE id = ?");
        $u->execute([$full_name, $editingUserId]);

        $p = $pdo->prepare("UPDATE profiles SET bio = ? WHERE user_id = ?");
        $p->execute([$bio, $editingUserId]);

        flash('success', 'Cập nhật profile thành công');
        header('Location: /profile/view.php?id=' . $editingUserId);
        exit;
    }
}
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Chỉnh sửa Profile</title></head>
<body>
<h1>Chỉnh sửa Profile</h1>
<?php if ($err): ?><div style="color:red"><?= e($err) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data">
  <div><input name="full_name" value="<?= e($profile['full_name']) ?>" required></div>
  <div><textarea name="bio" rows="4" cols="50"><?= e($profile['bio']) ?></textarea></div>
  <div><input type="file" name="avatar" accept="image/*"></div>
  <div><button type="submit">Lưu</button></div>
</form>
</body>
</html>