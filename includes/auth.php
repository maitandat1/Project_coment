<?php
// includes/auth.php
// Chứa helper cho session, current_user và require_role
require_once __DIR__ . '/db.php';
session_start();

// Load helpers (which provide redirect, flash, logging, etc.)
// We include helpers here so pages that `require_once 'includes/auth.php'` get the helpers too.
require_once __DIR__ . '/helpers.php';

/** Lấy thông tin user hiện tại */
function current_user() {
    global $pdo;
    if (empty($_SESSION['user_id'])) return null;
    static $user = null;
    if ($user === null) {
        $stmt = $pdo->prepare("SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    return $user;
}

function is_logged_in() {
    return !empty($_SESSION['user_id']);
}

/** Kiểm tra role — nếu không đúng sẽ redirect hoặc die */
function require_role($roles = []) {
    $user = current_user();
    if (!$user) {
        header('Location: /auth/login.php');
        exit;
    }
    if (!in_array($user['role_name'], (array)$roles)) {
        http_response_code(403);
        echo "403 Forbidden - Bạn không có quyền truy cập";
        exit;
    }
}

/** Escape output chống XSS */
function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Kiểm tra nếu user là manager của department */
function is_manager_of_dept($user_id, $dept_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id FROM departments WHERE id = ? AND manager_id = ?");
    $stmt->execute([$dept_id, $user_id]);
    return (bool)$stmt->fetchColumn();
}
