<?php
$user = current_user();
$pageTitle = $pageTitle ?? 'MediCare Smart Hospital';
$activePage = $activePage ?? '';
$notificationCount = 0;
$role = $user['role'] ?? '';
$roleName = $role === 'doctor' ? 'Doctor' : (in_array($role, ['admin','staff'], true) ? 'Administrator' : 'Patient');
if ($user) {
    $alertStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $alertStmt->execute([(int)$user['id']]);
    $notificationCount = (int)$alertStmt->fetchColumn();
}
$navItems = [];
if ($role === 'doctor') {
    $navItems = [
        ['dashboard', 'doctor/dashboard.php', '◫', 'Overview'],
        ['availability', 'doctor/manage_availability.php', '◷', 'My availability'],
        ['appointments', 'doctor/appointment_list.php', '▣', 'Appointments'],
        ['records', 'medical_records.php', '▤', 'Medical records'],
        ['prescriptions', 'prescriptions.php', '✚', 'Prescriptions'],
    ];
    $profileHref = 'doctor/profile.php';
} elseif (in_array($role, ['admin','staff'], true)) {
    $navItems = [
        ['dashboard', 'admin/dashboard.php', '◫', 'Overview'],
        ['appointments', 'admin/appointments.php', '▣', 'Appointment approvals'],
        ['doctors', 'admin/manage_doctors.php', '✚', 'Manage doctors'],
        ['patients', 'admin/manage_patients.php', '◎', 'Manage patients'],
        ['departments', 'admin/manage_departments.php', '▦', 'Departments'],
        ['billing', 'payments.php', '▱', 'Billing & payments'],
        ['reports', 'admin/reports.php', '▤', 'Reports'],
    ];
    $profileHref = 'profile.php';
} else {
    $navItems = [
        ['dashboard', 'patient/dashboard.php', '◫', 'Overview'],
        ['appointments', 'appointments.php', '▣', 'Appointments'],
        ['records', 'medical_records.php', '▤', 'Medical records'],
        ['prescriptions', 'prescriptions.php', '✚', 'Prescriptions'],
        ['payments', 'payments.php', '▱', 'Billing & payments'],
        ['status', 'appointment_status.php', '◷', 'Service status'],
    ];
    $profileHref = 'profile.php';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · MediCare Smart Hospital</title>
    <link rel="stylesheet" href="<?= e(portal_url('css/app.css')) ?>?v=<?= (int)filemtime(__DIR__ . '/../css/app.css') ?>">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script defer src="<?= e(portal_url('js/app.js')) ?>?v=<?= (int)filemtime(__DIR__ . '/../js/app.js') ?>"></script>
</head>
<body>
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="<?= e(portal_url($user ? role_home($role) : 'index.php')) ?>"><span class="brand-mark">+</span><span>MediCare <small>SMART HOSPITAL</small></span></a>
        <?php if ($user): ?>
        <div class="nav-caption"><?= e(strtoupper($roleName)) ?> WORKSPACE</div>
        <nav class="side-nav">
            <?php foreach ($navItems as [$key, $href, $icon, $label]): ?><a class="<?= $activePage === $key ? 'active' : '' ?>" href="<?= e(portal_url($href)) ?>"><span><?= e($icon) ?></span><?= e($label) ?></a><?php endforeach; ?>
        </nav>
        <div class="nav-caption nav-caption-bottom">ACCOUNT</div>
        <nav class="side-nav">
            <a class="<?= $activePage === 'profile' ? 'active' : '' ?>" href="<?= e(portal_url($profileHref)) ?>"><span>◎</span>My profile</a>
            <a class="<?= $activePage === 'notifications' ? 'active' : '' ?>" href="<?= e(portal_url('notifications.php')) ?>"><span>♧</span>Notifications<?php if ($notificationCount): ?><b class="nav-count"><?= $notificationCount > 99 ? '99+' : $notificationCount ?></b><?php endif; ?></a>
            <?php if (in_array($role, ['admin','staff'], true)): ?><a href="<?= e(portal_url('patient_registration.php')) ?>"><span>＋</span>Register patient</a><?php endif; ?>
        </nav>
        <div class="sidebar-help"><div class="help-icon">?</div><strong>Need assistance?</strong><span>Contact the care team for help with your account.</span></div>
        <form class="logout-form" action="<?= e(portal_url('actions/logout.php')) ?>" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button class="side-logout" type="submit">↪ &nbsp;Sign out</button></form>
        <?php else: ?>
        <div class="sidebar-public"><span class="eyebrow">YOUR HEALTH, CONNECTED</span><h2>Care that keeps you moving forward.</h2><p>Appointments, records and payments in one secure place.</p></div>
        <?php endif; ?>
    </aside>
    <main class="main-area">
        <header class="topbar">
            <button type="button" class="menu-toggle" aria-label="Toggle navigation">☰</button>
            <div class="breadcrumbs">MediCare <span>/</span> <strong><?= e($pageTitle) ?></strong></div>
            <div class="topbar-right">
                <?php if ($user): ?>
                    <form class="top-search" action="<?= e(portal_url('search.php')) ?>" method="get"><span>⌕</span><input type="search" name="q" maxlength="80" placeholder="Search MediCare..." aria-label="Search MediCare"></form>
                    <a class="notification-link" href="<?= e(portal_url('notifications.php')) ?>" aria-label="Notifications" title="Notifications"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg><?php if ($notificationCount): ?><span><?= $notificationCount > 99 ? '99+' : $notificationCount ?></span><?php endif; ?></a>
                    <div class="user-chip"><span class="avatar"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></span><span><strong><?= e($user['name']) ?></strong><small><?= e($roleName) ?></small></span></div>
                <?php else: ?><a class="top-link" href="<?= e(portal_url('login.php')) ?>">Sign in</a><?php endif; ?>
            </div>
        </header>
        <section class="page-content">
        <?php if (!empty($_SESSION['flash'])): $notice = $_SESSION['flash']; unset($_SESSION['flash']); ?>
            <div class="notice <?= e($notice['type']) ?>"><?= e($notice['message']) ?></div>
        <?php endif; ?>
