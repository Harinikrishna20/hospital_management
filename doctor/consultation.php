<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_doctor();
$appointmentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$stmt = $pdo->prepare("SELECT a.*, p.full_name AS patient_name, p.registration_no, p.date_of_birth, p.gender, p.blood_group, p.mobile, p.emergency_contact, d.full_name AS doctor_name FROM appointments a JOIN patients p ON p.id = a.patient_id JOIN doctors d ON d.id = a.doctor_id WHERE a.id = ? AND a.doctor_id = ? AND a.status = 'Confirmed'");
$stmt->execute([$appointmentId ?: 0, (int)$user['doctor_id']]);
$appointment = $stmt->fetch();
if (!$appointment) { http_response_code(404); exit('Confirmed appointment not found for this doctor.'); }
$stmt = $pdo->prepare('SELECT mr.*, pr.medicine_name, pr.dosage_instructions, pr.frequency, pr.duration, pr.instructions FROM medical_records mr LEFT JOIN prescriptions pr ON pr.record_id = mr.id WHERE mr.patient_id = ? ORDER BY mr.visit_date DESC LIMIT 10');
$stmt->execute([(int)$appointment['patient_id']]);
$history = $stmt->fetchAll();
$pageTitle = 'Patient consultation';
$activePage = 'appointments';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-title-row"><div><span class="eyebrow">DOCTOR CONSULTATION</span><h1><?= e($appointment['patient_name']) ?></h1><p><?= e($appointment['registration_no']) ?> · Appointment <?= e($appointment['reference_no']) ?></p></div><a class="btn btn-soft" href="<?= e(portal_url('doctor/appointment_list.php')) ?>">← Back to appointments</a></div>
<div class="dashboard-grid">
    <section class="panel consultation-patient"><div class="panel-heading"><div><span class="eyebrow">PATIENT DETAILS</span><h2>Visit information</h2></div><span class="status-pill status-confirmed">Confirmed</span></div>
        <div class="consult-detail"><span>Visit date</span><strong><?= e(date('M j, Y · g:i A', strtotime($appointment['appointment_date'] . ' ' . $appointment['appointment_time']))) ?></strong></div>
        <div class="consult-detail"><span>Patient ID</span><strong class="mono"><?= e($appointment['registration_no']) ?></strong></div>
        <div class="consult-detail"><span>Date of birth / gender</span><strong><?= e(date('M j, Y', strtotime($appointment['date_of_birth']))) ?> · <?= e($appointment['gender']) ?></strong></div>
        <div class="consult-detail"><span>Blood group</span><strong><?= e($appointment['blood_group']) ?></strong></div>
        <div class="consult-detail"><span>Contact</span><strong><?= e($appointment['mobile']) ?></strong></div>
        <div class="consult-reason"><span class="muted-label">PATIENT-REPORTED SYMPTOMS / REASON</span><p><?= nl2br(e($appointment['reason'])) ?></p></div>
    </section>
    <section class="panel form-panel"><div class="panel-heading"><div><span class="eyebrow">CLINICAL NOTES</span><h2>Complete consultation</h2></div></div>
        <form action="<?= e(portal_url('actions/doctor_complete_consultation.php')) ?>" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="appointment_id" value="<?= (int)$appointment['id'] ?>">
            <label>Diagnosis<textarea name="diagnosis" required maxlength="3000" rows="2"></textarea></label>
            <label>Treatment<textarea name="treatment" required maxlength="3000" rows="2"></textarea></label>
            <label>Consultation notes<textarea name="consultation_notes" maxlength="3000" rows="2"></textarea></label>
            <label>Follow-up date<input type="date" name="follow_up_date" min="<?= date('Y-m-d') ?>"></label>
            <div class="form-grid two"><label>Medicine (optional)<input name="medicine_name" maxlength="160"></label><label>Dosage<input name="dosage_instructions" maxlength="500"></label><label>Frequency<input name="frequency" maxlength="80" placeholder="e.g. twice daily"></label><label>Duration<input name="duration" maxlength="100" placeholder="e.g. 5 days"></label></div>
            <label>Medicine instructions<textarea name="instructions" maxlength="500" rows="2"></textarea></label>
            <button class="btn btn-primary" type="submit">Save record & complete visit</button>
        </form>
    </section>
</div>
<section class="panel table-panel"><div class="panel-heading"><div><span class="eyebrow">AUTHORIZED HISTORY</span><h2>Previous visits and prescriptions</h2></div></div><?php if ($history): ?><div class="table-wrap"><table><thead><tr><th>Visit date</th><th>Diagnosis</th><th>Treatment</th><th>Medicine</th></tr></thead><tbody><?php foreach ($history as $item): ?><tr><td><?= e(date('M j, Y', strtotime($item['visit_date']))) ?></td><td><?= e($item['diagnosis']) ?></td><td><?= e($item['treatment'] ?? '') ?></td><td><?= e($item['medicine_name'] ?? '—') ?><?php if ($item['frequency']): ?><small><?= e($item['frequency']) ?> · <?= e($item['duration'] ?? '') ?></small><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><div class="empty-inline">No previous visit records found for this patient.</div><?php endif; ?></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
