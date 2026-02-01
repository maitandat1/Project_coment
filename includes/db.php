<?php
// includes/db.php
// Cấu hình kết nối DB cho XAMPP (thay đổi nếu cần)
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'company_forum');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $pdo = new PDO(
        'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [ PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION ]
    );
} catch (PDOException $e) {
    // Thiết kế cho môi trường dev: hiển thị lỗi
    die('DB Connection failed: ' . $e->getMessage());
}
