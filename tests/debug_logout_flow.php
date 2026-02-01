<?php
$base = 'http://localhost/Project%20coment';
$cookie = __DIR__ . '/cookies_logout_debug.txt'; @unlink($cookie);
require_once __DIR__ . '/../includes/db.php';
$r = $pdo->prepare("SELECT id FROM roles WHERE name = 'Employee'"); $r->execute(); $rid = $r->fetchColumn() ?: 3;
$email = 'logout_dbg_' . time() . '@example.test';
$pdo->prepare("INSERT INTO users (full_name, email, password_hash, role_id) VALUES (?, ?, ?, ?)")->execute(['Logout Dbg', $email, password_hash('pw123456', PASSWORD_DEFAULT), $rid]);
$uid = $pdo->lastInsertId(); $pdo->prepare("INSERT INTO profiles (user_id) VALUES (?)")->execute([$uid]);

// login
$ch = curl_init($base . '/auth/login.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['email'=>$email,'password'=>'pw123456']));
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookie);
$res = curl_exec($ch); curl_close($ch);
echo "After login, cookie file contents:\n" . file_get_contents($cookie) . "\n";

// show session file corresponding to cookie
$cookieData = file_get_contents($cookie);
if (preg_match('/PHPSESSID\t([^\s]+)/', $cookieData, $m)) {
    $sessId = $m[1]; $path = ini_get('session.save_path') ?: sys_get_temp_dir(); $file = rtrim($path, '\\\/') . DIRECTORY_SEPARATOR . 'sess_' . $sessId;
    echo "Session file path: $file\n";
    if (file_exists($file)) echo "Session file size: " . filesize($file) . "\nContents:\n" . file_get_contents($file) . "\n"; else echo "Session file not found\n";
}

// logout (follow redirects, store cookie)
$ch = curl_init($base . '/auth/logout.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookie);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookie);
$res = curl_exec($ch);
$info = curl_getinfo($ch);
curl_close($ch);

echo "Logout response info:\n" . print_r($info, true) . "\n";
echo "Cookie file after logout:\n" . file_get_contents($cookie) . "\n";

// Show session file(s)
$cookieData = file_get_contents($cookie);
preg_match_all('/PHPSESSID\t([^\s]+)/', $cookieData, $matches);
foreach(array_unique($matches[1] ?? []) as $sid) {
    $file = rtrim($path, '\\\/') . DIRECTORY_SEPARATOR . 'sess_' . $sid;
    echo "--- session $sid ---\n";
    if (file_exists($file)) echo file_get_contents($file) . "\n"; else echo "(missing)\n";
}

// fetch login page with cookie
$ch = curl_init($base . '/auth/login.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookie);
$page = curl_exec($ch); curl_close($ch);
echo "Login page fetched content:\n" . substr($page,0,400) . "\n";

?>