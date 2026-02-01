<?php
// includes/helpers.php
// Ensure multibyte encoding and default charset are set for consistent flash/messages
mb_internal_encoding('UTF-8');
@ini_set('default_charset', 'UTF-8');

/** Redirect helper */
if (!function_exists('redirect')) {
    function redirect($url) {
        // If an absolute-path style URL is used (starts with '/'), make it respect
        // the application base path so it works when not served at webroot.
        if (strpos($url, '/') === 0 && isset($_SERVER['SCRIPT_NAME'])) {
            // Use parent of the current script directory as the app base (e.g. '/Project coment')
            $base = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
            if ($base === '') $base = '/';
            // Encode each segment of the base path to handle spaces and special chars
            $segments = array_filter(explode('/', trim($base, '/')));
            if (!empty($segments)) {
                $encodedBase = '/' . implode('/', array_map('rawurlencode', $segments));
            } else {
                $encodedBase = '/';
            }
            $url = $encodedBase . $url;
        }
        header('Location: ' . $url);
        exit;
    }
}

/** Simple file logging helper. Writes logs to `logs/app.log`. */
if (!defined('LOG_MAX_BYTES')) {
    // Allow override via env var LOG_MAX_BYTES (bytes) or constant
    $env = getenv('LOG_MAX_BYTES');
    if ($env !== false && is_numeric($env)) {
        define('LOG_MAX_BYTES', (int)$env);
    } else {
        define('LOG_MAX_BYTES', 5 * 1024 * 1024);
    }
}

function rotate_log_if_needed($file, $maxBytes = null) {
    if ($maxBytes === null) $maxBytes = LOG_MAX_BYTES;
    if (!file_exists($file)) return;
    clearstatcache(true, $file);
    if (filesize($file) > $maxBytes) {
        $bak = $file . '.' . date('YmdHis');
        @rename($file, $bak);
    }
}

function log_error($msg, $level = 'ERROR') {
    $dir = __DIR__ . '/../logs/';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $file = $dir . 'app.log';
    rotate_log_if_needed($file);
    $entry = '[' . date('Y-m-d H:i:s') . '] ' . $level . ': ' . $msg . PHP_EOL;
    @file_put_contents($file, $entry, FILE_APPEND | LOCK_EX);
}

