<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();
$pageTitle = 'Register patient';
$activePage = 'profile';
require __DIR__ . '/includes/header.php';
?>
<div class="page-title-row"><div><span class="eyebrow">PATIENT SERVICES</span><h1>Patient registration</h1><p>Create a patient record in the hospital system.</p></div></div>
<section class="panel form-panel">
    <div class="panel-heading"><div><span class="eyebrow">NEW PATIENT</span><h2>Patient information</h2><p class="panel-subtitle">A unique registration number is generated when this record is saved.</p></div></div>
    <form action="actions/register_patient.php" method="post" class="validate-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="form-grid two"><label>Full name<input name="full_name" required maxlength="120"></label><label>Date of birth<input name="date_of_birth" type="date" required max="<?= date('Y-m-d') ?>"></label>
        <label>Gender<select name="gender" required><option value="">Select</option><option>Female</option><option>Male</option><option>Other</option><option>Prefer not to say</option></select></label><label>Email<input name="email" type="email" required maxlength="190"></label>
        <label>Mobile<input name="mobile" type="tel" required pattern="[0-9+() -]{7,20}"></label><label>Emergency contact<input name="emergency_contact" required type="tel" pattern="[0-9+() -]{7,20}"></label>
        <label>Blood group<select name="blood_group"><?php foreach (['Unknown','A+','A-','B+','B-','AB+','AB-','O+','O-'] as $group): ?><option><?= e($group) ?></option><?php endforeach; ?></select></label><label>Patient type<select name="patient_type"><option>General</option><option>Insurance</option><option>Corporate</option></select></label></div>
        <label>Address<textarea name="address" required rows="3" maxlength="1000"></textarea></label>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Save patient record</button></div>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
