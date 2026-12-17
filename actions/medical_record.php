<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('../medical_records.php');
verify_csrf();
$recordId = filter_var($_POST['record_id'] ?? '', FILTER_VALIDATE_INT);
$patientId = filter_var($_POST['patient_id'] ?? '', FILTER_VALIDATE_INT);
$doctorId = filter_var($_POST['doctor_id'] ?? '', FILTER_VALIDATE_INT);
$visitDate = (string)($_POST['visit_date'] ?? '');
$followUp = (string)($_POST['follow_up_date'] ?? '');
$symptoms = trim((string)($_POST['symptoms'] ?? ''));
$diagnosis = trim((string)($_POST['diagnosis'] ?? ''));
$medicine = trim((string)($_POST['medicine_name'] ?? ''));
$dosage = trim((string)($_POST['dosage_instructions'] ?? ''));
$isUpdate = (bool)$recordId;
if (($recordId && (!$patientId || !$doctorId)) || (!$recordId && (!$patientId || !$doctorId)) || $symptoms === '' || $diagnosis === '' || strlen($symptoms) > 3000 || strlen($diagnosis) > 3000
    || !valid_date($visitDate) || $visitDate > date('Y-m-d')
    || ($followUp !== '' && (!valid_date($followUp) || $followUp < $visitDate))
    || (($medicine === '') !== ($dosage === ''))) {
    flash('Please check the visit details. Medicine and dosage must be provided together.', 'error');
    go('../medical_records.php');
}
$pdo->beginTransaction();
try {
    if ($recordId) {
        $stmt = $pdo->prepare('UPDATE medical_records SET patient_id = ?, doctor_id = ?, visit_date = ?, symptoms = ?, diagnosis = ?, follow_up_date = ? WHERE id = ?');
        $stmt->execute([$patientId, $doctorId, $visitDate, $symptoms, $diagnosis, $followUp ?: null, $recordId]);
        if ($stmt->rowCount() === 0) {
            $stmt = $pdo->prepare('SELECT id FROM medical_records WHERE id = ?');
            $stmt->execute([$recordId]);
            if (!$stmt->fetch()) throw new DomainException('Medical record not found.');
        }
    } else {
        $stmt = $pdo->prepare('INSERT INTO medical_records (patient_id, doctor_id, visit_date, symptoms, diagnosis, follow_up_date) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$patientId, $doctorId, $visitDate, $symptoms, $diagnosis, $followUp ?: null]);
        $recordId = (int)$pdo->lastInsertId();
    }
    if ($medicine !== '') {
        $stmt = $pdo->prepare('INSERT INTO prescriptions (record_id, medicine_name, dosage_instructions) VALUES (?, ?, ?)');
        $stmt->execute([$recordId, $medicine, $dosage]);
    }
    $pdo->commit();
    flash($isUpdate ? 'Medical record updated.' : 'Medical record saved.');
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $exception;
}
go('../medical_records.php');
