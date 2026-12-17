<?php
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();
$pageTitle = 'Medical records';
$activePage = 'records';
$admin = in_array($user['role'], ['staff','admin'], true);
$staff = $admin || $user['role'] === 'doctor';
if ($admin) {
    $records = $pdo->query('SELECT mr.*, p.full_name AS patient_name, p.registration_no, d.full_name AS doctor_name FROM medical_records mr JOIN patients p ON p.id = mr.patient_id JOIN doctors d ON d.id = mr.doctor_id ORDER BY mr.visit_date DESC, mr.id DESC')->fetchAll();
    $patients = $pdo->query('SELECT id, full_name, registration_no FROM patients ORDER BY full_name')->fetchAll();
    $doctors = $pdo->query('SELECT id, full_name FROM doctors WHERE active = 1 ORDER BY full_name')->fetchAll();
} elseif ($user['role'] === 'doctor') {
    $stmt = $pdo->prepare('SELECT mr.*, p.full_name AS patient_name, p.registration_no, d.full_name AS doctor_name FROM medical_records mr JOIN patients p ON p.id = mr.patient_id JOIN doctors d ON d.id = mr.doctor_id WHERE mr.doctor_id = ? ORDER BY mr.visit_date DESC, mr.id DESC');
    $stmt->execute([(int)$user['doctor_id']]);
    $records = $stmt->fetchAll();
} else {
    $patientId = patient_id_for($user);
    $stmt = $pdo->prepare('SELECT mr.*, p.full_name AS patient_name, p.registration_no, d.full_name AS doctor_name FROM medical_records mr JOIN patients p ON p.id = mr.patient_id JOIN doctors d ON d.id = mr.doctor_id WHERE mr.patient_id = ? ORDER BY mr.visit_date DESC, mr.id DESC');
    $stmt->execute([$patientId]);
    $records = $stmt->fetchAll();
}
$rxStmt = $pdo->prepare('SELECT * FROM prescriptions WHERE record_id = ? ORDER BY id');
require __DIR__ . '/includes/header.php';
?>
<div class="page-title-row"><div><span class="eyebrow">YOUR HEALTH JOURNEY</span><h1>Medical records</h1><p>Visit summaries and care notes from your clinical team.</p></div></div>
<?php if ($admin): ?>
<section class="panel form-panel staff-record-form"><div class="panel-heading"><div><span class="eyebrow">CLINICAL WORKSPACE</span><h2>Add a visit record</h2><p class="panel-subtitle">Record clinical notes for a patient and optionally include a prescription.</p></div></div>
<form action="actions/medical_record.php" method="post">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="form-grid two"><label>Patient<select name="patient_id" required><option value="">Select patient</option><?php foreach ($patients as $patient): ?><option value="<?= (int)$patient['id'] ?>"><?= e($patient['full_name']) ?> · <?= e($patient['registration_no']) ?></option><?php endforeach; ?></select></label>
    <label>Doctor<select name="doctor_id" required><option value="">Select doctor</option><?php foreach ($doctors as $doctor): ?><option value="<?= (int)$doctor['id'] ?>"><?= e($doctor['full_name']) ?></option><?php endforeach; ?></select></label>
    <label>Visit date<input type="date" name="visit_date" required max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>"></label><label>Follow-up date<input type="date" name="follow_up_date" min="<?= date('Y-m-d') ?>"></label></div>
    <label>Symptoms<textarea name="symptoms" rows="2" required maxlength="3000"></textarea></label><label>Diagnosis<textarea name="diagnosis" rows="2" required maxlength="3000"></textarea></label>
    <div class="form-grid two"><label>Medicine (optional)<input name="medicine_name" maxlength="160"></label><label>Dosage instructions<input name="dosage_instructions" maxlength="500"></label></div>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Save medical record</button></div>
