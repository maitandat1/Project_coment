<?php
// manager/department_create.php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_role(['Manager','Admin']);
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    if ($name === '') { $err = 'Nhập tên phòng ban'; }
    if (empty($err)) {
        $manager_id = ($user['role_name'] === 'Admin' && !empty($_POST['manager_id'])) ? (int)$_POST['manager_id'] : $user['id'];
        $stmt = $pdo->prepare("INSERT INTO departments (name, manager_id) VALUES (?, ?)");
        $stmt->execute([$name, $manager_id]);
        flash('success', 'Phòng ban đã được tạo');
        if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
        session_write_close();
        redirect('/manager/departments.php'); exit;
    }
}
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Tạo Phòng ban</title></head>
<body>
<h1>Tạo phòng ban</h1>
<?php if (!empty($err)): ?><div style="color:red"><?= e($err) ?></div><?php endif; ?>
<form method="post">
  <div><input name="name" placeholder="Tên phòng ban" required></div>
  <?php if ($user['role_name'] === 'Admin'): ?>
    <div>
      <label>Chọn Manager:</label>
      <select name="manager_id">
        <?php
        $q = $pdo->query("SELECT id, full_name FROM users WHERE role_id = (SELECT id FROM roles WHERE name='Manager')");
        while ($row = $q->fetch()) {
            echo '<option value="'.(int)$row['id'].'">'.e($row['full_name']).'</option>';
        }
        ?>
      </select>
    </div>
  <?php endif; ?>
  <div><button type="submit">Tạo</button></div>
</form>
</body>
</html>