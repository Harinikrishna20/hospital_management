<?php
require_once __DIR__ . '/bootstrap.php';
if (current_user()) go(role_home(current_user()['role']));
$pageTitle = $pageTitle ?? 'Sign in';
$expectedRole = $expectedRole ?? 'patient';
require __DIR__ . '/header.php';
?>
<div class="auth-wrap login-wrap">
    <div class="auth-intro"><span class="eyebrow">MEDICARE SMART HOSPITAL</span><h1><?= e($loginHeading ?? 'Welcome back.') ?></h1><p><?= e($loginDescription ?? 'Sign in to access your secure hospital portal.') ?></p><div class="trust-line">🔒 &nbsp;Secure access to your MediCare workspace</div></div>
    <div class="form-card auth-card login-card">
        <div class="section-heading"><span class="eyebrow"><?= e(strtoupper($expectedRole)) ?> PORTAL</span><h2>Sign in</h2><p>Use the email and password associated with your account.</p></div>
        <form action="<?= e(portal_url('actions/login.php')) ?>" method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="expected_role" value="<?= e($expectedRole) ?>">
            <label>Email address<input name="email" type="email" required autocomplete="username" placeholder="you@example.com"></label>
            <label>Password<input name="password" type="password" required autocomplete="current-password" placeholder="Your password"></label>
            <button class="btn btn-primary btn-block" type="submit">Sign in to <?= e(ucfirst($expectedRole)) ?> portal <span>→</span></button>
        </form>
        <?php if ($expectedRole === 'patient'): ?><p class="auth-bottom">New patient? <a href="<?= e(portal_url('register.php')) ?>">Create patient account</a></p><?php endif; ?>
        <p class="auth-bottom"><a href="<?= e(portal_url('login.php')) ?>">← Choose another portal</a></p>
    </div>
</div>
<?php require __DIR__ . '/footer.php'; ?>
