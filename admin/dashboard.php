<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_admin();
$pageTitle = 'Admin dashboard';
$activePage = 'dashboard';
$stats = [
    'patients' => (int)$pdo->query('SELECT COUNT(*) FROM patients')->fetchColumn(),
    'doctors' => (int)$pdo->query('SELECT COUNT(*) FROM doctors WHERE active = 1')->fetchColumn(),
    'departments' => (int)$pdo->query('SELECT COUNT(*) FROM departments WHERE is_active = 1')->fetchColumn(),
    'appointments' => (int)$pdo->query('SELECT COUNT(*) FROM appointments')->fetchColumn(),
    'pending' => (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'Pending'")->fetchColumn(),
    'confirmed' => (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'Confirmed'")->fetchColumn(),
    'completed' => (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'Completed'")->fetchColumn(),
    'cancelled' => (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE status IN ('Cancelled','Rejected')")->fetchColumn(),
    'revenue' => (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'Success'")->fetchColumn(),
    'due' => (float)$pdo->query('SELECT COALESCE(SUM(total_amount - amount_paid),0) FROM bills WHERE total_amount > amount_paid')->fetchColumn(),
];
$pending = $pdo->query("SELECT a.id, a.reference_no, a.appointment_date, a.appointment_time, a.reason, p.full_name AS patient_name, p.registration_no, d.full_name AS doctor_name, dep.name AS department FROM appointments a JOIN patients p ON p.id = a.patient_id JOIN doctors d ON d.id = a.doctor_id LEFT JOIN departments dep ON dep.id = d.department_id WHERE a.status = 'Pending' ORDER BY a.created_at LIMIT 8")->fetchAll();
$deptStats = $pdo->query('SELECT dep.name, COUNT(a.id) AS total FROM departments dep LEFT JOIN doctors d ON d.department_id = dep.id LEFT JOIN appointments a ON a.doctor_id = d.id GROUP BY dep.id, dep.name ORDER BY total DESC, dep.name LIMIT 6')->fetchAll();
$maxDept = max(1, (int)max(array_column($deptStats ?: [['total' => 1]], 'total')));
require __DIR__ . '/../includes/header.php';
?>
<div class="welcome-row"><div><span class="eyebrow">ADMINISTRATION</span><h1>Hospital overview</h1><p>Live operational snapshot and appointment approvals.</p></div><a class="btn btn-primary" href="<?= e(portal_url('admin/appointments.php')) ?>">Review requests <span class="status-pill status-amber"><?= $stats['pending'] ?></span></a></div>
<div class="stats-grid admin-stats">
    <article class="stat-card"><div class="stat-icon teal">◎</div><span class="muted-label">TOTAL PATIENTS</span><strong><?= $stats['patients'] ?></strong><span class="stat-foot">Registered accounts</span></article>
    <article class="stat-card"><div class="stat-icon green">✚</div><span class="muted-label">ACTIVE DOCTORS</span><strong><?= $stats['doctors'] ?></strong><span class="stat-foot"><?= $stats['departments'] ?> departments</span></article>
    <article class="stat-card"><div class="stat-icon amber">▣</div><span class="muted-label">APPOINTMENTS</span><strong><?= $stats['appointments'] ?></strong><span class="stat-foot"><?= $stats['confirmed'] ?> confirmed · <?= $stats['completed'] ?> completed</span></article>
    <article class="stat-card"><div class="stat-icon peach">₹</div><span class="muted-label">TOTAL REVENUE</span><strong>₹<?= number_format($stats['revenue'], 0) ?></strong><span class="stat-foot">Payments received</span></article>
</div>
<div class="dashboard-grid admin-grid">
    <section class="panel table-panel"><div class="panel-heading"><div><span class="eyebrow">ACTION REQUIRED</span><h2>Pending appointment approvals</h2></div><a href="<?= e(portal_url('admin/appointments.php')) ?>">View all →</a></div>
        <?php if ($pending): ?><div class="table-wrap"><table><thead><tr><th>Patient</th><th>Doctor</th><th>Date & time</th><th>Reason</th><th></th></tr></thead><tbody><?php foreach ($pending as $item): ?><tr><td><strong><?= e($item['patient_name']) ?></strong><small><?= e($item['registration_no']) ?></small></td><td><?= e($item['doctor_name']) ?><small><?= e($item['department'] ?? '') ?></small></td><td><?= e(date('M j · g:i A', strtotime($item['appointment_date'] . ' ' . $item['appointment_time']))) ?></td><td><?= e(mb_strimwidth($item['reason'], 0, 55, '…')) ?></td><td><a class="btn btn-small btn-soft" href="<?= e(portal_url('admin/appointments.php')) ?>">Review</a></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><div class="empty-inline">No appointment requests waiting for review.</div><?php endif; ?>
    </section>
    <section class="panel chart-panel"><div class="panel-heading"><div><span class="eyebrow">ACTIVITY</span><h2>Appointments by department</h2></div></div>
        <?php foreach ($deptStats as $department): ?><div class="chart-row"><div><span><?= e($department['name']) ?></span><strong><?= (int)$department['total'] ?></strong></div><div class="chart-track"><span style="width:<?= (int)round(((int)$department['total'] / $maxDept) * 100) ?>%"></span></div></div><?php endforeach; ?>
        <div class="revenue-foot"><span>Outstanding payments</span><strong>₹<?= number_format($stats['due'], 2) ?></strong></div>
    </section>
</div>
<div class="admin-shortcuts">
    <a class="quick-link" href="<?= e(portal_url('admin/manage_doctors.php')) ?>"><span class="quick-icon">✚</span><span><strong>Manage doctors</strong><small>Accounts, departments and fees</small></span><b>→</b></a>
    <a class="quick-link" href="<?= e(portal_url('admin/manage_patients.php')) ?>"><span class="quick-icon blue">◎</span><span><strong>Manage patients</strong><small>Search the patient directory</small></span><b>→</b></a>
    <a class="quick-link" href="<?= e(portal_url('admin/reports.php')) ?>"><span class="quick-icon peach">▤</span><span><strong>Reports</strong><small>Appointments and revenue</small></span><b>→</b></a>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
