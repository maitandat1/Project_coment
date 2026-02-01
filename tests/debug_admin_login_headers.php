<?php
$base = getenv('BASE_URL') ?: 'http://localhost/Project%20coment';
$ch = curl_init($base . '/auth/login.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['email'=>'admin@example.com','password'=>'123']));
curl_setopt($ch, CURLOPT_HEADER, true);
$res = curl_exec($ch);
$info = curl_getinfo($ch);
curl_close($ch);
file_put_contents(__DIR__ . '/debug_admin_login_headers.txt', "HTTP_CODE: {$info['http_code']}\nURL: {$info['url']}\n\n" . $res);
echo "Saved to tests/debug_admin_login_headers.txt\n";
?>