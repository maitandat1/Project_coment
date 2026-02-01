<?php
// employee/post_create.php - Tạo bài viết (Employee)
require_once __DIR__ . '/../includes/auth.php';
require_role(['Employee','Manager','Admin']);
$user = current_user();
require_once __DIR__ . '/../includes/helpers.php';

$err = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $is_anonymous = isset($_POST['is_anonymous']) ? 1 : 0;
    $terms = isset($_POST['terms']);

    if ($title === '' || $content === '') $err = 'Tiêu đề và nội dung không được bỏ trống';
    if (!$terms) $err = 'Bạn phải đồng ý với điều khoản để đăng bài';

    if (!$err) {
        $stmt = $pdo->prepare("INSERT INTO posts (user_id, title, content, is_anonymous, approved) VALUES (?, ?, ?, ?, 0)");
        $stmt->execute([$user['id'], $title, $content, $is_anonymous]);
        $postId = $pdo->lastInsertId();

        // Xử lý file đính kèm - sử dụng helper để validate và lưu file an toàn
        if (!empty($_FILES['file']['name'])) {
            $f = $_FILES['file'];
                $allowed = ['image/jpeg','image/png','image/gif','application/pdf','application/msword','application/vnd.openxmlformats-officedocument.wordprocessingml.document','text/plain','application/octet-stream'];
            $dir = __DIR__ . '/../uploads/files/';
            $maxBytes = 5 * 1024 * 1024; // 5MB
            $res = save_uploaded_file($f, $dir, $allowed, $maxBytes, $user['id'] . '_');
            if ($res['success']) {
                $saved = $res['filename'];
                $ins = $pdo->prepare("INSERT INTO files (user_id, post_id, filename, original_name, mime_type, size) VALUES (?, ?, ?, ?, ?, ?)");
                $ins->execute([$user['id'], $postId, $saved, $f['name'], mime_content_type($dir . $saved), $f['size']]);
            } else {
                // Log the file upload error for debugging, but don't block the post creation
                if (function_exists('log_error')) log_error('post_create file upload failed: ' . ($res['error'] ?? 'unknown') . ' user=' . $user['id']);
            }
        }

        flash('success', 'Bài viết đã được tạo và chờ phê duyệt');
        if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
        session_write_close();
        redirect('/employee/post_list.php'); exit;
    }
}
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Tạo bài viết</title></head>
<body>
<h1>Tạo bài viết</h1>
<?php if ($err): ?><div style="color:red"><?= e($err) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data">
  <div><input name="title" placeholder="Tiêu đề" required></div>
  <div><textarea name="content" rows="6" cols="60" required></textarea></div>
  <div><label><input type="checkbox" name="is_anonymous"> Ẩn danh</label></div>
  <div><label><input type="checkbox" name="terms" required> Tôi đồng ý với điều khoản</label></div>
  <div><input type="file" name="file"></div>
  <div><button type="submit">Đăng</button></div>
</form>
<p><a href="post_list.php">Quay lại</a></p>
</body>
</html>