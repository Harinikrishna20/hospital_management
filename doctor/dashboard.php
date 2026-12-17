<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_doctor();
$doctorId = (int)$user['doctor_id'];
$pageTitle = 'Doctor dashboard';
$activePage = 'dashboard';
$stmt = $pdo->prepare('SELECT d.*, dep.name AS department FROM doctors d LEFT JOIN departments dep ON dep.id = d.department_id WHERE d.id = ? AND d.active = 1');
$stmt->execute([$doctorId]);
$doctor = $stmt->fetch();
if (!$doctor) { http_response_code(403); exit('Doctor profile is inactive or unavailable.'); }
$stmt = $pdo->prepare("SELECT COUNT(*) AS total, SUM(status = 'Confirmed') AS confirmed, SUM(status = 'Completed') AS completed FROM appointments WHERE doctor_id = ?");
$stmt->execute([$doctorId]);
$stats = $stmt->fetch();
$stmt = $pdo->prepare("SELECT a.*, p.full_name AS patient_name, p.registration_no FROM appointments a JOIN patients p ON p.id = a.patient_id WHERE a.doctor_id = ? AND a.appointment_date = CURDATE() AND a.status = 'Confirmed' ORDER BY a.appointment_time");
$stmt->execute([$doctorId]);
$todayVisits = $stmt->fetchAll();
$stmt = $pdo->prepare("SELECT a.*, p.full_name AS patient_name FROM appointments a JOIN patients p ON p.id = a.patient_id WHERE a.doctor_id = ? AND a.status = 'Pending' ORDER BY a.appointment_date, a.appointment_time LIMIT 5");
$stmt->execute([$doctorId]);
$requests = $stmt->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="welcome-row"><div><span class="eyebrow">DOCTOR PORTAL · <?= e(strtoupper($doctor['department'] ?: $doctor['specialization'])) ?></span><h1>Welcome, <?= e($doctor['full_name']) ?></h1><p>Your schedule, availability and patient consultations.</p></div><a class="btn btn-primary" href="<?= e(portal_url('doctor/manage_availability.php')) ?>">＋ Manage availability</a></div>
<div class="patient-strip"><div class="patient-avatar"><?= e(strtoupper(substr($doctor['full_name'], 0, 1))) ?></div><div><span class="muted-label">DOCTOR ID</span><strong><?= (int)$doctor['id'] ?></strong></div><div class="strip-divider"></div><div><span class="muted-label">SPECIALIZATION</span><strong><?= e($doctor['specialization']) ?></strong></div><div class="strip-divider"></div><div><span class="muted-label">CONSULTATION FEE</span><strong>₹<?= number_format((float)$doctor['consultation_fee'], 2) ?></strong></div></div>
<div class="stats-grid">
    <article class="stat-card"><div class="stat-icon teal">▣</div><span class="muted-label">TOTAL APPOINTMENTS</span><strong><?= (int)$stats['total'] ?></strong><span class="stat-foot">Assigned to you</span></article>
    <article class="stat-card"><div class="stat-icon amber">◷</div><span class="muted-label">AWAITING ADMIN REVIEW</span><strong><?= count($requests) ?></strong><span class="stat-foot">You cannot approve requests</span></article>
    <article class="stat-card"><div class="stat-icon green">✓</div><span class="muted-label">COMPLETED VISITS</span><strong><?= (int)$stats['completed'] ?></strong><span class="stat-foot">All time</span></article>
</div>
<div class="dashboard-grid">
    <section class="panel table-panel"><div class="panel-heading"><div><span class="eyebrow">TODAY</span><h2>Today's approved appointments</h2></div><a href="<?= e(portal_url('doctor/appointment_list.php')) ?>">Open schedule →</a></div>
        <?php if ($todayVisits): ?><div class="table-wrap"><table><thead><tr><th>Time</th><th>Patient</th><th>Patient ID</th><th>Reference</th><th></th></tr></thead><tbody><?php foreach ($todayVisits as $visit): ?><tr><td><?= e(date('g:i A', strtotime($visit['appointment_time']))) ?></td><td><strong><?= e($visit['patient_name']) ?></strong></td><td class="mono"><?= e($visit['registration_no']) ?></td><td class="mono"><?= e($visit['reference_no']) ?></td><td><a href="<?= e(portal_url('doctor/appointment_list.php')) ?>">Consult →</a></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><div class="empty-inline">No confirmed appointments scheduled for today.</div><?php endif; ?>
    </section>
    <section class="panel table-panel"><div class="panel-heading"><div><span class="eyebrow">REQUESTS</span><h2>Pending review</h2></div></div>
        <?php if ($requests): foreach ($requests as $request): ?><div class="record-row"><span class="record-mark">◷</span><div><strong><?= e($request['patient_name']) ?></strong><span><?= e(date('M j · g:i A', strtotime($request['appointment_date'] . ' ' . $request['appointment_time']))) ?></span></div></div><?php endforeach; else: ?><div class="empty-inline">No pending requests for your schedule.</div><?php endif; ?>
        <p class="doctor-notice">Appointment approval is managed by hospital administration.</p>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
