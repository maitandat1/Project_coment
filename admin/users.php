<?php
// admin/users.php - Danh sách users, Admin có thể thay đổi role
require_once __DIR__ . '/../includes/auth.php';
require_role(['Admin']);

// Thay đổi role
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_role'])) {
    $user_id = (int)($_POST['user_id'] ?? 0);
    $role_id = (int)($_POST['role_id'] ?? 0);
    $stmt = $pdo->prepare("UPDATE users SET role_id = ? WHERE id = ?");
    try {
        $stmt->execute([$role_id, $user_id]);
        flash('success', 'Role đã được cập nhật');
        if (function_exists('log_error')) log_error('Role changed for user=' . $user_id . ' to role=' . $role_id . ' by admin');
        header('Location: /admin/users.php'); exit;
    } catch (Exception $e) {
        if (function_exists('log_error')) log_error('Failed change role for user=' . $user_id . ' error=' . $e->getMessage());
        http_response_code(500); die('Lỗi khi cập nhật role');
    }
}

$users = $pdo->query("SELECT u.id, u.full_name, u.email, r.name AS role_name, u.role_id FROM users u JOIN roles r ON u.role_id = r.id ORDER BY u.id DESC")->fetchAll(PDO::FETCH_ASSOC);
$roles = $pdo->query("SELECT id, name FROM roles ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Quản lý Users</title></head>
<body>
<?php $msg = flash('success'); if ($msg): ?><div style="color:green"><?= e($msg) ?></div><?php endif; ?>
<h1>Quản lý Users</h1>
<table border="1" cellpadding="6">
<tr><th>ID</th><th>Họ tên</th><th>Email</th><th>Role</th><th>Hành động</th></tr>
<?php foreach ($users as $u): ?>
<tr>
  <td><?= e($u['id']) ?></td>
  <td><?= e($u['full_name']) ?></td>
  <td><?= e($u['email']) ?></td>
  <td><?= e($u['role_name']) ?></td>
  <td>
    <form method="post" style="display:inline">
      <input type="hidden" name="user_id" value="<?= e($u['id']) ?>">
      <select name="role_id">
        <?php foreach ($roles as $r): $sel = ($r['id'] == $u['role_id']) ? 'selected' : ''; ?>
          <option value="<?= e($r['id']) ?>" <?= $sel ?>><?= e($r['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <button name="change_role" type="submit">Cập nhật</button>
    </form>
    <a href="../profile/view.php?id=<?= e($u['id']) ?>">Xem</a>
  </td>
</tr>
<?php endforeach; ?>
</table>
</body>
</html>