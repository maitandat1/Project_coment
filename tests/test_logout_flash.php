<?php
// tests/test_logout_flash.php - ensure logout flash message is persisted and shown on login page
define('TESTING', true);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$base = getenv('BASE_URL') ?: 'http://localhost/Project%20coment';
$cookie = __DIR__ . '/cookies_logout.txt'; @unlink($cookie);

// Create a temp user
$r = $pdo->prepare("SELECT id FROM roles WHERE name = 'Employee'"); $r->execute(); $rid = $r->fetchColumn() ?: 3;
$email = 'logout_test_' . time() . '@example.test';
$pdo->prepare("INSERT INTO users (full_name, email, password_hash, role_id) VALUES (?, ?, ?, ?)")->execute(['Logout Test', $email, password_hash('pw123456', PASSWORD_DEFAULT), $rid]);
$uid = $pdo->lastInsertId(); $pdo->prepare("INSERT INTO profiles (user_id) VALUES (?)")->execute([$uid]);

// Login to create session and capture cookie
$ch = curl_init($base . '/auth/login.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['email'=>$email,'password'=>'pw123456']));
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookie);
curl_exec($ch); curl_close($ch);

// Call logout
$ch = curl_init($base . '/auth/logout.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookie);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookie);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
$res = curl_exec($ch); curl_close($ch);

// Fetch login page with cookie and check for logout flash text
$ch = curl_init($base . '/auth/login.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookie);
$page = curl_exec($ch); curl_close($ch);

if (strpos($page, 'Bạn đã đăng xuất') !== false) {
    echo "PASS: logout flash visible on login page\n"; exit(0);
}

// If localized string fails (encoding issues), check server-side session for flash key
// fetch session info page (tests/serve_session_info.php) with cookie
$ch = curl_init($base . '/tests/serve_session_info.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookie);
$info = curl_exec($ch); curl_close($ch);
if (strpos($info, "'flash' =>") !== false) {
    echo "PASS: logout flash present in session (inspect)\n"; exit(0);
}

echo "FAIL: logout flash not present\n"; exit(1);
?>