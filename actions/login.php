<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('../login.php');
verify_csrf();
$expectedRole = (string)($_POST['expected_role'] ?? '');
if (!in_array($expectedRole, ['patient', 'doctor', 'admin'], true)) {
    flash('Choose a sign-in portal and try again.', 'error');
    go('../login.php');
}
$email = strtolower(trim((string)($_POST['email'] ?? '')));
$password = (string)($_POST['password'] ?? '');
$stmt = $pdo->prepare('SELECT id, patient_id, doctor_id, name, email, password_hash, role, is_active FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch();
if (!$user || !password_verify($password, $user['password_hash']) || !(bool)$user['is_active']) {
    flash('Email or password is incorrect, or this account is inactive.', 'error');
    go('../' . $expectedRole . '_login.php');
}
$roleMatches = $expectedRole === 'admin'
    ? in_array($user['role'], ['admin', 'staff'], true)
    : $user['role'] === $expectedRole;
if (!$roleMatches || ($expectedRole === 'doctor' && empty($user['doctor_id'])) || ($expectedRole === 'patient' && empty($user['patient_id']))) {
    flash('This account does not have access to that sign-in portal.', 'error');
    go('../' . $expectedRole . '_login.php');
}
if ($expectedRole === 'doctor') {
    $stmt = $pdo->prepare('SELECT active FROM doctors WHERE id = ?');
    $stmt->execute([(int)$user['doctor_id']]);
    if (!(int)$stmt->fetchColumn()) {
        flash('This doctor profile is inactive.', 'error');
        go('../doctor_login.php');
    }
}
session_regenerate_id(true);
unset($user['password_hash']);
$_SESSION['user'] = $user;
go('../' . role_home($user['role']));