/** Send alerts via email (ALERT_EMAIL env) and webhook (WEBHOOK_URL env). */
function notify_alerts($subject, $body) {
    // include recent logs (tail last 100KB) to attach in body
    $log = __DIR__ . '/../logs/app.log';
    $attach = '';
    if (file_exists($log)) {
        $size = filesize($log);
        $max = 100 * 1024; // 100KB
        if ($size > $max) {
            $fh = fopen($log, 'rb');
            fseek($fh, -$max, SEEK_END);
            $attach = stream_get_contents($fh);
            fclose($fh);
        } else {
            $attach = file_get_contents($log);
        }
    }

    $fullBody = $body . "\n\n--- Last logs ---\n" . ($attach ?: "(no logs)");

    // Email alert: prefer PHPMailer (if installed) and SMTP config via env
    $to = getenv('ALERT_EMAIL') ?: null;
    $smtpHost = getenv('SMTP_HOST') ?: null;
    $smtpPort = getenv('SMTP_PORT') ?: null;
    $smtpUser = getenv('SMTP_USER') ?: null;
    $smtpPass = getenv('SMTP_PASS') ?: null;

    $sentMail = false;
    $attachZip = null;
    if ($to) {
        // Try PHPMailer if available via Composer
        if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
            try {
                require_once __DIR__ . '/../vendor/autoload.php';
                if (class_exists('\PHPMailer\PHPMailer\PHPMailer')) {
                    // create a temp report file (contains body + last logs) to attach
                    $reportContent = $fullBody . "\n\n--- Attached logs ---\n" . ($attach ?: '(no logs yet)');
                    $tempReport = __DIR__ . '/../logs/attach_' . time() . '.txt';
                    file_put_contents($tempReport, $reportContent);
                    $attachZip = null;
                    // If ZipArchive available, wrap into zip
                    if (class_exists('ZipArchive')) {
                        $zipPath = __DIR__ . '/../logs/attach_' . time() . '.zip';
                        $zip = new ZipArchive();
                        if ($zip->open($zipPath, ZipArchive::CREATE) === true) {
                            $zip->addFile($tempReport, 'report.txt');
                            $zip->close();
                            $attachZip = $zipPath;
                            log_error('notify_alerts: zip created at ' . $attachZip, 'INFO');
                            @unlink($tempReport);
                        } else {
                            // fallback to text if zip failed
                            $attachZip = $tempReport;
                            log_error('notify_alerts: attached plain log at ' . $attachZip, 'INFO');
                        }
                    } else {
                        $attachZip = $tempReport;
                        log_error('notify_alerts: attached plain log at ' . $attachZip, 'INFO');
                    }

                    $pm = new \PHPMailer\PHPMailer\PHPMailer(true);
                    $pm->isSMTP();
                    if ($smtpHost) $pm->Host = $smtpHost;
                    if ($smtpPort) $pm->Port = (int)$smtpPort;
                    if ($smtpUser) { $pm->SMTPAuth = true; $pm->Username = $smtpUser; $pm->Password = $smtpPass; }
                    $pm->setFrom('no-reply@example.com', 'Project coment');
                    $pm->addAddress($to);
                    $pm->Subject = $subject;
                    $pm->Body = $fullBody;
                    if ($attachZip) $pm->addAttachment($attachZip);
                    $pm->send();
                    $sentMail = true;
                    log_error('notify_alerts: PHPMailer sent to ' . $to, 'INFO');

                    // cleanup attachment
                    if ($attachZip && file_exists($attachZip)) @unlink($attachZip);
                }
            } catch (Exception $e) {
                log_error('notify_alerts: PHPMailer error: ' . $e->getMessage(), 'WARN');
                if ($attachZip && file_exists($attachZip)) @unlink($attachZip);
            }
        }
        // Fallback to mail()
        if (!$sentMail) {
            // create zip even for fallback to include in body as base64? We'll just include logs in body
            $headers = "From: no-reply@example.com\r\nContent-Type: text/plain; charset=utf-8\r\n";
            $sentMail = @mail($to, $subject, $fullBody, $headers);
            log_error('notify_alerts: mail to ' . $to . ' sent=' . ($sentMail ? '1' : '0'), 'INFO');
        }
    }

    // Webhook alert (Slack blocks if slack webhook)
    $webhook = getenv('WEBHOOK_URL') ?: null;
    if ($webhook) {
        $isSlack = strpos($webhook, 'hooks.slack.com') !== false;
        if ($isSlack) {
            $blocks = [
                ['type'=>'section', 'text'=>['type'=>'mrkdwn', 'text'=>"*" . $subject . "*"]],
                ['type'=>'section', 'text'=>['type'=>'mrkdwn', 'text'=>$body]],
                ['type'=>'divider'],
                ['type'=>'section', 'text'=>['type'=>'mrkdwn', 'text'=>'```' . substr($attach, -500) . '```']]
            ];
            $payload = json_encode(['blocks' => $blocks]);
        } else {
            $payload = json_encode(['text' => $subject . "\n\n" . $body . "\n\nLogs:\n" . substr($attach, -1000)]);
        }
        $ch = curl_init($webhook);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        log_error('notify_alerts: webhook response code=' . $code . ' res=' . substr($res ?: '', 0, 200), 'INFO');
    }

    if (!$to && !$webhook) {
        log_error('notify_alerts: no ALERT_EMAIL or WEBHOOK_URL configured', 'WARN');
    }
}

/** Flash messages (session-based). Use flash('key', 'message') to set, flash('key') to get and clear. */
function flash($key, $message = null) {
    if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
    if ($message === null) {
        $m = $_SESSION['flash'][$key] ?? null;
        if (isset($_SESSION['flash'][$key])) unset($_SESSION['flash'][$key]);
        return $m;
    }
    $_SESSION['flash'][$key] = $message;
    // Immediately persist session data so flash survives subsequent redirect
    session_write_close();
}

/** Sanitize filename to remove dangerous characters but keep extension */
function sanitize_filename($name) {
    $name = trim($name);
    $name = preg_replace('/[^A-Za-z0-9._-]/', '_', $name);
    $name = preg_replace('/_+/', '_', $name);
    return $name;
}

