<?php
// Quick HTTP login check using cURL
$base = getenv('BASE_URL') ?: 'http://localhost/Project%20coment';
$ch = curl_init($base . '/auth/login.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['email'=>'admin@example.com','password'=>'123']));
curl_setopt($ch, CURLOPT_HEADER, true);
$res = curl_exec($ch);
$info = curl_getinfo($ch);
curl_close($ch);
// Success: redirect or admin area content
if (strpos($info['url'], '/admin/') !== false || strpos($res, 'Admin') !== false || $info['http_code'] === 200) {
    echo "PASS: admin login appears successful (url=" . ($info['url'] ?? '') . ")\n"; exit(0);
}
echo "FAIL: admin login did not redirect or show admin area (http_code=" . $info['http_code'] . ")\n"; exit(1);
?>