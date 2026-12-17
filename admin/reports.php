<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$pageTitle = 'Reports';
$activePage = 'reports';
$metrics = [
    'patients' => (int)$pdo->query('SELECT COUNT(*) FROM patients')->fetchColumn(),
    'doctors' => (int)$pdo->query('SELECT COUNT(*) FROM doctors WHERE active = 1')->fetchColumn(),
    'appointments' => (int)$pdo->query('SELECT COUNT(*) FROM appointments')->fetchColumn(),
    'pending_appointments' => (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'Pending'")->fetchColumn(),
];
$billing = $pdo->query('SELECT COALESCE(SUM(total_amount),0) AS billed, COALESCE(SUM(amount_paid),0) AS paid FROM bills')->fetch();
$statusCounts = $pdo->query('SELECT status, COUNT(*) AS total FROM appointments GROUP BY status ORDER BY total DESC')->fetchAll();
$deptStats = $pdo->query('SELECT dep.name, COUNT(a.id) AS appointments FROM departments dep LEFT JOIN doctors d ON d.department_id = dep.id LEFT JOIN appointments a ON a.doctor_id = d.id GROUP BY dep.id ORDER BY appointments DESC, dep.name')->fetchAll();
$monthly = $pdo->query("SELECT DATE_FORMAT(appointment_date, '%Y-%m') AS month, COUNT(*) AS total FROM appointments WHERE appointment_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY month ORDER BY month")->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="page-title-row"><div><span class="eyebrow">HOSPITAL OVERVIEW</span><h1>Operational reports</h1><p>Live totals and appointment activity from the hospital database.</p></div></div>
<div class="stats-grid"><article class="stat-card"><span>Registered patients</span><strong><?= number_format($metrics['patients']) ?></strong></article><article class="stat-card"><span>Active doctors</span><strong><?= number_format($metrics['doctors']) ?></strong></article><article class="stat-card"><span>Total appointments</span><strong><?= number_format($metrics['appointments']) ?></strong></article><article class="stat-card"><span>Awaiting approval</span><strong><?= number_format($metrics['pending_appointments']) ?></strong></article></div>
<div class="dashboard-grid"><section class="panel table-panel"><div class="panel-heading"><div><span class="eyebrow">FINANCIAL SUMMARY</span><h2>Bill collection</h2></div></div><div class="report-finance"><div><span>Total billed</span><strong>₹<?= number_format((float)$billing['billed'], 2) ?></strong></div><div><span>Payments received</span><strong>₹<?= number_format((float)$billing['paid'], 2) ?></strong></div><div><span>Outstanding</span><strong>₹<?= number_format(max(0, (float)$billing['billed'] - (float)$billing['paid']), 2) ?></strong></div></div></section>
<section class="panel table-panel"><div class="panel-heading"><div><span class="eyebrow">APPOINTMENTS</span><h2>By status</h2></div></div><?php if ($statusCounts): ?><div class="report-status-list"><?php foreach ($statusCounts as $row): ?><div><span><?= e($row['status']) ?></span><strong><?= number_format((int)$row['total']) ?></strong></div><?php endforeach; ?></div><?php else: ?><div class="empty-inline">No appointment data yet.</div><?php endif; ?></section></div>
<div class="dashboard-grid"><section class="panel table-panel"><div class="panel-heading"><div><span class="eyebrow">DEPARTMENT ACTIVITY</span><h2>Appointments by department</h2></div></div><div class="table-wrap"><table><thead><tr><th>Department</th><th>Appointments</th></tr></thead><tbody><?php foreach ($deptStats as $row): ?><tr><td><?= e($row['name']) ?></td><td><?= number_format((int)$row['appointments']) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<section class="panel table-panel"><div class="panel-heading"><div><span class="eyebrow">RECENT ACTIVITY</span><h2>Last six months</h2></div></div><?php if ($monthly): ?><div class="report-status-list"><?php foreach ($monthly as $row): ?><div><span><?= e(date('F Y', strtotime($row['month'] . '-01'))) ?></span><strong><?= number_format((int)$row['total']) ?></strong></div><?php endforeach; ?></div><?php else: ?><div class="empty-inline">No recent appointment data.</div><?php endif; ?></section></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
