<?php
// manager/departments.php - danh sách phòng ban mà Manager quản lý; Admin xem tất cả
require_once __DIR__ . '/../includes/auth.php';
require_role(['Manager','Admin']);
$user = current_user();

if ($user['role_name'] === 'Admin') {
    $stmt = $pdo->query("SELECT d.*, u.full_name AS manager_name FROM departments d LEFT JOIN users u ON d.manager_id = u.id ORDER BY d.id DESC");
} else {
    $stmt = $pdo->prepare("SELECT d.*, u.full_name AS manager_name FROM departments d LEFT JOIN users u ON d.manager_id = u.id WHERE d.manager_id = ? ORDER BY d.id DESC");
    $stmt->execute([$user['id']]);
}
$depts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Phòng ban</title></head>
<body>
<?php $msg = flash('success'); if ($msg): ?><div style="color:green"><?= e($msg) ?></div><?php endif; ?>
<h1>Phòng ban</h1>
<p><a href="department_create.php">Tạo phòng ban mới</a></p>
<table border="1" cellpadding="6">
  <tr><th>ID</th><th>Tên</th><th>Manager</th><th>Hành động</th></tr>
  <?php foreach ($depts as $d): ?>
    <tr>
      <td><?= e($d['id']) ?></td>
      <td><?= e($d['name']) ?></td>
      <td><?= e($d['manager_name']) ?></td>
      <td>
        <a href="department_edit.php?id=<?= e($d['id']) ?>">Sửa</a>
        <form method="post" action="/manager/department_delete.php" style="display:inline" onsubmit="return confirm('Xóa phòng ban?');">
          <input type="hidden" name="id" value="<?= e($d['id']) ?>">
          <button type="submit">Xóa</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
</table>
</body>
</html>