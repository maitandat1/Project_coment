<?php
// manager/review_posts.php - Manager/Admin duyệt bài viết
require_once __DIR__ . '/../includes/auth.php';
require_role(['Manager','Admin']);
$user = current_user();

// Approve
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve'])) {
    $id = (int)($_POST['id'] ?? 0);
    try {
        $pdo->prepare("UPDATE posts SET approved = 1 WHERE id = ?")->execute([$id]);
        flash('success', 'Bài viết đã được duyệt');
        if (function_exists('log_error')) log_error('Post approved id=' . $id . ' by user=' . $user['id']);
        header('Location: /manager/review_posts.php'); exit;
    } catch (Exception $e) {
        if (function_exists('log_error')) log_error('Post approve failed id=' . $id . ' error=' . $e->getMessage());
        http_response_code(500); die('Lỗi khi duyệt bài viết');
    }
}
// Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    $id = (int)($_POST['id'] ?? 0);
    try {
        $pdo->prepare("DELETE FROM posts WHERE id = ?")->execute([$id]);
        flash('success', 'Bài viết đã bị xóa');
        if (function_exists('log_error')) log_error('Post deleted id=' . $id . ' by user=' . $user['id']);
        header('Location: /manager/review_posts.php'); exit;
    } catch (Exception $e) {
        if (function_exists('log_error')) log_error('Post delete failed id=' . $id . ' error=' . $e->getMessage());
        http_response_code(500); die('Lỗi khi xóa bài viết');
    }
}

$posts = $pdo->query("SELECT p.*, u.full_name FROM posts p JOIN users u ON p.user_id = u.id WHERE p.approved = 0 ORDER BY p.created_at DESC")->fetchAll();
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Duyệt bài viết</title></head>
<body>
<?php $msg = flash('success'); if ($msg): ?><div style="color:green"><?= e($msg) ?></div><?php endif; ?>
<h1>Bài viết cần duyệt</h1>
<?php foreach ($posts as $p): ?>
  <article style="border:1px solid #ccc; padding:8px; margin-bottom:8px">
    <h3><?= e($p['title']) ?></h3>
    <p>By: <?= e($p['full_name']) ?> - <?= e($p['created_at']) ?></p>
    <div><?= nl2br(e($p['content'])) ?></div>
    <form method="post" style="display:inline">
      <input type="hidden" name="id" value="<?= e($p['id']) ?>">
      <button name="approve">Duyệt</button>
    </form>
    <form method="post" style="display:inline" onsubmit="return confirm('Xóa bài viết?');">
      <input type="hidden" name="id" value="<?= e($p['id']) ?>">
      <button name="delete">Xóa</button>
    </form>
  </article>
<?php endforeach; ?>
</body>
</html>