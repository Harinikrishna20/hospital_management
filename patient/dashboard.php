<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_patient();
$patientId = patient_id_for($user);
$pageTitle = 'Patient dashboard';
$activePage = 'dashboard';
$stmt = $pdo->prepare('SELECT * FROM patients WHERE id = ?');
$stmt->execute([$patientId]);
$patient = $stmt->fetch();
if (!$patient) { http_response_code(404); exit('Patient profile not found.'); }
$stmt = $pdo->prepare("SELECT COUNT(*) AS total, SUM(status = 'Completed') AS completed FROM appointments WHERE patient_id = ?");
$stmt->execute([$patientId]);
$stats = $stmt->fetch();
$stmt = $pdo->prepare("SELECT a.*, d.full_name AS doctor_name, d.specialization, dep.name AS department FROM appointments a JOIN doctors d ON d.id = a.doctor_id LEFT JOIN departments dep ON dep.id = d.department_id WHERE a.patient_id = ? AND a.status IN ('Pending','Confirmed') AND a.appointment_date >= CURDATE() ORDER BY a.appointment_date, a.appointment_time LIMIT 1");
$stmt->execute([$patientId]);
$upcoming = $stmt->fetch();
$stmt = $pdo->prepare('SELECT COUNT(*) FROM bills WHERE patient_id = ? AND total_amount > amount_paid');
$stmt->execute([$patientId]);
$pendingBills = (int)$stmt->fetchColumn();
$stmt = $pdo->prepare('SELECT mr.*, d.full_name AS doctor_name FROM medical_records mr JOIN doctors d ON d.id = mr.doctor_id WHERE mr.patient_id = ? ORDER BY mr.visit_date DESC LIMIT 3');
$stmt->execute([$patientId]);
$records = $stmt->fetchAll();
$announcements = $pdo->query('SELECT title, body, published_at FROM announcements WHERE is_active = 1 AND published_at <= NOW() ORDER BY published_at DESC LIMIT 3')->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="welcome-row"><div><span class="eyebrow">PATIENT PORTAL</span><h1>Welcome, <?= e(explode(' ', $patient['full_name'])[0]) ?></h1><p>Your care and hospital services, all in one place.</p></div><a class="btn btn-primary" href="<?= e(portal_url('appointments.php')) ?>">＋ Book appointment</a></div>
<div class="patient-strip"><div class="patient-avatar"><?= e(strtoupper(substr($patient['full_name'], 0, 1))) ?></div><div><span class="muted-label">PATIENT</span><strong><?= e($patient['full_name']) ?></strong></div><div class="strip-divider"></div><div><span class="muted-label">PATIENT ID</span><strong class="mono"><?= e($patient['registration_no']) ?></strong></div><span class="status-pill status-green">Active</span></div>
<div class="stats-grid">
    <article class="stat-card"><div class="stat-icon teal">▣</div><span class="muted-label">TOTAL APPOINTMENTS</span><strong><?= (int)$stats['total'] ?></strong><span class="stat-foot">All time</span></article>
    <article class="stat-card"><div class="stat-icon green">✓</div><span class="muted-label">COMPLETED VISITS</span><strong><?= (int)$stats['completed'] ?></strong><span class="stat-foot">All time</span></article>
    <article class="stat-card"><div class="stat-icon amber">▱</div><span class="muted-label">OPEN BILLS</span><strong><?= $pendingBills ?></strong><span class="stat-foot">Outstanding balances</span></article>
</div>
<div class="dashboard-grid">
    <section class="panel upcoming-panel"><div class="panel-heading"><div><span class="eyebrow">YOUR NEXT VISIT</span><h2>Upcoming appointment</h2></div><a href="<?= e(portal_url('appointments.php')) ?>">All appointments →</a></div>
        <?php if ($upcoming): ?><div class="appointment-highlight"><div class="date-tile"><span><?= e(date('M', strtotime($upcoming['appointment_date']))) ?></span><strong><?= e(date('d', strtotime($upcoming['appointment_date']))) ?></strong></div><div class="appointment-info"><strong><?= e($upcoming['doctor_name']) ?></strong><span><?= e($upcoming['department'] ?: $upcoming['specialization']) ?></span><small><?= e(date('l, F j · g:i A', strtotime($upcoming['appointment_date'] . ' ' . $upcoming['appointment_time']))) ?></small></div><span class="status-pill status-<?= strtolower($upcoming['status']) ?>"><?= e($upcoming['status']) ?></span></div><div class="ref-line">Reference <strong class="mono"><?= e($upcoming['reference_no']) ?></strong></div>
        <?php else: ?><div class="empty-state"><div>◷</div><strong>No upcoming appointments</strong><span>Your confirmed or pending visits will appear here.</span><a class="btn btn-soft" href="<?= e(portal_url('appointments.php')) ?>">Find a doctor</a></div><?php endif; ?>
    </section>
    <section class="panel quick-panel"><div class="panel-heading"><div><span class="eyebrow">PATIENT SERVICES</span><h2>Quick actions</h2></div></div>
        <a class="quick-link" href="<?= e(portal_url('appointments.php')) ?>"><span class="quick-icon">▣</span><span><strong>Book a visit</strong><small>Choose a department and time</small></span><b>→</b></a>
        <a class="quick-link" href="<?= e(portal_url('medical_records.php')) ?>"><span class="quick-icon blue">▤</span><span><strong>Medical records</strong><small>Review your care history</small></span><b>→</b></a>
        <a class="quick-link" href="<?= e(portal_url('payments.php')) ?>"><span class="quick-icon peach">▱</span><span><strong>Bills & payments</strong><small>View your balance and receipts</small></span><b>→</b></a>
    </section>
</div>
<div class="dashboard-grid lower-grid">
    <section class="panel"><div class="panel-heading"><div><span class="eyebrow">HEALTH HISTORY</span><h2>Recent medical records</h2></div><a href="<?= e(portal_url('medical_records.php')) ?>">View all →</a></div>
        <?php if ($records): foreach ($records as $record): ?><div class="record-row"><span class="record-mark">✚</span><div><strong><?= e($record['diagnosis']) ?></strong><span><?= e($record['doctor_name']) ?> · <?= e(date('M j, Y', strtotime($record['visit_date']))) ?></span></div></div><?php endforeach; else: ?><div class="empty-inline">Your clinical records will appear after a consultation.</div><?php endif; ?>
    </section>
    <section class="panel announcement-panel"><div class="panel-heading"><div><span class="eyebrow">HOSPITAL UPDATES</span><h2>Announcements</h2></div></div>
        <?php if ($announcements): foreach ($announcements as $announcement): ?><article class="announcement-row"><strong><?= e($announcement['title']) ?></strong><span><?= e(date('M j', strtotime($announcement['published_at']))) ?></span><p><?= nl2br(e($announcement['body'])) ?></p></article><?php endforeach; else: ?><div class="empty-inline">No current announcements.</div><?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
