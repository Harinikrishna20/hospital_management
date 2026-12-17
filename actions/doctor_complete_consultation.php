<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$doctor = require_doctor();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('../doctor/appointment_list.php');
verify_csrf();
$appointmentId = filter_var($_POST['appointment_id'] ?? '', FILTER_VALIDATE_INT);
$diagnosis = trim((string)($_POST['diagnosis'] ?? ''));
$treatment = trim((string)($_POST['treatment'] ?? ''));
$notes = trim((string)($_POST['consultation_notes'] ?? ''));
$followUp = trim((string)($_POST['follow_up_date'] ?? ''));
$medicine = trim((string)($_POST['medicine_name'] ?? ''));
$dosage = trim((string)($_POST['dosage_instructions'] ?? ''));
$frequency = trim((string)($_POST['frequency'] ?? ''));
$duration = trim((string)($_POST['duration'] ?? ''));
$instructions = trim((string)($_POST['instructions'] ?? ''));
$rxFields = [$medicine, $dosage, $frequency, $duration];
$hasRx = count(array_filter($rxFields, static fn(string $v): bool => $v !== '')) > 0;
if (!$appointmentId || $diagnosis === '' || $treatment === '' || strlen($diagnosis) > 3000 || strlen($treatment) > 3000
    || strlen($notes) > 3000 || strlen($instructions) > 500 || strlen($medicine) > 160 || strlen($dosage) > 500
    || strlen($frequency) > 80 || strlen($duration) > 100
    || ($hasRx && in_array('', $rxFields, true))
    || ($followUp !== '' && (!valid_date($followUp) || $followUp < date('Y-m-d')))) {
    flash('Complete diagnosis and treatment. If prescribing medicine, provide medicine, dosage, frequency and duration.', 'error');
    go('../doctor/appointment_list.php');
}
try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("SELECT a.* FROM appointments a JOIN patients p ON p.id = a.patient_id WHERE a.id = ? AND a.doctor_id = ? AND a.status = 'Confirmed' FOR UPDATE");
    $stmt->execute([$appointmentId, (int)$doctor['doctor_id']]);
    $appointment = $stmt->fetch();
    if (!$appointment) throw new DomainException('Only your confirmed appointments can be completed.');
    if ($appointment['appointment_date'] > date('Y-m-d') || ($appointment['appointment_date'] === date('Y-m-d') && $appointment['appointment_time'] > date('H:i:s'))) {
        throw new DomainException('This appointment is scheduled for a future time.');
    }
    $visitDate = $appointment['appointment_date'];
    $stmt = $pdo->prepare('INSERT INTO medical_records (patient_id, doctor_id, appointment_id, visit_date, symptoms, diagnosis, treatment, consultation_notes, follow_up_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([(int)$appointment['patient_id'], (int)$doctor['doctor_id'], $appointmentId, $visitDate, $appointment['reason'], $diagnosis, $treatment, $notes ?: null, $followUp ?: null]);
    $recordId = (int)$pdo->lastInsertId();
    if ($hasRx) {
        $stmt = $pdo->prepare('INSERT INTO prescriptions (record_id, medicine_name, dosage_instructions, frequency, duration, instructions) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$recordId, $medicine, $dosage, $frequency, $duration, $instructions ?: null]);
    }
    $stmt = $pdo->prepare("UPDATE appointments SET status = 'Completed', consultation_notes = ? WHERE id = ? AND status = 'Confirmed'");
    $stmt->execute([$notes ?: null, $appointmentId]);
    $stmt = $pdo->prepare('SELECT id FROM users WHERE patient_id = ? AND role = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([(int)$appointment['patient_id'], 'patient']);
    $patientUserId = $stmt->fetchColumn();
    if ($patientUserId) {
        add_notification($pdo, (int)$patientUserId, 'medical_record', 'Your doctor added a new visit record.', 'medical_records.php');
        if ($hasRx) add_notification($pdo, (int)$patientUserId, 'prescription', 'A new prescription is available in your account.', 'prescriptions.php');
    }
    audit($pdo, (int)$doctor['id'], 'consultation_completed', 'appointment', $appointmentId);
    $pdo->commit();
    flash('Consultation saved and appointment marked completed.');
    go('../doctor/appointment_list.php');
} catch (DomainException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash($exception->getMessage(), 'error');
    go('../doctor/appointment_list.php');
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $exception;
}
