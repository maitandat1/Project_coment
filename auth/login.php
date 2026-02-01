<?php
// auth/login.php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
// Debug: log current session id and session file contents to help diagnose flash issues
$sid_dbg = session_id();
$sp_dbg = ini_get('session.save_path') ?: sys_get_temp_dir();
$sessFile_dbg = rtrim($sp_dbg, '/\\') . DIRECTORY_SEPARATOR . 'sess_' . $sid_dbg;
if (function_exists('log_error')) {
    log_error('login: session_id=' . $sid_dbg . ' session_file=' . $sessFile_dbg, 'INFO');
    log_error('login: cookies=' . json_encode($_COOKIE), 'INFO');
    if (file_exists($sessFile_dbg)) log_error('login: session contents=' . @file_get_contents($sessFile_dbg), 'INFO');
}


if ((isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') || !empty($_POST)) {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

    // Ensure table exists (helpful for tests/migrations)
    $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
        ip_address VARCHAR(45) PRIMARY KEY,
        attempts INT DEFAULT 0,
        last_attempt_at TIMESTAMP NULL,
        locked_until TIMESTAMP NULL
    ) ENGINE=InnoDB;");

    // Check lockout status
    $la = $pdo->prepare("SELECT attempts, locked_until FROM login_attempts WHERE ip_address = ?");
    $la->execute([$ip]);
    $row = $la->fetch(PDO::FETCH_ASSOC);
    $now = new DateTimeImmutable();
    if ($row && !empty($row['locked_until'])) {
        $locked = new DateTimeImmutable($row['locked_until']);
        if ($locked > $now) {
            $remaining = $locked->getTimestamp() - $now->getTimestamp();
            $mins = ceil($remaining / 60);
            $error = "Bạn bị khóa tạm thời do nhiều lần đăng nhập sai. Thử lại sau {$mins} phút";
            if (function_exists('log_error')) log_error('User locked out ip=' . $ip, 'WARN');
        }
    }

    if (empty($error)) {
        $stmt = $pdo->prepare("SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password_hash'])) {
            // success: clear attempts for this IP
            $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ?")->execute([$ip]);
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            if (function_exists('log_error')) log_error('User login success id=' . $user['id'] . ' email=' . $email, 'INFO');
            if ($user['role_name'] === 'Admin') {
                redirect('/admin/');
            } elseif ($user['role_name'] === 'Manager') {
                redirect('/manager/');
            } else {
                redirect('/employee/');
            }
            exit;
        } else {
            // failed attempt: increment and maybe lock
            $attempts = ($row['attempts'] ?? 0) + 1;
            if (function_exists('log_error')) log_error('login: failed attempt computed attempts=' . $attempts . ' prior=' . ($row['attempts'] ?? 0) . ' ip=' . $ip, 'INFO');
            $lockedUntil = null;
            $maxAttempts = 5;
            $lockMinutes = 15;
            if ($attempts >= $maxAttempts) {
                $lockedUntil = (new DateTime())->modify("+{$lockMinutes} minutes")->format('Y-m-d H:i:s');
            }
            if ($row) {
                $upd = $pdo->prepare("UPDATE login_attempts SET attempts = ?, last_attempt_at = NOW(), locked_until = ? WHERE ip_address = ?");
                $upd->execute([$attempts, $lockedUntil, $ip]);
                if (function_exists('log_error')) log_error('login: updated login_attempts ip=' . $ip . ' attempts=' . $attempts . ' locked_until=' . $lockedUntil, 'INFO');
            } else {
                $ins = $pdo->prepare("INSERT INTO login_attempts (ip_address, attempts, last_attempt_at, locked_until) VALUES (?, ?, NOW(), ?)");
                $ins->execute([$ip, $attempts, $lockedUntil]);
                if (function_exists('log_error')) log_error('login: inserted login_attempts ip=' . $ip . ' attempts=' . $attempts . ' locked_until=' . $lockedUntil, 'INFO');
            }
            // Immediately read back the row to confirm persistence
            try {
                $chk = $pdo->prepare('SELECT * FROM login_attempts WHERE ip_address = ?'); $chk->execute([$ip]); $all = $chk->fetchAll(PDO::FETCH_ASSOC);
                if (function_exists('log_error')) log_error('login: after write login_attempts=' . json_encode($all), 'INFO');
            } catch (Exception $e) { if (function_exists('log_error')) log_error('login: readback failed ' . $e->getMessage(), 'WARN'); }

            if ($lockedUntil) {
                if (function_exists('log_error')) log_error('User locked out ip=' . $ip, 'WARN');
                $error = "Bạn bị khóa tạm thời do nhiều lần đăng nhập sai. Thử lại sau {$lockMinutes} phút";
            } else {
                if (function_exists('log_error')) log_error('User login failed email=' . $email . ' ip=' . $ip, 'WARN');
                $error = "Thông tin không đúng";
            }
        }
    }
}
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Đăng nhập</title></head>
<body>
<?php
// If a short-lived flash cookie exists (set by logout), import it into session flash for display
if (!empty(
    
    
    
    $_COOKIE['flash_success']
)) {
    if (function_exists('flash')) flash('success', $_COOKIE['flash_success']);
    setcookie('flash_success', '', time() - 3600, '/');
}
$msg = flash('success'); if (function_exists('log_error')) log_error('login: flash success=' . json_encode($msg)); if ($msg): ?><div style="color:green"><?= e($msg) ?></div><?php endif; ?>
<h1>Đăng nhập</h1>
<?php if (!empty($error)): ?><div style="color:red"><?= e($error) ?></div><?php endif; ?>
<form method="post">
  <div><input name="email" type="email" placeholder="Email" required></div>
  <div><input name="password" type="password" placeholder="Mật khẩu" required></div>
  <div><button type="submit">Đăng nhập</button></div>
</form>
<p><a href="register.php">Đăng ký</a></p>
</body>
</html>