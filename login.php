<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (current_user()) go(role_home(current_user()['role']));
$pageTitle = 'Sign in';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap role-chooser">
    <div class="auth-intro"><span class="eyebrow">MEDICARE SMART HOSPITAL</span><h1>Care, connected across every role.</h1><p>Choose your secure sign-in portal to continue.</p></div>
    <div class="role-card-grid">
        <a class="role-card" href="patient_login.php"><span class="role-card-icon patient-icon">◎</span><strong>Patient portal</strong><small>Appointments, records and billing</small><span class="role-card-arrow">→</span></a>
        <a class="role-card" href="doctor_login.php"><span class="role-card-icon doctor-icon">✚</span><strong>Doctor portal</strong><small>Consultations and availability</small><span class="role-card-arrow">→</span></a>
        <a class="role-card" href="admin_login.php"><span class="role-card-icon admin-icon">▦</span><strong>Administration</strong><small>Hospital operations and approvals</small><span class="role-card-arrow">→</span></a>
        <p class="role-register">New patient? <a href="register.php">Create an account</a></p>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
