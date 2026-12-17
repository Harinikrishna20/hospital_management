<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_doctor();
$stmt = $pdo->prepare('SELECT d.*, dep.name AS department FROM doctors d LEFT JOIN departments dep ON dep.id = d.department_id WHERE d.id = ? AND d.active = 1');
$stmt->execute([(int)$user['doctor_id']]);
$doctor = $stmt->fetch();
if (!$doctor) { http_response_code(403); exit('This doctor profile is inactive.'); }
$pageTitle = 'My profile';
$activePage = 'profile';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-title-row"><div><span class="eyebrow">DOCTOR ACCOUNT</span><h1>My profile</h1><p>Your hospital directory and login details.</p></div></div>
<div class="profile-layout"><section class="panel profile-summary"><div class="profile-avatar"><?= e(strtoupper(substr($doctor['full_name'], 0, 1))) ?></div><h2><?= e($doctor['full_name']) ?></h2><span class="status-pill status-green">Doctor</span><div class="profile-reg"><span class="muted-label">DEPARTMENT</span><strong><?= e($doctor['department'] ?? 'Unassigned') ?></strong></div><div class="profile-joined"><span>Specialization</span><strong><?= e($doctor['specialization']) ?></strong></div></section><section class="panel table-panel"><div class="panel-heading"><div><span class="eyebrow">DIRECTORY DETAILS</span><h2>Professional information</h2></div></div><div class="consult-detail"><span>Login email</span><strong><?= e($user['email']) ?></strong></div><div class="consult-detail"><span>Mobile</span><strong><?= e($doctor['mobile'] ?? 'Not provided') ?></strong></div><div class="consult-detail"><span>Qualification</span><strong><?= e($doctor['qualification'] ?? 'Not provided') ?></strong></div><div class="consult-detail"><span>Experience</span><strong><?= (int)$doctor['experience_years'] ?> years</strong></div><div class="consult-detail"><span>Consultation fee</span><strong>₹<?= number_format((float)$doctor['consultation_fee'], 2) ?></strong></div><p class="panel-subtitle">To update directory information, contact hospital administration.</p></section></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
