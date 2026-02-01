<?php
// inspect_session.php - show session save_path and whether flash message exists for a given id
$sessId = trim(file_get_contents(__DIR__ . '/cookies_e2e_debug.txt'));
if (preg_match('/PHPSESSID\t([^\s]+)/', $sessId, $m)) $sessId = $m[1]; else { echo "No session id found in cookie file\n"; exit; }
$path = ini_get('session.save_path'); if (!$path) $path = sys_get_temp_dir();
$path = rtrim($path, '\\/') . DIRECTORY_SEPARATOR;
$sessionFile = $path . 'sess_' . $sessId;
echo "session.save_path = $path\n";
if (file_exists($sessionFile)) {
    echo "Found session file: $sessionFile\n";
    $data = file_get_contents($sessionFile);
    echo "Raw session contents:\n" . $data . "\n";
} else {
    echo "Session file not found: $sessionFile\n";
}
?>