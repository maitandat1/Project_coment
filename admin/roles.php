<?php
// admin/roles.php - CRUD roles đơn giản
require_once __DIR__ . '/../includes/auth.php';
require_role(['Admin']);

// Tạo role
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create'])) {
    $name = trim($_POST['name'] ?? '');
    if ($name !== '') {
        $stmt = $pdo->prepare("INSERT INTO roles (name) VALUES (?)");
        $stmt->execute([$name]);
        header('Location: /admin/roles.php'); exit;
    }
}

// Xóa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    $id = (int)($_POST['id'] ?? 0);
    $stmt = $pdo->prepare("DELETE FROM roles WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: /admin/roles.php'); exit;
}

$roles = $pdo->query("SELECT * FROM roles ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Quản lý Roles</title></head>
<body>
<h1>Roles</h1>
<form method="post">
  <input name="name" placeholder="Role name">
  <button name="create">Tạo</button>
</form>
<table border="1" cellpadding="6">
<tr><th>ID</th><th>Tên</th><th>Hành động</th></tr>
<?php foreach ($roles as $r): ?>
<tr>
  <td><?= e($r['id']) ?></td>
  <td><?= e($r['name']) ?></td>
  <td>
    <form method="post" style="display:inline" onsubmit="return confirm('Xóa role?');">
      <input type="hidden" name="id" value="<?= e($r['id']) ?>">
      <button name="delete">Xóa</button>
    </form>
  </td>
</tr>
<?php endforeach; ?>
</table>
</body>
</html>