<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('../admin/manage_patients.php');
verify_csrf();
$patientId = filter_var($_POST['patient_id'] ?? '', FILTER_VALIDATE_INT);
$operation = (string)($_POST['operation'] ?? 'toggle');
if ($operation === 'create_login') {
    $password = (string)($_POST['password'] ?? '');
    if (!$patientId || strlen($password) < 12 || strlen($password) > 4096) {
        flash('A patient and initial password of at least 12 characters are required.', 'error');
        go('../admin/manage_patients.php');
    }
    $stmt = $pdo->prepare('SELECT full_name, email FROM patients WHERE id = ?');
    $stmt->execute([$patientId]);
    $patient = $stmt->fetch();
    if (!$patient) {
        flash('Patient record not found.', 'error');
        go('../admin/manage_patients.php');
    }
    try {
        $stmt = $pdo->prepare("INSERT INTO users (patient_id, name, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, 'patient', 1)");
        $stmt->execute([$patientId, $patient['full_name'], $patient['email'], password_hash($password, PASSWORD_DEFAULT)]);
    } catch (PDOException $exception) {
        if ($exception->getCode() === '23000') {
            flash('A login already exists for this patient or the email is already in use.', 'error');
            go('../admin/manage_patients.php');
        }
        throw $exception;
    }
    audit($pdo, (int)$admin['id'], 'patient_login_created', 'patient', $patientId);
    flash('Patient login created. Share the temporary password securely with the patient.');
    go('../admin/manage_patients.php');
}
$active = filter_var($_POST['active'] ?? '', FILTER_VALIDATE_INT);
if (!$patientId || !in_array($active, [0,1], true)) {
    flash('Invalid patient account update.', 'error');
    go('../admin/manage_patients.php');
}
$stmt = $pdo->prepare("UPDATE users SET is_active = ? WHERE patient_id = ? AND role = 'patient'");
$stmt->execute([$active, $patientId]);
if (!$stmt->rowCount()) {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE patient_id = ? AND role = 'patient' AND is_active = ?");
    $stmt->execute([$patientId, $active]);
    if (!$stmt->fetch()) {
        flash('Patient login account not found.', 'error');
        go('../admin/manage_patients.php');
    }
}
audit($pdo, (int)$admin['id'], $active ? 'patient_account_enabled' : 'patient_account_disabled', 'patient', $patientId);
flash($active ? 'Patient login enabled.' : 'Patient login disabled.');
go('../admin/manage_patients.php');