</form></section>
<?php endif; ?>
<section class="records-list">
<?php if (!$records): ?><div class="panel empty-state"><div>▤</div><strong>No medical records yet</strong><span>Visit summaries will be available here after your appointment.</span></div>
<?php else: foreach ($records as $record): ?>
<article class="panel record-card"><div class="record-card-top"><div class="record-mark">✚</div><div class="record-title"><span class="eyebrow"><?= e(date('F j, Y', strtotime($record['visit_date']))) ?></span><h2><?= e($record['diagnosis']) ?></h2><span><?= e($record['doctor_name']) ?><?= $staff ? ' · ' . e($record['patient_name']) . ' (' . e($record['registration_no']) . ')' : '' ?></span></div><span class="status-pill status-green">Visit record</span></div>
    <div class="record-details"><div><span class="muted-label">SYMPTOMS</span><p><?= nl2br(e($record['symptoms'])) ?></p></div><div><span class="muted-label">DIAGNOSIS</span><p><?= nl2br(e($record['diagnosis'])) ?></p></div><?php if (!empty($record['treatment'])): ?><div><span class="muted-label">TREATMENT</span><p><?= nl2br(e($record['treatment'])) ?></p></div><?php endif; ?><?php if (!empty($record['consultation_notes'])): ?><div><span class="muted-label">CONSULTATION NOTES</span><p><?= nl2br(e($record['consultation_notes'])) ?></p></div><?php endif; ?></div>
    <?php if ($record['follow_up_date']): ?><div class="follow-up">↗ Follow-up suggested: <strong><?= e(date('M j, Y', strtotime($record['follow_up_date']))) ?></strong></div><?php endif; ?>
    <?php $rxStmt->execute([(int)$record['id']]); $prescriptions = $rxStmt->fetchAll(); if ($prescriptions): ?><div class="prescription-list"><span class="muted-label">PRESCRIBED MEDICINES</span><?php foreach ($prescriptions as $prescription): ?><div class="rx-row"><strong><?= e($prescription['medicine_name']) ?></strong><span><?= e($prescription['dosage_instructions']) ?></span></div><?php if ($admin): ?><form action="actions/manage_prescription.php" method="post" class="rx-management"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="operation" value="update"><input type="hidden" name="record_id" value="<?= (int)$record['id'] ?>"><input type="hidden" name="prescription_id" value="<?= (int)$prescription['id'] ?>"><input name="medicine_name" required maxlength="160" value="<?= e($prescription['medicine_name']) ?>"><input name="dosage_instructions" required maxlength="500" value="<?= e($prescription['dosage_instructions']) ?>"><button class="text-button">Update</button></form><form action="actions/manage_prescription.php" method="post" class="inline-form delete-rx"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="operation" value="delete"><input type="hidden" name="prescription_id" value="<?= (int)$prescription['id'] ?>"><button class="text-button danger-text">Remove prescription</button></form><?php endif; ?><?php endforeach; ?></div><?php endif; ?>
    <?php if ($admin): ?><form action="actions/manage_prescription.php" method="post" class="add-rx-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="operation" value="create"><input type="hidden" name="record_id" value="<?= (int)$record['id'] ?>"><input name="medicine_name" required maxlength="160" placeholder="Add medicine"><input name="dosage_instructions" required maxlength="500" placeholder="Dosage instructions"><button class="btn btn-small btn-soft">Add prescription</button></form><?php endif; ?>
        <?php if ($admin): ?><details class="edit-record"><summary>Edit this record</summary><form action="actions/medical_record.php" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="record_id" value="<?= (int)$record['id'] ?>">
            <div class="form-grid two"><label>Patient<select name="patient_id" required><?php foreach ($patients as $patient): ?><option value="<?= (int)$patient['id'] ?>" <?= (int)$patient['id'] === (int)$record['patient_id'] ? 'selected' : '' ?>><?= e($patient['full_name']) ?> · <?= e($patient['registration_no']) ?></option><?php endforeach; ?></select></label><label>Doctor<select name="doctor_id" required><?php foreach ($doctors as $doctor): ?><option value="<?= (int)$doctor['id'] ?>" <?= (int)$doctor['id'] === (int)$record['doctor_id'] ? 'selected' : '' ?>><?= e($doctor['full_name']) ?></option><?php endforeach; ?></select></label><label>Visit date<input type="date" name="visit_date" required max="<?= date('Y-m-d') ?>" value="<?= e($record['visit_date']) ?>"></label><label>Follow-up date<input type="date" name="follow_up_date" min="<?= e($record['visit_date']) ?>" value="<?= e($record['follow_up_date'] ?? '') ?>"></label></div>
            <label>Symptoms<textarea name="symptoms" rows="2" required maxlength="3000"><?= e($record['symptoms']) ?></textarea></label><label>Diagnosis<textarea name="diagnosis" rows="2" required maxlength="3000"><?= e($record['diagnosis']) ?></textarea></label>
            <button class="btn btn-small btn-soft" type="submit">Update record</button>
        </form></details><?php endif; ?>
</article>
</section>
<?php endforeach; endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
