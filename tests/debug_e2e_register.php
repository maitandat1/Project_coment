<?php
// Debug registration response (headers + body)
$base = getenv('BASE_URL') ?: 'http://localhost/Project%20coment';
$cookie = __DIR__ . '/cookies_e2e_debug.txt'; @unlink($cookie);

$ch = curl_init($base . '/auth/register.php');
$post = http_build_query(['full_name' => 'Dbg User', 'email' => 'dbg_' . time() . '@example.test', 'password' => 'secretpw', 'terms' => 'on']);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookie);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookie);
$res = curl_exec($ch);
$info = curl_getinfo($ch);
curl_close($ch);

file_put_contents(__DIR__ . '/debug_register_response.txt', "URL: " . ($info['url'] ?? '') . "\nHTTP: " . ($info['http_code'] ?? '') . "\n\n" . $res);
echo "Saved debug response to tests/debug_register_response.txt\n";
?>