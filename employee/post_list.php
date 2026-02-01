<?php
// employee/post_list.php - Hiển thị bài viết đã được duyệt, hoặc bài viết của chính user
require_once __DIR__ . '/../includes/auth.php';
require_role(['Employee','Manager','Admin']);
$user = current_user();

// Xử lý comment nếu submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_submit'])) {
    $post_id = (int)($_POST['post_id'] ?? 0);
    $content = trim($_POST['content'] ?? '');
    $is_anonymous = isset($_POST['is_anonymous']) ? 1 : 0;
    $terms = isset($_POST['terms']);
    if ($content === '' || !$terms) {
        $msg = 'Nội dung comment trống hoặc chưa đồng ý điều khoản';
    } else {
        $ins = $pdo->prepare("INSERT INTO comments (post_id, user_id, content, is_anonymous, approved) VALUES (?, ?, ?, ?, 0)");
        $ins->execute([$post_id, $user['id'], $content, $is_anonymous]);
        $msg = 'Comment đã gửi, chờ duyệt';
    }
}

// Lấy posts: show approved hoặc posts của chính user hoặc nếu Admin/Manager show all
if ($user['role_name'] === 'Admin' || $user['role_name'] === 'Manager') {
    $stmt = $pdo->query("SELECT p.*, u.full_name FROM posts p JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC");
} else {
    $stmt = $pdo->prepare("SELECT p.*, u.full_name FROM posts p JOIN users u ON p.user_id = u.id WHERE p.approved = 1 OR p.user_id = ? ORDER BY p.created_at DESC");
    $stmt->execute([$user['id']]);
}
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Danh sách bài viết</title></head>
<body>
<h1>Bài viết</h1>
<?php $msg = flash('success'); if ($msg): ?><div style="color:green"><?= e($msg) ?></div><?php endif; ?>
<?php if (!empty($msg)): ?><div style="color:green"><?= e($msg) ?></div><?php endif; ?>
<p><a href="post_create.php">Tạo bài viết mới</a></p>
<?php foreach ($posts as $p): ?>
  <article style="border:1px solid #ccc; padding:8px; margin-bottom:8px">
    <h3><?= e($p['title']) ?> <?php if (!$p['approved']): ?>(<em>Chưa duyệt</em>)<?php endif; ?></h3>
    <p>By: <?= $p['is_anonymous'] ? 'Ẩn danh' : e($p['full_name']) ?> — <?= e($p['created_at']) ?></p>
    <div><?= nl2br(e($p['content'])) ?></div>

    <?php // Hiển thị file đính kèm nếu có ?>
    <?php $fstmt = $pdo->prepare("SELECT * FROM files WHERE post_id = ?"); $fstmt->execute([$p['id']]); $files = $fstmt->fetchAll(); ?>
    <?php if ($files): ?>
      <div>Files:
      <?php foreach ($files as $f): ?>
        <div><a href="../uploads/files/<?= e($f['filename']) ?>" target="_blank"><?= e($f['original_name']) ?></a></div>
      <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php // Comments list (only approved or authored by current user or admin/manager) ?>
    <h4>Comments</h4>
    <?php
      $cstmt = $pdo->prepare("SELECT c.*, u.full_name FROM comments c JOIN users u ON c.user_id = u.id WHERE c.post_id = ? ORDER BY c.created_at DESC");
      $cstmt->execute([$p['id']]);
      $comments = $cstmt->fetchAll();
    ?>
    <?php foreach ($comments as $c): ?>
      <?php if ($c['approved'] || $c['user_id'] == $user['id'] || $user['role_name'] === 'Admin' || $user['role_name'] === 'Manager'): ?>
        <div style="border-top:1px dashed #ddd; padding-top:6px">
          <strong><?= $c['is_anonymous'] ? 'Ẩn danh' : e($c['full_name']) ?></strong> - <?= e($c['created_at']) ?>
          <div><?= nl2br(e($c['content'])) ?></div>
        </div>
      <?php endif; ?>
    <?php endforeach; ?>

    <?php if (is_logged_in()): ?>
      <form method="post">
        <input type="hidden" name="post_id" value="<?= e($p['id']) ?>">
        <div><textarea name="content" rows="3" cols="60" placeholder="Viết bình luận..."></textarea></div>
        <div><label><input type="checkbox" name="is_anonymous"> Ẩn danh</label></div>
        <div><label><input type="checkbox" name="terms" required> Tôi đồng ý với điều khoản</label></div>
        <div><button name="comment_submit" type="submit">Gửi bình luận</button></div>
      </form>
    <?php endif; ?>

  </article>
<?php endforeach; ?>
</body>
</html>