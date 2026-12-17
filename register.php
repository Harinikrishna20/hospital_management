<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (current_user()) go('dashboard.php');
$pageTitle = 'Create account';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
    <div class="auth-intro"><span class="eyebrow">WELCOME TO MEDICARE</span><h1>Your care,<br>all in one place.</h1><p>Create a secure patient account to manage appointments, view prescriptions and keep track of your care.</p><div class="trust-line">🔒 &nbsp;Your health information is private and protected</div></div>
    <div class="form-card auth-card">
        <div class="section-heading"><span class="eyebrow">GET STARTED</span><h2>Create your account</h2><p>Already registered? <a href="login.php">Sign in</a></p></div>
        <form action="actions/register.php" method="post" class="validate-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label>Full name<input name="full_name" required maxlength="120" autocomplete="name" placeholder="Your full name"></label>
            <div class="form-grid two">
                <label>Date of birth<input name="date_of_birth" type="date" required max="<?= date('Y-m-d') ?>"></label>
                <label>Gender<select name="gender" required><option value="">Select</option><option>Female</option><option>Male</option><option>Other</option><option>Prefer not to say</option></select></label>
            </div>
            <div class="form-grid two"><label>Email address<input name="email" type="email" required maxlength="190" autocomplete="email" placeholder="you@example.com"></label>
            <label>Mobile number<input name="mobile" type="tel" required pattern="[0-9+() -]{7,20}" placeholder="+91 98765 43210"></label></div>
            <label>Password<input name="password" type="password" required minlength="10" autocomplete="new-password" placeholder="At least 10 characters"></label>
            <div class="form-grid two">
                <label>Blood group<select name="blood_group"><option>Unknown</option><?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $group): ?><option><?= e($group) ?></option><?php endforeach; ?></select></label>
                <label>Emergency contact<input name="emergency_contact" required type="tel" pattern="[0-9+() -]{7,20}" placeholder="Contact number"></label>
            </div>
            <label>Address<textarea name="address" required rows="2" maxlength="1000" placeholder="Street, city, postal code"></textarea></label>
            <label>Patient type<select name="patient_type"><option>General</option><option>Insurance</option><option>Corporate</option></select></label>
            <button class="btn btn-primary btn-block" type="submit">Create patient account <span>→</span></button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
