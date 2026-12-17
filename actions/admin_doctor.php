<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('../admin/manage_doctors.php');
verify_csrf();
$operation = (string)($_POST['operation'] ?? '');
$doctorId = filter_var($_POST['doctor_id'] ?? '', FILTER_VALIDATE_INT);
try {
    $pdo->beginTransaction();
    if ($operation === 'create_account' && $doctorId) {
        $password = (string)($_POST['password'] ?? '');
        if (strlen($password) < 12 || strlen($password) > 4096) throw new DomainException('Doctor passwords must be at least 12 characters.');
        $stmt = $pdo->prepare('SELECT d.full_name, d.email, d.active FROM doctors d WHERE d.id = ? FOR UPDATE');
        $stmt->execute([$doctorId]);
        $doctor = $stmt->fetch();
        if (!$doctor || !(int)$doctor['active'] || empty($doctor['email'])) throw new DomainException('Select an active doctor profile with an email address.');
        $stmt = $pdo->prepare('SELECT id FROM users WHERE doctor_id = ? OR email = ? LIMIT 1');
        $stmt->execute([$doctorId, $doctor['email']]);
        if ($stmt->fetch()) throw new DomainException('This doctor already has a login account or the email is already in use.');
        $stmt = $pdo->prepare("INSERT INTO users (doctor_id, name, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, 'doctor', 1)");
        $stmt->execute([$doctorId, $doctor['full_name'], $doctor['email'], password_hash($password, PASSWORD_DEFAULT)]);
        audit($pdo, (int)$admin['id'], 'doctor_login_created', 'doctor', $doctorId);
        $pdo->commit();
        flash('Doctor login account created.');
        go('../admin/manage_doctors.php');
    }
    if ($operation === 'toggle' && $doctorId) {
        $active = filter_var($_POST['active'] ?? '', FILTER_VALIDATE_INT);
        if (!in_array($active, [0,1], true)) throw new DomainException('Invalid account status.');
        $stmt = $pdo->prepare('UPDATE doctors SET active = ? WHERE id = ?');
        $stmt->execute([$active, $doctorId]);
        if (!$stmt->rowCount()) throw new DomainException('Doctor profile was not found or status did not change.');
        $stmt = $pdo->prepare("UPDATE users SET is_active = ? WHERE doctor_id = ? AND role = 'doctor'");
        $stmt->execute([$active, $doctorId]);
        audit($pdo, (int)$admin['id'], $active ? 'doctor_activated' : 'doctor_deactivated', 'doctor', $doctorId);
        $pdo->commit();
        flash($active ? 'Doctor account activated.' : 'Doctor account deactivated.');
        go('../admin/manage_doctors.php');
    }

    $name = trim((string)($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $mobile = trim((string)($_POST['mobile'] ?? ''));
    $departmentId = filter_var($_POST['department_id'] ?? '', FILTER_VALIDATE_INT);
    $specialization = trim((string)($_POST['specialization'] ?? ''));
    $qualification = trim((string)($_POST['qualification'] ?? ''));
    $experience = filter_var($_POST['experience_years'] ?? '', FILTER_VALIDATE_INT);
    $fee = filter_var($_POST['consultation_fee'] ?? '', FILTER_VALIDATE_FLOAT);
    if ($name === '' || strlen($name) > 120 || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || !preg_match('/^[0-9+() -]{7,20}$/', $mobile) || !$departmentId || $specialization === '' || strlen($specialization) > 120
        || strlen($qualification) > 160 || $experience === false || $experience < 0 || $experience > 70
        || $fee === false || $fee < 0 || $fee > 999999) {
        throw new DomainException('Check the doctor details and try again.');
    }
    $stmt = $pdo->prepare('SELECT id FROM departments WHERE id = ? AND is_active = 1');
    $stmt->execute([$departmentId]);
    if (!$stmt->fetch()) throw new DomainException('Choose an active department.');
    if ($operation === 'create') {
        $password = (string)($_POST['password'] ?? '');
        if (strlen($password) < 12 || strlen($password) > 4096) throw new DomainException('Doctor passwords must be at least 12 characters.');
        $pdo->prepare('INSERT INTO doctors (full_name, specialization, consultation_fee, email, department_id, mobile, qualification, experience_years, active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)')
            ->execute([$name, $specialization, $fee, $email, $departmentId, $mobile, $qualification ?: null, $experience]);
        $doctorId = (int)$pdo->lastInsertId();
        $stmt = $pdo->prepare("INSERT INTO users (doctor_id, name, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, 'doctor', 1)");
        $stmt->execute([$doctorId, $name, $email, password_hash($password, PASSWORD_DEFAULT)]);
        audit($pdo, (int)$admin['id'], 'doctor_created', 'doctor', $doctorId);
        $success = 'Doctor profile and login account created.';
    } elseif ($operation === 'update' && $doctorId) {
        $stmt = $pdo->prepare('UPDATE doctors SET full_name = ?, email = ?, mobile = ?, department_id = ?, specialization = ?, qualification = ?, experience_years = ?, consultation_fee = ? WHERE id = ?');
        $stmt->execute([$name, $email, $mobile, $departmentId, $specialization, $qualification ?: null, $experience, $fee, $doctorId]);
        if ($stmt->rowCount() === 0) {
            $stmt = $pdo->prepare('SELECT id FROM doctors WHERE id = ?');
            $stmt->execute([$doctorId]);
            if (!$stmt->fetch()) throw new DomainException('Doctor profile not found.');
        }
        $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE doctor_id = ? AND role = 'doctor'");
        $stmt->execute([$name, $email, $doctorId]);
        audit($pdo, (int)$admin['id'], 'doctor_updated', 'doctor', $doctorId);
        $success = 'Doctor profile updated.';
    } else {
        throw new DomainException('Invalid doctor operation.');
    }
    $pdo->commit();
    flash($success);
} catch (DomainException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash($exception->getMessage(), 'error');
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($exception->getCode() === '23000') flash('That doctor email is already used by another account or profile.', 'error');
    else throw $exception;
}
go('../admin/manage_doctors.php');
