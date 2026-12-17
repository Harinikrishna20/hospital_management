<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_doctor();
$pageTitle = 'My appointments';
$activePage = 'appointments';
$status = trim((string)($_GET['status'] ?? 'All'));
$validStatus = ['All','Pending','Confirmed','Completed','Rejected','Cancelled'];
if (!in_array($status, $validStatus, true)) $status = 'All';
$sql = 'SELECT a.*, p.full_name AS patient_name, p.registration_no, p.mobile, p.date_of_birth FROM appointments a JOIN patients p ON p.id = a.patient_id WHERE a.doctor_id = ?';
if ($status === 'All') {
    $stmt = $pdo->prepare($sql . ' ORDER BY a.appointment_date DESC, a.appointment_time DESC LIMIT 200');
    $stmt->execute([(int)$user['doctor_id']]);
} else {
    $stmt = $pdo->prepare($sql . ' AND a.status = ? ORDER BY a.appointment_date DESC, a.appointment_time DESC LIMIT 200');
    $stmt->execute([(int)$user['doctor_id'], $status]);
}
$appointments = $stmt->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="page-title-row"><div><span class="eyebrow">DOCTOR PORTAL</span><h1>My appointments</h1><p>Only appointments assigned to your doctor profile are shown. Admin controls approval.</p></div></div>
<div class="filter-pills"><?php foreach ($validStatus as $filter): ?><a class="<?= $status === $filter ? 'selected' : '' ?>" href="<?= e(portal_url('doctor/appointment_list.php?status=' . $filter)) ?>"><?= e($filter) ?></a><?php endforeach; ?></div>
<section class="panel table-panel"><div class="panel-heading"><div><span class="eyebrow">YOUR SCHEDULE</span><h2><?= count($appointments) ?> appointment<?= count($appointments) === 1 ? '' : 's' ?></h2></div></div>
<?php if ($appointments): ?><div class="table-wrap"><table><thead><tr><th>Patient</th><th>Date & time</th><th>Reference</th><th>Patient reason</th><th>Status</th><th>Consultation</th></tr></thead><tbody><?php foreach ($appointments as $appointment): ?><tr><td><strong><?= e($appointment['patient_name']) ?></strong><small><?= e($appointment['registration_no']) ?></small></td><td><?= e(date('M j, Y', strtotime($appointment['appointment_date']))) ?><small><?= e(date('g:i A', strtotime($appointment['appointment_time']))) ?></small></td><td class="mono"><?= e($appointment['reference_no']) ?></td><td><?= e($appointment['reason']) ?></td><td><span class="status-pill status-<?= strtolower($appointment['status']) ?>"><?= e($appointment['status']) ?></span></td><td><?php if ($appointment['status'] === 'Confirmed' && $appointment['appointment_date'] <= date('Y-m-d')): ?><a class="btn btn-small btn-soft" href="<?= e(portal_url('doctor/consultation.php?id=' . (int)$appointment['id'])) ?>">Open visit</a><?php elseif ($appointment['status'] === 'Completed'): ?><a href="<?= e(portal_url('medical_records.php')) ?>">View record</a><?php else: ?>—<?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><div class="empty-state compact"><div>▣</div><strong>No appointments in this view</strong></div><?php endif; ?></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
