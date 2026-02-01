<?php
$cookie = __DIR__ . '/cookies_e2e_debug.txt';
$url = $argv[1] ?? 'http://localhost/Project%20coment/tests/serve_session_info.php';
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookie);
$res = curl_exec($ch);
$err = curl_error($ch);
curl_close($ch);
if ($err) echo "Error: $err\n";
echo $res;
?>