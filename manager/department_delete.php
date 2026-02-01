<?php
// manager/department_delete.php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_role(['Manager','Admin']);
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $stmt = $pdo->prepare("SELECT * FROM departments WHERE id = ?");
    $stmt->execute([$id]);
    $dept = $stmt->fetch();
    if (!$dept) die('Không tồn tại');

    if ($user['role_name'] === 'Manager' && $dept['manager_id'] != $user['id']) {
        http_response_code(403); die('Bạn không có quyền xóa phòng ban này');
    }

    try {
        $del = $pdo->prepare("DELETE FROM departments WHERE id = ?");
        $del->execute([$id]);
        flash('success', 'Phòng ban đã bị xóa');
        if (function_exists('log_error')) log_error('Deleted department id=' . $id . ' by user=' . $user['id']);
        header('Location: /manager/departments.php'); exit;
    } catch (Exception $e) {
        if (function_exists('log_error')) log_error('Failed delete department id=' . $id . ' error=' . $e->getMessage());
        http_response_code(500); die('Lỗi khi xóa phòng ban');
    }
}
?>