<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('../patient_registration.php');
verify_csrf();
$name = trim((string)($_POST['full_name'] ?? ''));
$email = strtolower(trim((string)($_POST['email'] ?? '')));
$mobile = trim((string)($_POST['mobile'] ?? ''));
$dob = (string)($_POST['date_of_birth'] ?? '');
$gender = (string)($_POST['gender'] ?? '');
$blood = (string)($_POST['blood_group'] ?? 'Unknown');
$emergency = trim((string)($_POST['emergency_contact'] ?? ''));
$address = trim((string)($_POST['address'] ?? ''));
$type = (string)($_POST['patient_type'] ?? 'General');
if ($name === '' || strlen($name) > 120 || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[0-9+() -]{7,20}$/', $mobile)
    || !preg_match('/^[0-9+() -]{7,20}$/', $emergency) || !in_array($gender, ['Female','Male','Other','Prefer not to say'], true)
    || !in_array($blood, ['A+','A-','B+','B-','AB+','AB-','O+','O-','Unknown'], true)
    || !in_array($type, ['General','Insurance','Corporate'], true) || $address === '' || strlen($address) > 1000
    || !valid_date($dob) || $dob > date('Y-m-d')) {
    flash('Please check all patient details.', 'error');
    go('../patient_registration.php');
}
try {
    $registrationNo = 'MC' . date('ym') . strtoupper(bin2hex(random_bytes(4)));
    $stmt = $pdo->prepare('INSERT INTO patients (registration_no, full_name, date_of_birth, gender, email, mobile, address, blood_group, emergency_contact, patient_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$registrationNo, $name, $dob, $gender, $email, $mobile, $address, $blood, $emergency, $type]);
    flash('Patient record created. Registration number: ' . $registrationNo);
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') { flash('A patient with that email already exists.', 'error'); go('../patient_registration.php'); }
    throw $exception;
}
go('../patient_registration.php');
