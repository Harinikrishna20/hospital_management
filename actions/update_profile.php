<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_patient();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('../profile.php');
verify_csrf();
$patientId = patient_id_for($user);
$name = trim((string)($_POST['full_name'] ?? ''));
$email = strtolower(trim((string)($_POST['email'] ?? '')));
$mobile = trim((string)($_POST['mobile'] ?? ''));
$emergency = trim((string)($_POST['emergency_contact'] ?? ''));
$dob = (string)($_POST['date_of_birth'] ?? '');
$gender = (string)($_POST['gender'] ?? '');
$blood = (string)($_POST['blood_group'] ?? '');
$type = (string)($_POST['patient_type'] ?? '');
$address = trim((string)($_POST['address'] ?? ''));
if ($name === '' || strlen($name) > 120 || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[0-9+() -]{7,20}$/', $mobile)
    || !preg_match('/^[0-9+() -]{7,20}$/', $emergency) || !in_array($blood, ['A+','A-','B+','B-','AB+','AB-','O+','O-','Unknown'], true)
    || !in_array($type, ['General','Insurance','Corporate'], true) || !in_array($gender, ['Female','Male','Other','Prefer not to say'], true)
    || !valid_date($dob) || $dob > date('Y-m-d') || $address === '' || strlen($address) > 1000) {
    flash('Please check your profile details.', 'error');
    go('../profile.php');
}
try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('UPDATE patients SET full_name = ?, email = ?, mobile = ?, emergency_contact = ?, date_of_birth = ?, gender = ?, blood_group = ?, patient_type = ?, address = ? WHERE id = ?');
    $stmt->execute([$name, $email, $mobile, $emergency, $dob, $gender, $blood, $type, $address, $patientId]);
    $stmt = $pdo->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?');
    $stmt->execute([$name, $email, (int)$user['id']]);
    $pdo->commit();
    $_SESSION['user']['name'] = $name;
    $_SESSION['user']['email'] = $email;
    flash('Your profile has been updated.');
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($exception->getCode() === '23000') { flash('That email address is already associated with another account.', 'error'); go('../profile.php'); }
    throw $exception;
}
go('../profile.php');
