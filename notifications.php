<?php
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();
$pageTitle = 'Notifications';
$activePage = 'notifications';
$stmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 100');
$stmt->execute([(int)$user['id']]);
$notifications = $stmt->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<div class="page-title-row"><div><span class="eyebrow">ACCOUNT UPDATES</span><h1>Notifications</h1><p>Important appointment, medical record and account updates.</p></div><form action="<?= e(portal_url('actions/notifications.php')) ?>" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="operation" value="read_all"><button class="btn btn-soft" type="submit">Mark all as read</button></form></div>
<section class="notification-list"><?php if ($notifications): foreach ($notifications as $notification): ?><article class="panel notification-card <?= (int)$notification['is_read'] ? 'is-read' : 'is-unread' ?>"><span class="notification-dot"></span><div><strong><?= e($notification['message']) ?></strong><small><?= e(date('M j, Y · g:i A', strtotime($notification['created_at']))) ?></small><?php if ($notification['target_url']): ?><a href="<?= e(portal_url($notification['target_url'])) ?>">Open →</a><?php endif; ?></div><?php if (!(int)$notification['is_read']): ?><form action="<?= e(portal_url('actions/notifications.php')) ?>" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="operation" value="read"><input type="hidden" name="notification_id" value="<?= (int)$notification['id'] ?>"><button class="text-button">Mark read</button></form><?php endif; ?></article><?php endforeach; else: ?><div class="panel empty-state"><div>♧</div><strong>You’re all caught up</strong><span>New updates will appear here.</span></div><?php endif; ?></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
