<?php
// manager/review_comments.php - Manager/Admin duyệt comment
require_once __DIR__ . '/../includes/auth.php';
require_role(['Manager','Admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve'])) {
    $id = (int)($_POST['id'] ?? 0);
    try {
        $pdo->prepare("UPDATE comments SET approved = 1 WHERE id = ?")->execute([$id]);
        flash('success', 'Comment đã được duyệt');
        if (function_exists('log_error')) log_error('Comment approved id=' . $id . ' by user=' . current_user()['id']);
        header('Location: /manager/review_comments.php'); exit;
    } catch (Exception $e) {
        if (function_exists('log_error')) log_error('Comment approve failed id=' . $id . ' error=' . $e->getMessage());
        http_response_code(500); die('Lỗi khi duyệt comment');
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    $id = (int)($_POST['id'] ?? 0);
    try {
        $pdo->prepare("DELETE FROM comments WHERE id = ?")->execute([$id]);
        flash('success', 'Comment đã bị xóa');
        if (function_exists('log_error')) log_error('Comment deleted id=' . $id . ' by user=' . current_user()['id']);
        header('Location: /manager/review_comments.php'); exit;
    } catch (Exception $e) {
        if (function_exists('log_error')) log_error('Comment delete failed id=' . $id . ' error=' . $e->getMessage());
        http_response_code(500); die('Lỗi khi xóa comment');
    }
}

$comments = $pdo->query("SELECT c.*, u.full_name, p.title FROM comments c JOIN users u ON c.user_id = u.id JOIN posts p ON c.post_id = p.id WHERE c.approved = 0 ORDER BY c.created_at DESC")->fetchAll();
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Duyệt comment</title></head>
<body>
<?php $msg = flash('success'); if ($msg): ?><div style="color:green"><?= e($msg) ?></div><?php endif; ?>
<h1>Comment cần duyệt</h1>
<?php foreach ($comments as $c): ?>
  <div style="border:1px solid #ddd; margin-bottom:8px; padding:8px">
    <div><strong><?= e($c['full_name']) ?></strong> trên <em><?= e($c['title']) ?></em> - <?= e($c['created_at']) ?></div>
    <div><?= nl2br(e($c['content'])) ?></div>
    <form method="post" style="display:inline"><input type="hidden" name="id" value="<?= e($c['id']) ?>"><button name="approve">Duyệt</button></form>
    <form method="post" style="display:inline" onsubmit="return confirm('Xóa comment?')"><input type="hidden" name="id" value="<?= e($c['id']) ?>"><button name="delete">Xóa</button></form>
  </div>
<?php endforeach; ?>
</body>
</html>