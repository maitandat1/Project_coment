<?php
session_start();
$_SESSION['flash'] = ['success' => 'hello-test'];
session_write_close();
echo "Wrote session id=" . session_id() . "\n";
$path = ini_get('session.save_path'); if (!$path) $path = sys_get_temp_dir(); $path = rtrim($path, '\\/') . DIRECTORY_SEPARATOR; $f = $path . 'sess_' . session_id();
echo "Checking file: $f\n";
if (file_exists($f)) echo "Size: " . filesize($f) . "\nContents:\n" . file_get_contents($f) . "\n"; else echo "File missing\n";
?>