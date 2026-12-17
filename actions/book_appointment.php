<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_patient();
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}
verify_csrf();
$patientId = patient_id_for($user);
$doctorId = filter_var($_POST['doctor_id'] ?? '', FILTER_VALIDATE_INT);
$availabilityId = filter_var($_POST['availability_id'] ?? '', FILTER_VALIDATE_INT);
$date = (string)($_POST['appointment_date'] ?? '');
$reason = trim((string)($_POST['reason'] ?? ''));
if (!$doctorId || !$availabilityId || !valid_date($date) || $date < date('Y-m-d') || $reason === '' || strlen($reason) > 500) {
    http_response_code(422);
    echo json_encode(['error' => 'Choose an available slot and provide a valid reason for consultation.']);
    exit;
}
try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("SELECT av.id, av.doctor_id, av.available_date, av.start_time, av.end_time, d.consultation_fee FROM doctor_availability av JOIN doctors d ON d.id = av.doctor_id JOIN departments dep ON dep.id = d.department_id WHERE av.id = ? AND av.doctor_id = ? AND av.available_date = ? AND av.status = 'Available' AND d.active = 1 AND dep.is_active = 1 FOR UPDATE");
    $stmt->execute([$availabilityId, $doctorId, $date]);
    $slot = $stmt->fetch();
    if (!$slot) throw new DomainException('That time slot is no longer available. Please refresh the dates and choose another.');
    if ($date === date('Y-m-d') && $slot['start_time'] <= date('H:i:s')) throw new DomainException('This appointment time has already passed.');
    $stmt = $pdo->prepare("SELECT id FROM appointments WHERE availability_id = ? AND status IN ('Pending','Confirmed') LIMIT 1");
    $stmt->execute([$availabilityId]);
    if ($stmt->fetch()) throw new DomainException('That slot is already reserved.');
    $reference = 'APT' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
    $stmt = $pdo->prepare("INSERT INTO appointments (reference_no, patient_id, doctor_id, availability_id, appointment_date, appointment_time, reason, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')");
    $stmt->execute([$reference, $patientId, $doctorId, $availabilityId, $date, $slot['start_time'], $reason]);
    $appointmentId = (int)$pdo->lastInsertId();
    $stmt = $pdo->prepare("UPDATE doctor_availability SET status = 'Booked' WHERE id = ? AND status = 'Available'");
    $stmt->execute([$availabilityId]);
    if ($stmt->rowCount() !== 1) throw new DomainException('This slot was just reserved by another patient.');
    $stmt = $pdo->prepare('SELECT id FROM users WHERE doctor_id = ? AND role = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$doctorId, 'doctor']);
    $doctorUserId = $stmt->fetchColumn();
    if ($doctorUserId) add_notification($pdo, (int)$doctorUserId, 'appointment_request', 'A patient requested an appointment for ' . date('M j, Y', strtotime($date)) . '.', 'doctor/appointment_list.php');
    $admins = $pdo->query("SELECT id FROM users WHERE role IN ('admin','staff') AND is_active = 1")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($admins as $adminId) add_notification($pdo, (int)$adminId, 'appointment_request', 'A new appointment request needs review.', 'admin/appointments.php');
    audit($pdo, (int)$user['id'], 'appointment_requested', 'appointment', $appointmentId, $reference);
    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Request submitted. The slot is reserved while administration reviews it. Reference: ' . $reference . '.', 'redirect' => portal_url('appointments.php')], JSON_THROW_ON_ERROR);
} catch (DomainException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(409);
    echo json_encode(['error' => $exception->getMessage()]);
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $exception;
}
