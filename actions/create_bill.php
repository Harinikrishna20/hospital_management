<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('../payments.php');
verify_csrf();
$patientId = filter_var($_POST['patient_id'] ?? '', FILTER_VALIDATE_INT);
$appointmentId = ($_POST['appointment_id'] ?? '') === '' ? null : filter_var($_POST['appointment_id'], FILTER_VALIDATE_INT);
$consultRaw = (string)($_POST['consultation_charges'] ?? '');
$treatmentRaw = (string)($_POST['treatment_charges'] ?? '');
if (!$patientId || ($appointmentId !== null && !$appointmentId)
    || !preg_match('/^\d{1,7}(\.\d{1,2})?$/', $consultRaw) || !preg_match('/^\d{1,7}(\.\d{1,2})?$/', $treatmentRaw)) {
    flash('Enter a patient and valid non-negative charge amounts.', 'error');
    go('../payments.php');
}
$consult = round((float)$consultRaw, 2);
$treatment = round((float)$treatmentRaw, 2);
$total = round($consult + $treatment, 2);
if ($total <= 0 || $total > 9999999) {
    flash('The total bill must be greater than zero and within the supported limit.', 'error');
    go('../payments.php');
}
try {
    $pdo->beginTransaction();
    $billId = null;
    if ($appointmentId) {
        $stmt = $pdo->prepare("SELECT id FROM appointments WHERE id = ? AND patient_id = ? AND status != 'Cancelled' FOR UPDATE");
        $stmt->execute([$appointmentId, $patientId]);
        if (!$stmt->fetch()) throw new DomainException('That appointment does not belong to the selected patient.');
        $stmt = $pdo->prepare('SELECT id, amount_paid FROM bills WHERE appointment_id = ? FOR UPDATE');
        $stmt->execute([$appointmentId]);
        $existing = $stmt->fetch();
        if ($existing) {
            if ($total < (float)$existing['amount_paid']) throw new DomainException('The total cannot be less than the amount already paid.');
            $billId = (int)$existing['id'];
            $status = (float)$existing['amount_paid'] >= $total ? 'Paid' : ((float)$existing['amount_paid'] > 0 ? 'Partially Paid' : 'Pending');
            $stmt = $pdo->prepare('UPDATE bills SET consultation_charges = ?, treatment_charges = ?, total_amount = ?, status = ? WHERE id = ?');
            $stmt->execute([$consult, $treatment, $total, $status, $billId]);
        }
    }
    if (!$billId) {
        $stmt = $pdo->prepare('INSERT INTO bills (patient_id, appointment_id, consultation_charges, treatment_charges, total_amount) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$patientId, $appointmentId, $consult, $treatment, $total]);
    }
    $pdo->commit();
    flash('Bill saved successfully.');
} catch (DomainException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash($exception->getMessage(), 'error');
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $exception;
}
go('../payments.php');
