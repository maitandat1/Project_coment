<?php
// served by Apache to inspect server-side session path and contents
session_start();
header('Content-Type: text/plain; charset=utf-8');
echo "session.save_path=" . ini_get('session.save_path') . "\n";
echo "session_id=" . session_id() . "\n";
echo "SESSION VARS:\n"; var_export($_SESSION);
?>