<?php
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();
$pageTitle = 'Prescriptions';
$activePage = 'prescriptions';
if (in_array($user['role'], ['staff','admin'], true)) {
    $stmt = $pdo->query('SELECT pr.*, mr.patient_id, mr.visit_date, mr.diagnosis, p.full_name AS patient_name, d.full_name AS doctor_name FROM prescriptions pr JOIN medical_records mr ON mr.id = pr.record_id JOIN patients p ON p.id = mr.patient_id JOIN doctors d ON d.id = mr.doctor_id ORDER BY pr.created_at DESC');
    $prescriptions = $stmt->fetchAll();
} elseif ($user['role'] === 'doctor') {
    $stmt = $pdo->prepare('SELECT pr.*, mr.patient_id, mr.visit_date, mr.diagnosis, p.full_name AS patient_name, d.full_name AS doctor_name FROM prescriptions pr JOIN medical_records mr ON mr.id = pr.record_id JOIN patients p ON p.id = mr.patient_id JOIN doctors d ON d.id = mr.doctor_id WHERE mr.doctor_id = ? ORDER BY pr.created_at DESC');
    $stmt->execute([(int)$user['doctor_id']]);
    $prescriptions = $stmt->fetchAll();
} else {
    $patientId = patient_id_for($user);
    $stmt = $pdo->prepare('SELECT pr.*, mr.visit_date, mr.diagnosis, d.full_name AS doctor_name FROM prescriptions pr JOIN medical_records mr ON mr.id = pr.record_id JOIN doctors d ON d.id = mr.doctor_id WHERE mr.patient_id = ? ORDER BY pr.created_at DESC');
    $stmt->execute([$patientId]);
    $prescriptions = $stmt->fetchAll();
}
require __DIR__ . '/includes/header.php';
?>
<div class="page-title-row"><div><span class="eyebrow">MEDICINE & CARE INSTRUCTIONS</span><h1>Prescriptions</h1><p>Medication instructions issued during your visits.</p></div></div>
<section class="prescription-grid"><?php if (!$prescriptions): ?><div class="panel empty-state"><div>✚</div><strong>No prescriptions available</strong><span>Prescriptions from your visits will appear here.</span></div><?php else: foreach ($prescriptions as $prescription): ?>
<article class="panel rx-card"><div class="rx-card-top"><span class="rx-symbol">Rx</span><span class="eyebrow"><?= e(date('M j, Y', strtotime($prescription['visit_date']))) ?></span></div><h2><?= e($prescription['medicine_name']) ?></h2><div class="dosage-box"><span class="muted-label">DOSAGE INSTRUCTIONS</span><p><?= e($prescription['dosage_instructions']) ?></p><?php if (!empty($prescription['frequency'])): ?><p><strong>Frequency:</strong> <?= e($prescription['frequency']) ?><?php if (!empty($prescription['duration'])): ?> · <?= e($prescription['duration']) ?><?php endif; ?></p><?php endif; ?><?php if (!empty($prescription['instructions'])): ?><p><?= e($prescription['instructions']) ?></p><?php endif; ?></div><div class="rx-meta"><strong><?= e($prescription['doctor_name']) ?></strong><span><?= e($prescription['diagnosis']) ?></span><?php if (isset($prescription['patient_name'])): ?><span>Patient: <?= e($prescription['patient_name']) ?></span><?php endif; ?></div></article>
<?php endforeach; endif; ?></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
