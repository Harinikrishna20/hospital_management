<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$pageTitle = 'Appointment approvals';
$activePage = 'appointments';
$status = trim((string)($_GET['status'] ?? 'Pending'));
$validStatus = ['Pending','Confirmed','Rejected','Completed','Cancelled','All'];
if (!in_array($status, $validStatus, true)) $status = 'Pending';
$sql = 'SELECT a.*, p.full_name AS patient_name, p.registration_no, d.full_name AS doctor_name, dep.name AS department FROM appointments a JOIN patients p ON p.id = a.patient_id JOIN doctors d ON d.id = a.doctor_id LEFT JOIN departments dep ON dep.id = d.department_id';
if ($status === 'All') {
    $appointments = $pdo->query($sql . ' ORDER BY a.created_at DESC LIMIT 200')->fetchAll();
} else {
    $stmt = $pdo->prepare($sql . ' WHERE a.status = ? ORDER BY a.created_at DESC LIMIT 200');
    $stmt->execute([$status]);
    $appointments = $stmt->fetchAll();
}
require __DIR__ . '/../includes/header.php';
?>
<div class="page-title-row"><div><span class="eyebrow">ADMINISTRATION</span><h1>Appointment approvals</h1><p>Review new requests. Doctors and patients cannot change approval status.</p></div></div>
<div class="filter-pills"><?php foreach ($validStatus as $filter): ?><a class="<?= $status === $filter ? 'selected' : '' ?>" href="<?= e(portal_url('admin/appointments.php?status=' . $filter)) ?>"><?= e($filter === 'All' ? 'All appointments' : $filter) ?></a><?php endforeach; ?></div>
<section class="panel table-panel"><div class="panel-heading"><div><span class="eyebrow"><?= e(strtoupper($status)) ?> QUEUE</span><h2><?= count($appointments) ?> appointment<?= count($appointments) === 1 ? '' : 's' ?></h2></div></div>
<?php if ($appointments): ?><div class="table-wrap"><table><thead><tr><th>Patient</th><th>Doctor / department</th><th>Date & time</th><th>Reason</th><th>Status</th><th>Decision</th></tr></thead><tbody>
<?php foreach ($appointments as $appointment): ?><tr><td><strong><?= e($appointment['patient_name']) ?></strong><small><?= e($appointment['registration_no']) ?></small></td><td><strong><?= e($appointment['doctor_name']) ?></strong><small><?= e($appointment['department'] ?: 'Department not assigned') ?></small></td><td><?= e(date('M j, Y', strtotime($appointment['appointment_date']))) ?><small><?= e(date('g:i A', strtotime($appointment['appointment_time']))) ?></small></td><td><?= e($appointment['reason']) ?></td><td><span class="status-pill status-<?= strtolower($appointment['status']) ?>"><?= e($appointment['status']) ?></span><?php if ($appointment['rejection_remarks']): ?><small><?= e($appointment['rejection_remarks']) ?></small><?php endif; ?></td><td><?php if ($appointment['status'] === 'Pending'): ?><form class="decision-form" action="<?= e(portal_url('actions/admin_appointment_decision.php')) ?>" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="appointment_id" value="<?= (int)$appointment['id'] ?>"><button class="btn btn-small btn-primary" name="decision" value="approve" type="submit">Approve</button><button class="btn btn-small btn-danger" name="decision" value="reject" type="submit">Reject</button><input name="remarks" maxlength="500" placeholder="Rejection note (optional)" aria-label="Rejection note"></form><?php else: ?>—<?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php else: ?><div class="empty-state compact"><div>▣</div><strong>No appointments in this view</strong><span>New patient requests will be listed here.</span></div><?php endif; ?></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