/** Return PHP upload size limit in bytes */
function max_upload_size() {
    $um = ini_get('upload_max_filesize');
    $pm = ini_get('post_max_size');
    $getBytes = function($val) {
        $val = trim($val);
        $last = strtolower($val[strlen($val)-1]);
        $num = (int)$val;
        switch($last) {
            case 'g': $num *= 1024;
            case 'm': $num *= 1024;
            case 'k': $num *= 1024;
        }
        return $num;
    };
    return min($getBytes($um), $getBytes($pm));
}

/** Kiểm tra file upload an toàn (mimetype + kích thước nếu cung cấp) */
function is_valid_upload($tmpPath, $allowedMimes, $maxBytes = null) {
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $tmpPath);
    finfo_close($finfo);
    if (!in_array($mime, $allowedMimes, true)) return false;
    $size = filesize($tmpPath);
    if ($maxBytes === null) $maxBytes = max_upload_size();
    return ($size <= $maxBytes);
}

/** Lưu file upload chung, trả về ['success'=>true,'filename'=>..] hoặc ['success'=>false,'error'=>..] */
function save_uploaded_file($file, $dir, $allowedMimes, $maxBytes = null, $prefix = '') {
    if ($file['error'] !== UPLOAD_ERR_OK) { $errMsg = 'Upload error (code ' . $file['error'] . ')'; log_error('save_uploaded_file: ' . $errMsg); return ['success'=>false,'error'=>$errMsg]; }
    if (!is_dir($dir)) {
        if (!mkdir($dir, 0755, true)) { $errMsg = 'Không tạo được thư mục upload'; log_error('save_uploaded_file: ' . $errMsg . ' dir=' . $dir); return ['success'=>false,'error'=>$errMsg]; }
    }
    if (!is_readable($file['tmp_name'])) { $errMsg = 'File tạm không đọc được ' . $file['tmp_name']; log_error('save_uploaded_file: ' . $errMsg); return ['success'=>false,'error'=>$errMsg]; }
    if (!is_valid_upload($file['tmp_name'], $allowedMimes, $maxBytes)) { $errMsg = 'File không hợp lệ hoặc vượt quá kích thước cho phép'; log_error('save_uploaded_file: ' . $errMsg . ' file=' . $file['name']); return ['success'=>false,'error'=>$errMsg]; }

    $orig = basename($file['name']);
    $ext = pathinfo($orig, PATHINFO_EXTENSION);
    $safeOrig = sanitize_filename(pathinfo($orig, PATHINFO_FILENAME));
    $filename = $prefix . $safeOrig . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = rtrim($dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        // Fallback for CLI/testing environments where move_uploaded_file may not work
        if (!@copy($file['tmp_name'], $dest)) {
            $errMsg = 'Không thể lưu file to ' . $dest;
            log_error('save_uploaded_file: ' . $errMsg);
            return ['success'=>false,'error'=>$errMsg];
        }
        @unlink($file['tmp_name']);
    }

    return ['success'=>true,'filename'=>$filename];
}

/** Lưu avatar cho user (xóa avatar cũ nếu có) */
function save_avatar($file, $userId, &$err = null) {
    global $pdo;
    $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif'];
    $maxBytes = 2 * 1024 * 1024; // 2MB
    $dir = __DIR__ . '/../uploads/avatar/';

    $res = save_uploaded_file($file, $dir, array_keys($allowed), $maxBytes, $userId . '_');
    if (!$res['success']) { $err = $res['error']; log_error('save_avatar failed: ' . $err . ' user=' . $userId); return false; }
    $filename = $res['filename'];

    // Xóa avatar cũ (nếu có) sau khi lưu thành công
    try {
        $stmt = $pdo->prepare("SELECT avatar FROM profiles WHERE user_id = ?");
        $stmt->execute([$userId]);
        $old = $stmt->fetchColumn();
        $stmt = $pdo->prepare("UPDATE profiles SET avatar = ? WHERE user_id = ?");
        $stmt->execute([$filename, $userId]);
        if ($old) {
            $oldPath = $dir . $old;
            if (file_exists($oldPath)) @unlink($oldPath);
        }
    } catch (Exception $e) {
        // roll back file
        @unlink($dir . $filename);
        $err = 'Database error khi cập nhật avatar';
        log_error('save_avatar: DB error ' . $e->getMessage());
        return false;
    }

    return $filename;
}
