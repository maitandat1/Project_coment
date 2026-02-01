<?php
// auth/register.php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

$errors = [];
if ((isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') || !empty($_POST)) {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $terms = isset($_POST['terms']);

    if ($full_name === '') $errors[] = 'Nhập họ tên';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email không hợp lệ';
    if (strlen($password) < 6) $errors[] = 'Mật khẩu phải >= 6 ký tự';
    if (!$terms) $errors[] = 'Bạn phải đồng ý với điều khoản';

    // Email tồn tại?
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) $errors[] = 'Email đã được sử dụng';

    if (!$errors) {
        $r = $pdo->prepare("SELECT id FROM roles WHERE name = ?");
        $r->execute(['Employee']);
        $role = $r->fetchColumn();

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $insert = $pdo->prepare("INSERT INTO users (full_name, email, password_hash, role_id) VALUES (?, ?, ?, ?)");
        $insert->execute([$full_name, $email, $hash, $role]);
        $user_id = $pdo->lastInsertId();

        // Tạo profile rỗng
        $p = $pdo->prepare("INSERT INTO profiles (user_id) VALUES (?)");
        $p->execute([$user_id]);

        // Lưu acceptance
        $a = $pdo->prepare("INSERT INTO terms_acceptance (user_id, ip_address) VALUES (?, ?)");
        $a->execute([$user_id, $_SERVER['REMOTE_ADDR']]);

        // Log and flash
        if (function_exists('log_error')) log_error('User registered id=' . $user_id . ' email=' . $email, 'INFO');
        if (function_exists('flash')) flash('success', 'Đăng ký thành công, vui lòng đăng nhập');
        // Ensure session is written so flash persists across redirect
        if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
        session_write_close();
        if (function_exists('log_error')) log_error('register: session_id=' . session_id() . ' data=' . json_encode($_SESSION));
        redirect('/auth/login.php');
        exit;
    } else {
        // Log registration failures for analysis
        if (function_exists('log_error')) log_error('Registration failed for email=' . $email . ' reasons=' . implode('|', $errors), 'WARN');
    }
}
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Đăng ký</title></head>
<body>
<h1>Đăng ký</h1>
<?php $msg = flash('success'); if ($msg): ?><div style="color:green"><?= e($msg) ?></div><?php endif; ?>
<?php if (!empty($errors)): foreach ($errors as $err): ?>
  <div style="color:red;"><?php echo e($err); ?></div>
<?php endforeach; endif; ?>
<form method="post">
  <div><input name="full_name" placeholder="Họ tên" value="<?= e($_POST['full_name'] ?? '') ?>" required></div>
  <div><input name="email" type="email" placeholder="Email" value="<?= e($_POST['email'] ?? '') ?>" required></div>
  <div><input name="password" type="password" placeholder="Mật khẩu" required></div>
  <div><label><input type="checkbox" name="terms" required> Tôi đồng ý với điều khoản</label></div>
  <div><button type="submit">Đăng ký</button></div>
</form>
<p>Đã có tài khoản? <a href="login.php">Đăng nhập</a></p>
</body>
</html>