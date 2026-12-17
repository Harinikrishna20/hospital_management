<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('../notifications.php');
verify_csrf();
$operation = (string)($_POST['operation'] ?? '');
if ($operation === 'read_all') {
    $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
    $stmt->execute([(int)$user['id']]);
} elseif ($operation === 'read') {
    $notificationId = filter_var($_POST['notification_id'] ?? '', FILTER_VALIDATE_INT);
    if (!$notificationId) {
        flash('Invalid notification.', 'error');
        go('../notifications.php');
    }
    $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
    $stmt->execute([$notificationId, (int)$user['id']]);
} else {
    flash('Invalid notification action.', 'error');
}
go('../notifications.php');
