<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_doctor();
$doctorId = (int)$user['doctor_id'];
$pageTitle = 'Manage availability';
$activePage = 'availability';
$stmt = $pdo->prepare('SELECT * FROM doctors WHERE id = ?');
$stmt->execute([$doctorId]);
$doctor = $stmt->fetch();
$stmt = $pdo->prepare('SELECT * FROM doctor_availability WHERE doctor_id = ? AND available_date >= CURDATE() ORDER BY available_date, start_time LIMIT 250');
$stmt->execute([$doctorId]);
$slots = $stmt->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="page-title-row"><div><span class="eyebrow">DOCTOR PORTAL</span><h1>Manage availability</h1><p>Add bookable appointment slots to your schedule.</p></div></div>
<section class="panel form-panel staff-record-form"><div class="panel-heading"><div><span class="eyebrow">ADD SCHEDULE</span><h2><?= e($doctor['full_name']) ?></h2><p class="panel-subtitle">Slots are created from your start and end times. Pending requests reserve a slot until admin review.</p></div></div>
<form action="<?= e(portal_url('actions/add_availability.php')) ?>" method="post">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="form-grid three">
        <label>Available date<input type="date" name="available_date" required min="<?= date('Y-m-d') ?>"></label>
        <label>Start time<input type="time" name="start_time" required></label>
        <label>End time<input type="time" name="end_time" required></label>
        <label>Appointment duration<select name="duration_minutes" required><option value="15">15 minutes</option><option value="30" selected>30 minutes</option><option value="60">60 minutes</option></select></label>
        <div class="schedule-hint">Date-specific slots are stored in the hospital schedule. Add another date as needed.</div>
    </div>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Add availability</button></div>
</form></section>
<section class="panel table-panel"><div class="panel-heading"><div><span class="eyebrow">YOUR CALENDAR</span><h2>Upcoming time slots</h2></div></div>
<?php if ($slots): ?><div class="table-wrap"><table><thead><tr><th>Date</th><th>Time</th><th>Duration</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach ($slots as $slot): ?><tr><td><?= e(date('D, M j, Y', strtotime($slot['available_date']))) ?></td><td><?= e(date('g:i A', strtotime($slot['start_time']))) ?> – <?= e(date('g:i A', strtotime($slot['end_time']))) ?></td><td><?= (int)$slot['duration_minutes'] ?> min</td><td><span class="status-pill status-<?= strtolower($slot['status']) ?>"><?= e($slot['status']) ?></span></td><td><?php if (in_array($slot['status'], ['Available','Blocked'], true)): ?><form class="inline-form availability-action" action="<?= e(portal_url('actions/update_availability.php')) ?>" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="availability_id" value="<?= (int)$slot['id'] ?>"><input type="hidden" name="operation" value="<?= $slot['status'] === 'Available' ? 'block' : 'unblock' ?>"><button class="text-button"><?= $slot['status'] === 'Available' ? 'Block slot' : 'Unblock' ?></button></form><form class="inline-form availability-action" action="<?= e(portal_url('actions/update_availability.php')) ?>" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="availability_id" value="<?= (int)$slot['id'] ?>"><input type="hidden" name="operation" value="delete"><button class="text-button danger-text">Delete</button></form><?php else: ?>Reserved for appointment<?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><div class="empty-state compact"><div>◷</div><strong>No availability added</strong><span>Add future slots for patients to book.</span></div><?php endif; ?></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
