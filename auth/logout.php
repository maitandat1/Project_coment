<?php
// auth/logout.php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
session_start();
$userId = $_SESSION['user_id'] ?? null;
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();
if (function_exists('log_error')) log_error('User logout id=' . ($userId ?? 'unknown'), 'INFO');
// Preserve a flash across logout by setting a short-lived cookie (avoids session race on redirect)
$logoutMsg = 'Bạn đã đăng xuất';
setcookie('flash_success', $logoutMsg, 0, '/');
if (function_exists('log_error')) log_error('logout: flash cookie set for user=' . ($userId ?? 'unknown'), 'INFO');
redirect('/auth/login.php');
exit;
?>