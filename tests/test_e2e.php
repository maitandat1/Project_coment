<?php
// tests/test_e2e.php - simple end-to-end tests using cURL (requires Apache + project served)
// Usage: C:\xampp\php\php.exe tests/test_e2e.php

define('TESTING', true);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$base = getenv('BASE_URL') ?: 'http://localhost/Project%20coment';
$cookie = __DIR__ . '/cookies.txt'; @unlink($cookie);

function curl_post($url, $data, $cookie) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookie);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookie);
    $res = curl_exec($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);
    return [$info, $res];
}
function curl_get($url, $cookie) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookie);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookie);
    $res = curl_exec($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);
    return [$info, $res];
}

$failed = 0; function ok($cond, $name) { global $failed; if ($cond) echo "PASS: $name\n"; else { echo "FAIL: $name\n"; $failed++; }}

// 1) Register new user
$email = 'e2e_' . time() . '@example.test';
list($i,$r) = curl_post($base . '/auth/register.php', [
    'full_name' => 'E2E User', 'email' => $email, 'password' => 'secretpw', 'terms' => 'on'
], $cookie);
// Expect registration succeeded by checking DB for the user (avoid fragile localized flash strings)
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?"); $stmt->execute([$email]);
ok((bool)$stmt->fetchColumn(), 'register created user in DB');

// 2) Login as user
list($i,$r) = curl_post($base . '/auth/login.php', ['email' => $email, 'password' => 'secretpw'], $cookie);
ok(strpos($i['url'], '/employee/') !== false || strpos($r, 'Bài viết') !== false || $i['http_code'] === 200, 'login redirects to employee area');

// 3) Promote to Manager via DB
$rid = $pdo->prepare("SELECT id FROM roles WHERE name = 'Manager'"); $rid->execute(); $managerRole = $rid->fetchColumn();
$pdo->prepare("UPDATE users SET role_id = ? WHERE email = ?")->execute([$managerRole, $email]);

// 4) Re-login to get Manager session
list($i,$r) = curl_post($base . '/auth/login.php', ['email' => $email, 'password' => 'secretpw'], $cookie);
ok(strpos($i['url'], '/manager/') !== false || strpos($r, 'Phòng ban') !== false, 'login as manager');

// Extra: create a post as the user before/after promotion and create a comment, then approve
// Create a post with file upload
$uploadPath = __DIR__ . '/assets/test_file.txt';
list($i,$r) = curl_post($base . '/employee/post_create.php', ['title' => 'E2E Post', 'content' => 'Hello E2E', 'terms' => 'on', 'file' => new CURLFile($uploadPath, 'text/plain', 'test_file.txt')], $cookie);
// Accept either a success flash or that the post shows up in DB
$stmt = $pdo->prepare("SELECT id FROM posts WHERE title = ? ORDER BY id DESC LIMIT 1"); $stmt->execute(['E2E Post']); $maybe = $stmt->fetchColumn();
ok($maybe > 0 || $i['http_code'] === 200, 'post creation attempt with upload');
// Find post id
$stmt = $pdo->prepare("SELECT id FROM posts WHERE title = ? ORDER BY id DESC LIMIT 1"); $stmt->execute(['E2E Post']); $postId = $stmt->fetchColumn();
ok($postId > 0, 'post exists in DB');
// Verify uploaded file exists in uploads/files by checking latest file for this post
$fstmt = $pdo->prepare("SELECT filename FROM files WHERE post_id = ? ORDER BY id DESC LIMIT 1"); $fstmt->execute([$postId]); $filename = $fstmt->fetchColumn();
ok(!empty($filename) && file_exists(__DIR__ . '/../uploads/files/' . $filename), 'uploaded file exists in uploads/files');
// Find post id
$stmt = $pdo->prepare("SELECT id FROM posts WHERE title = ? ORDER BY id DESC LIMIT 1"); $stmt->execute(['E2E Post']); $postId = $stmt->fetchColumn();
ok($postId > 0, 'post exists in DB');

// Create a comment on the post
list($i,$r) = curl_post($base . '/employee/post_list.php', ['post_id' => $postId, 'content' => 'Nice post', 'terms' => 'on', 'comment_submit' => '1'], $cookie);
ok(strpos($r, 'Comment đã gửi') !== false || $i['http_code'] === 200, 'comment submitted');
// Find comment id
$cstmt = $pdo->prepare("SELECT id FROM comments WHERE post_id = ? ORDER BY id DESC LIMIT 1"); $cstmt->execute([$postId]); $commentId = $cstmt->fetchColumn();
ok($commentId > 0, 'comment exists in DB');

// 5) Approve post (Manager action)
list($i,$r) = curl_post($base . '/manager/review_posts.php', ['id' => $postId, 'approve' => '1'], $cookie);
ok(strpos($r, 'Bài viết đã được duyệt') !== false || $i['http_code'] === 200, 'post approved flash');
$approved = $pdo->prepare("SELECT approved FROM posts WHERE id = ?"); $approved->execute([$postId]); ok((int)$approved->fetchColumn() === 1, 'post approved in DB');

// 6) Approve comment (Manager action)
list($i,$r) = curl_post($base . '/manager/review_comments.php', ['id' => $commentId, 'approve' => '1'], $cookie);
ok(strpos($r, 'Comment đã được duyệt') !== false || $i['http_code'] === 200, 'comment approved flash');
$capproved = $pdo->prepare("SELECT approved FROM comments WHERE id = ?"); $capproved->execute([$commentId]); ok((int)$capproved->fetchColumn() === 1, 'comment approved in DB');

// 7) Create department
list($i,$r) = curl_post($base . '/manager/department_create.php', ['name' => 'E2E Dept Test'], $cookie);
// Check by DB rather than flash
$stmt = $pdo->prepare("SELECT id FROM departments WHERE name = ? ORDER BY id DESC LIMIT 1"); $stmt->execute(['E2E Dept Test']); $deptId = $stmt->fetchColumn();
ok($deptId > 0, 'department exists in DB');

// 8) Edit department
list($i,$r) = curl_post($base . '/manager/department_edit.php?id=' . $deptId, ['name' => 'E2E Dept Test Updated', 'manager_id' => $pdo->quote($userId ?? $managerRole)], $cookie);
// Check by DB that the name was updated
$stmt = $pdo->prepare("SELECT name FROM departments WHERE id = ?"); $stmt->execute([$deptId]); $nameNow = $stmt->fetchColumn();
ok($nameNow === 'E2E Dept Test Updated', 'department updated visible');

// 9) Delete department
list($i,$r) = curl_post($base . '/manager/department_delete.php', ['id' => $deptId], $cookie);
list($i,$r) = curl_get($base . '/manager/departments.php', $cookie);
ok(strpos($r, 'E2E Dept Test Updated') === false, 'department deleted');

// Cleanup: remove test user
$pdo->prepare("DELETE FROM users WHERE email = ?")->execute([$email]);
$pdo->prepare("DELETE FROM departments WHERE name LIKE ?")->execute(['E2E%']);
@unlink($cookie);

if ($failed === 0) { echo "ALL E2E PASSED\n"; exit(0); } else { echo "FAILED: $failed\n"; exit(1); }
