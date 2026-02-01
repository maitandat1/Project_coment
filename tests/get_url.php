<?php
$url = $argv[1] ?? 'http://localhost/Project%20coment/tests/serve_session_info.php';
echo file_get_contents($url);
?>