<?php
require_once __DIR__ . '/../includes/db.php';
$stmt = $pdo->query("SELECT u.id,u.full_name,u.email,r.name AS role FROM users u JOIN roles r ON u.role_id = r.id ORDER BY u.id");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    echo "id={$r['id']} role={$r['role']} email={$r['email']} name={$r['full_name']}\n";
}
?>