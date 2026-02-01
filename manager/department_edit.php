<?php
// manager/department_edit.php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_role(['Manager','Admin']);
$user = current_user();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM departments WHERE id = ?");
$stmt->execute([$id]);
$dept = $stmt->fetch();
if (!$dept) { die('Phòng ban không tồn tại'); }

if ($user['role_name'] === 'Manager' && $dept['manager_id'] != $user['id']) {
    http_response_code(403); die('Bạn không có quyền sửa phòng ban này');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $manager_id = ($user['role_name'] === 'Admin') ? (int)$_POST['manager_id'] : $dept['manager_id'];
    try {
        $p = $pdo->prepare("UPDATE departments SET name = ?, manager_id = ? WHERE id = ?");
        $p->execute([$name, $manager_id, $id]);
        flash('success', 'Phòng ban đã được cập nhật');
        if (function_exists('log_error')) log_error('Updated department id=' . $id . ' by user=' . $user['id']);
        if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
        session_write_close();
        redirect('/manager/departments.php'); exit;
    } catch (Exception $e) {
        if (function_exists('log_error')) log_error('Failed update department id=' . $id . ' error=' . $e->getMessage());
        http_response_code(500); die('Lỗi khi cập nhật phòng ban');
    }
}
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Sửa Phòng ban</title></head>
<body>
<h1>Sửa phòng ban</h1>
<form method="post">
  <div><input name="name" value="<?= e($dept['name']) ?>" required></div>
  <?php if ($user['role_name'] === 'Admin'): ?>
    <div>
      <label>Chọn Manager:</label>
      <select name="manager_id">
        <?php
        $q = $pdo->query("SELECT id, full_name FROM users WHERE role_id = (SELECT id FROM roles WHERE name='Manager')");
        while ($row = $q->fetch()) {
            $sel = ($row['id'] == $dept['manager_id']) ? 'selected' : '';
            echo '<option value="'.(int)$row['id'].'" '.$sel.'>'.e($row['full_name']).'</option>';
        }
        ?>
      </select>
    </div>
  <?php endif; ?>
  <div><button type="submit">Lưu</button></div>
</form>
</body>
</html>