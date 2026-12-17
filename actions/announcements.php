<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('../dashboard.php');
verify_csrf();
$title = trim((string)($_POST['title'] ?? ''));
$body = trim((string)($_POST['body'] ?? ''));
if ($title === '' || strlen($title) > 160 || $body === '' || strlen($body) > 3000) {
    flash('Enter an announcement title and message within the allowed length.', 'error');
    go('../dashboard.php');
}
$stmt = $pdo->prepare('INSERT INTO announcements (title, body, created_by) VALUES (?, ?, ?)');
$stmt->execute([$title, $body, (int)$user['id']]);
flash('Announcement published.');
go('../dashboard.php');
