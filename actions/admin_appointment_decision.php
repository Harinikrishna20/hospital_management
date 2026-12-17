<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('../admin/appointments.php');
verify_csrf();
$appointmentId = filter_var($_POST['appointment_id'] ?? '', FILTER_VALIDATE_INT);
$decision = (string)($_POST['decision'] ?? '');
$remarks = trim((string)($_POST['remarks'] ?? ''));
if (!$appointmentId || !in_array($decision, ['approve','reject'], true) || strlen($remarks) > 500) {
    flash('Invalid appointment decision.', 'error');
    go('../admin/appointments.php');
}
try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT id, patient_id, doctor_id, availability_id, status FROM appointments WHERE id = ? FOR UPDATE');
    $stmt->execute([$appointmentId]);
    $appointment = $stmt->fetch();
    if (!$appointment || $appointment['status'] !== 'Pending') throw new DomainException('This appointment is no longer waiting for approval.');
    $status = $decision === 'approve' ? 'Confirmed' : 'Rejected';
    $stmt = $pdo->prepare('UPDATE appointments SET status = ?, rejection_remarks = ? WHERE id = ? AND status = ?');
    $stmt->execute([$status, $decision === 'reject' ? ($remarks ?: null) : null, $appointmentId, 'Pending']);
    if (!$stmt->rowCount()) throw new DomainException('Appointment status changed before this decision was saved.');
    if ($decision === 'reject' && $appointment['availability_id']) {
        $stmt = $pdo->prepare("UPDATE doctor_availability SET status = 'Available' WHERE id = ? AND status = 'Booked'");
        $stmt->execute([(int)$appointment['availability_id']]);
    }
    $stmt = $pdo->prepare('SELECT id FROM users WHERE patient_id = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([(int)$appointment['patient_id']]);
    $patientUserId = $stmt->fetchColumn();
    if ($patientUserId) add_notification($pdo, (int)$patientUserId, 'appointment_' . strtolower($status), "Your appointment {$appointmentId} was {$status}.", 'appointment_status.php');
    $stmt = $pdo->prepare('SELECT id FROM users WHERE doctor_id = ? AND role = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([(int)$appointment['doctor_id'], 'doctor']);
    $doctorUserId = $stmt->fetchColumn();
    if ($doctorUserId) add_notification($pdo, (int)$doctorUserId, 'appointment_' . strtolower($status), "Appointment {$appointmentId} was {$status}.", 'doctor/appointment_list.php');
    audit($pdo, (int)$admin['id'], 'appointment_' . $decision, 'appointment', $appointmentId, $remarks ?: null);
    $pdo->commit();
    flash($decision === 'approve' ? 'Appointment approved and confirmed.' : 'Appointment rejected; its time slot is available again.');
} catch (DomainException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash($exception->getMessage(), 'error');
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $exception;
}
go('../admin/appointments.php');
