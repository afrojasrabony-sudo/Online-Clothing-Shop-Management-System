<?php
// EMERGENCY TOOL: resets the password of the user "admin" to "admin123".
// Only works from your own computer (localhost). DELETE THIS FILE after using it.
require_once __DIR__ . '/includes/functions.php';

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    die('This tool only works on localhost.');
}

$hash = password_hash('admin123', PASSWORD_DEFAULT);
$stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
$stmt->execute([$hash]);

if ($stmt->rowCount() === 0) {
    $exists = $pdo->query("SELECT COUNT(*) FROM users WHERE username = 'admin'")->fetchColumn();
    if (!$exists) {
        $pdo->prepare("INSERT INTO users (username, password, role) VALUES ('admin', ?, 'admin')")->execute([$hash]);
    }
}
echo 'Done. You can now log in with username <b>admin</b> and password <b>admin123</b>. Please delete reset_admin.php now.';
