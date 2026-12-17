<?php
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();
$pageTitle = 'My profile';
$activePage = 'profile';
$patient = null;
if (!empty($user['patient_id'])) {
    $stmt = $pdo->prepare('SELECT * FROM patients WHERE id = ?');
    $stmt->execute([(int)$user['patient_id']]);
    $patient = $stmt->fetch();
}
require __DIR__ . '/includes/header.php';
?>
<div class="page-title-row"><div><span class="eyebrow">YOUR ACCOUNT</span><h1>My profile</h1><p>Keep your contact and personal information up to date.</p></div></div>
<?php if ($patient): ?>
<div class="profile-layout"><section class="panel profile-summary"><div class="profile-avatar"><?= e(strtoupper(substr($patient['full_name'], 0, 1))) ?></div><h2><?= e($patient['full_name']) ?></h2><span class="status-pill status-green">Patient</span><div class="profile-reg"><span class="muted-label">REGISTRATION NUMBER</span><strong class="mono"><?= e($patient['registration_no']) ?></strong></div><div class="profile-joined"><span>Member since</span><strong><?= e(date('F Y', strtotime($patient['created_at']))) ?></strong></div></section>
<section class="panel form-panel"><div class="panel-heading"><div><span class="eyebrow">PERSONAL DETAILS</span><h2>Edit profile</h2></div></div>
<form action="actions/update_profile.php" method="post" class="validate-form">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="form-grid two"><label>Full name<input name="full_name" required maxlength="120" value="<?= e($patient['full_name']) ?>"></label><label>Email address<input name="email" type="email" required maxlength="190" value="<?= e($patient['email']) ?>"></label>
    <label>Mobile number<input name="mobile" type="tel" required pattern="[0-9+() -]{7,20}" value="<?= e($patient['mobile']) ?>"></label><label>Emergency contact<input name="emergency_contact" required type="tel" pattern="[0-9+() -]{7,20}" value="<?= e($patient['emergency_contact']) ?>"></label>
    <label>Date of birth<input name="date_of_birth" type="date" required max="<?= date('Y-m-d') ?>" value="<?= e($patient['date_of_birth']) ?>"></label><label>Gender<select name="gender" required><?php foreach (['Female','Male','Other','Prefer not to say'] as $gender): ?><option <?= $patient['gender'] === $gender ? 'selected' : '' ?>><?= e($gender) ?></option><?php endforeach; ?></select></label>
    <label>Blood group<select name="blood_group"><?php foreach (['Unknown','A+','A-','B+','B-','AB+','AB-','O+','O-'] as $group): ?><option <?= $patient['blood_group'] === $group ? 'selected' : '' ?>><?= e($group) ?></option><?php endforeach; ?></select></label>
    <label>Patient type<select name="patient_type"><?php foreach (['General','Insurance','Corporate'] as $type): ?><option <?= $patient['patient_type'] === $type ? 'selected' : '' ?>><?= e($type) ?></option><?php endforeach; ?></select></label></div>
    <label>Address<textarea name="address" required rows="3" maxlength="1000"><?= e($patient['address']) ?></textarea></label>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Save changes</button></div>
</form></section></div>
<?php else: ?><section class="panel profile-summary"><h2><?= e($user['name']) ?></h2><p><?= e($user['email']) ?></p><span class="status-pill status-green"><?= e(ucfirst($user['role'])) ?> account</span></section><?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
