<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_patient();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('../appointments.php');
verify_csrf();
$patientId = patient_id_for($user);
$appointmentId = filter_var($_POST['appointment_id'] ?? '', FILTER_VALIDATE_INT);
if (!$appointmentId) { flash('Invalid appointment.', 'error'); go('../appointments.php'); }
try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("SELECT id, availability_id, doctor_id FROM appointments WHERE id = ? AND patient_id = ? AND status IN ('Pending','Confirmed') AND (appointment_date > CURDATE() OR (appointment_date = CURDATE() AND appointment_time > CURTIME())) FOR UPDATE");
    $stmt->execute([$appointmentId, $patientId]);
    $appointment = $stmt->fetch();
    if (!$appointment) throw new DomainException('This appointment can no longer be cancelled.');
    $stmt = $pdo->prepare('SELECT id, amount_paid FROM bills WHERE appointment_id = ? FOR UPDATE');
    $stmt->execute([$appointmentId]);
    $bill = $stmt->fetch();
    if ($bill && (float)$bill['amount_paid'] > 0) throw new DomainException('An appointment with a recorded payment cannot be cancelled online. Please contact the hospital billing team.');
    $stmt = $pdo->prepare("UPDATE appointments SET status = 'Cancelled' WHERE id = ? AND patient_id = ?");
    $stmt->execute([$appointmentId, $patientId]);
    if ($appointment['availability_id']) {
        $stmt = $pdo->prepare("UPDATE doctor_availability SET status = 'Available' WHERE id = ? AND status = 'Booked'");
        $stmt->execute([(int)$appointment['availability_id']]);
    }
    if ($bill) {
        $stmt = $pdo->prepare('DELETE FROM bills WHERE id = ? AND amount_paid = 0');
        $stmt->execute([(int)$bill['id']]);
    }
    $stmt = $pdo->prepare('SELECT id FROM users WHERE doctor_id = ? AND role = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([(int)$appointment['doctor_id'], 'doctor']);
    $doctorUserId = $stmt->fetchColumn();
    if ($doctorUserId) add_notification($pdo, (int)$doctorUserId, 'appointment_cancelled', 'A patient cancelled appointment ' . $appointmentId . '.', 'doctor/appointment_list.php');
    audit($pdo, (int)$user['id'], 'appointment_cancelled', 'appointment', $appointmentId);
    $pdo->commit();
    flash('Appointment cancelled.');
} catch (DomainException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash($exception->getMessage(), 'error');
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $exception;
}
go('../appointments.php');
