<?php
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_patient();
$patientId = patient_id_for($user);
$pageTitle = 'Appointments';
$activePage = 'appointments';
$departments = $pdo->query('SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name')->fetchAll();
$stmt = $pdo->prepare('SELECT a.*, d.full_name AS doctor_name, d.specialization, d.consultation_fee, dep.name AS department FROM appointments a JOIN doctors d ON d.id = a.doctor_id LEFT JOIN departments dep ON dep.id = d.department_id WHERE a.patient_id = ? ORDER BY a.created_at DESC');
$stmt->execute([$patientId]);
$appointments = $stmt->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<div class="page-title-row"><div><span class="eyebrow">PATIENT PORTAL</span><h1>Appointments</h1><p>Choose an available doctor and request a visit. Administration confirms your appointment.</p></div></div>
<div class="appointment-layout">
    <section class="panel booking-panel" id="book-visit"><div class="panel-heading"><div><span class="eyebrow">REQUEST A VISIT</span><h2>Book an appointment</h2><p class="panel-subtitle">Only dates and time slots entered by doctors are shown.</p></div></div>
        <?php if ($departments): ?><form id="appointment-form" action="<?= e(portal_url('actions/book_appointment.php')) ?>" method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label>Department<select id="department-select" name="department_id" required><option value="">Select a department</option><?php foreach ($departments as $department): ?><option value="<?= (int)$department['id'] ?>"><?= e($department['name']) ?></option><?php endforeach; ?></select></label>
            <label>Doctor<select name="doctor_id" id="doctor-select" required disabled><option value="">Select a department first</option></select></label>
            <div class="form-grid two"><label>Available date<select name="appointment_date" id="availability-date" required disabled><option value="">Select a doctor first</option></select></label><label>Available time<select name="availability_id" id="time-select" required disabled><option value="">Select a date first</option></select></label></div>
            <label>Reason for consultation<textarea name="reason" required maxlength="500" rows="3" placeholder="Briefly describe your symptoms or reason for the visit"></textarea></label>
            <div class="booking-note" id="doctor-fee">Select a doctor to see their specialization and consultation fee.</div>
            <button type="submit" class="btn btn-primary">Submit appointment request <span>→</span></button>
        </form><?php else: ?><div class="empty-state compact"><div>✚</div><strong>No departments available</strong><span>Hospital administration has not configured any departments.</span></div><?php endif; ?>
    </section>
    <aside class="booking-aside"><div class="info-card"><div class="info-icon">✦</div><h3>How booking works</h3><p>Your request reserves the selected slot while it is reviewed. Hospital administration approves or rejects each request. Rejected requests release their slot.</p><div class="info-divider"></div><div class="info-stat"><strong><?= count($appointments) ?></strong><span>Appointments on your account</span></div></div>
        <div class="doctor-list panel"><div class="panel-heading"><div><span class="eyebrow">AVAILABLE SPECIALISTS</span><h2>Doctors</h2></div></div><div id="doctor-cards"><span class="muted">Choose a department to browse doctors.</span></div></div>
    </aside>
</div>
<section class="panel table-panel"><div class="panel-heading"><div><span class="eyebrow">YOUR VISITS</span><h2>Appointment history</h2></div></div>
    <?php if ($appointments): ?><div class="table-wrap"><table><thead><tr><th>Doctor</th><th>Date & time</th><th>Reference</th><th>Status</th><th>Decision note</th><th></th></tr></thead><tbody>
    <?php foreach ($appointments as $appointment): ?><tr><td><strong><?= e($appointment['doctor_name']) ?></strong><small><?= e($appointment['department'] ?: $appointment['specialization']) ?></small></td><td><?= e(date('M j, Y', strtotime($appointment['appointment_date']))) ?><small><?= e(date('g:i A', strtotime($appointment['appointment_time']))) ?></small></td><td class="mono"><?= e($appointment['reference_no']) ?></td><td><span class="status-pill status-<?= strtolower($appointment['status']) ?>"><?= e($appointment['status']) ?></span></td><td><?= e($appointment['rejection_remarks'] ?? '') ?></td><td><?php if (in_array($appointment['status'], ['Pending','Confirmed'], true) && ($appointment['appointment_date'] > date('Y-m-d') || ($appointment['appointment_date'] === date('Y-m-d') && $appointment['appointment_time'] > date('H:i:s')))): ?><form class="inline-form cancel-appointment" action="<?= e(portal_url('actions/cancel_appointment.php')) ?>" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="appointment_id" value="<?= (int)$appointment['id'] ?>"><button class="text-button" type="submit">Cancel</button></form><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php else: ?><div class="empty-state compact"><div>▣</div><strong>No appointments yet</strong><span>Requests and approval status will appear here.</span></div><?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
