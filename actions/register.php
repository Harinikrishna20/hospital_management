<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('../register.php');
verify_csrf();

$name = trim((string)($_POST['full_name'] ?? ''));
$email = strtolower(trim((string)($_POST['email'] ?? '')));
$mobile = trim((string)($_POST['mobile'] ?? ''));
$password = (string)($_POST['password'] ?? '');
$dob = (string)($_POST['date_of_birth'] ?? '');
$gender = (string)($_POST['gender'] ?? '');
$blood = (string)($_POST['blood_group'] ?? 'Unknown');
$emergency = trim((string)($_POST['emergency_contact'] ?? ''));
$address = trim((string)($_POST['address'] ?? ''));
$type = (string)($_POST['patient_type'] ?? 'General');
$genders = ['Female', 'Male', 'Other', 'Prefer not to say'];
$groups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'Unknown'];
$types = ['General', 'Insurance', 'Corporate'];

if ($name === '' || strlen($name) > 120 || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 10 || strlen($password) > 4096
    || !preg_match('/^[0-9+() -]{7,20}$/', $mobile) || !preg_match('/^[0-9+() -]{7,20}$/', $emergency)
    || !in_array($gender, $genders, true) || !in_array($blood, $groups, true) || !in_array($type, $types, true)
    || $address === '' || strlen($address) > 1000 || !valid_date($dob) || $dob > date('Y-m-d')) {
    flash('Please check the form details and try again.', 'error');
    go('../register.php');
}

try {
    $pdo->beginTransaction();
    $registrationNo = 'MC' . date('ym') . strtoupper(bin2hex(random_bytes(4)));
    $stmt = $pdo->prepare('INSERT INTO patients (registration_no, full_name, date_of_birth, gender, email, mobile, address, blood_group, emergency_contact, patient_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$registrationNo, $name, $dob, $gender, $email, $mobile, $address, $blood, $emergency, $type]);
    $patientId = (int)$pdo->lastInsertId();
    $stmt = $pdo->prepare("INSERT INTO users (patient_id, name, email, password_hash, role) VALUES (?, ?, ?, ?, 'patient')");
    $stmt->execute([$patientId, $name, $email, password_hash($password, PASSWORD_DEFAULT)]);
    $pdo->commit();
    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => (int)$pdo->lastInsertId(), 'patient_id' => $patientId, 'name' => $name, 'email' => $email, 'role' => 'patient'];
    flash('Your account is ready. Welcome to MediCare.');
    go('../patient/dashboard.php');
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($exception->getCode() === '23000') {
        flash('An account already exists for that email address.', 'error');
        go('../register.php');
    }
    throw $exception;
}
