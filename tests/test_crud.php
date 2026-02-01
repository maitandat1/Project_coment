<?php
// tests/test_crud.php - basic DB CRUD tests for departments, posts, comments
define('TESTING', true);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$failed = 0;
function ok($c,$n){ global $failed; if ($c) echo "PASS: $n\n"; else { echo "FAIL: $n\n"; $failed++; }}

// Create test manager user
$r = $pdo->prepare("SELECT id FROM roles WHERE name = 'Manager'"); $r->execute(); $roleId = $r->fetchColumn() ?: 2;
$email = 'test_manager_' . time() . '@example.test';
$pw = password_hash('secret', PASSWORD_DEFAULT);
$pdo->prepare("INSERT INTO users (full_name, email, password_hash, role_id) VALUES (?, ?, ?, ?)")->execute(['Test Manager', $email, $pw, $roleId]);
$userId = $pdo->lastInsertId();
$pdo->prepare("INSERT INTO profiles (user_id) VALUES (?)")->execute([$userId]);

// Create department
$stmt = $pdo->prepare("INSERT INTO departments (name, manager_id) VALUES (?, ?)");
$stmt->execute(['Dept Test', $userId]);
$deptId = $pdo->lastInsertId();
ok($deptId > 0, 'department created');

// Update department
$pdo->prepare("UPDATE departments SET name = ? WHERE id = ?")->execute(['Dept Test Updated', $deptId]);
$row = $pdo->prepare("SELECT name FROM departments WHERE id = ?"); $row->execute([$deptId]); $name = $row->fetchColumn();
ok($name === 'Dept Test Updated', 'department updated');

// Create post (unapproved)
$pdo->prepare("INSERT INTO posts (user_id, title, content, is_anonymous, approved) VALUES (?, ?, ?, 0, 0)")->execute([$userId, 'Test Post', 'Content']);
$postId = $pdo->lastInsertId(); ok($postId > 0, 'post created');

// Approve post
$pdo->prepare("UPDATE posts SET approved = 1 WHERE id = ?")->execute([$postId]);
$approved = $pdo->prepare("SELECT approved FROM posts WHERE id = ?"); $approved->execute([$postId]); $ap = $approved->fetchColumn(); ok((int)$ap === 1, 'post approved');

// Create comment
$pdo->prepare("INSERT INTO comments (post_id, user_id, content, is_anonymous, approved) VALUES (?, ?, ?, 0, 0)")->execute([$postId, $userId, 'Nice']);
$commentId = $pdo->lastInsertId(); ok($commentId > 0, 'comment created');

// Approve comment
$pdo->prepare("UPDATE comments SET approved = 1 WHERE id = ?")->execute([$commentId]);
$capproved = $pdo->prepare("SELECT approved FROM comments WHERE id = ?"); $capproved->execute([$commentId]); ok((int)$capproved->fetchColumn() === 1, 'comment approved');

// Delete comment and post and department
$pdo->prepare("DELETE FROM comments WHERE id = ?")->execute([$commentId]);
$pdo->prepare("DELETE FROM posts WHERE id = ?")->execute([$postId]);
$pdo->prepare("DELETE FROM departments WHERE id = ?")->execute([$deptId]);

// Cleanup user
$pdo->prepare("DELETE FROM profiles WHERE user_id = ?")->execute([$userId]);
$pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$userId]);

if ($failed === 0) { echo "ALL CRUD TESTS PASSED\n"; exit(0); } else { echo "FAILED: $failed\n"; exit(1); }
