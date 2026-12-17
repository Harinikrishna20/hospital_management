<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('../medical_records.php');
verify_csrf();
$operation = (string)($_POST['operation'] ?? '');
$prescriptionId = filter_var($_POST['prescription_id'] ?? '', FILTER_VALIDATE_INT);
$recordId = filter_var($_POST['record_id'] ?? '', FILTER_VALIDATE_INT);
if ($operation === 'delete' && $prescriptionId) {
    $stmt = $pdo->prepare('DELETE FROM prescriptions WHERE id = ?');
    $stmt->execute([$prescriptionId]);
    flash($stmt->rowCount() ? 'Prescription removed.' : 'Prescription not found.', $stmt->rowCount() ? 'success' : 'error');
    go('../medical_records.php');
}
$medicine = trim((string)($_POST['medicine_name'] ?? ''));
$dosage = trim((string)($_POST['dosage_instructions'] ?? ''));
if (!in_array($operation, ['create','update'], true) || !$recordId || $medicine === '' || strlen($medicine) > 160 || $dosage === '' || strlen($dosage) > 500) {
    flash('Enter a valid medicine name and dosage instruction.', 'error');
    go('../medical_records.php');
}
if ($operation === 'create') {
    $stmt = $pdo->prepare('INSERT INTO prescriptions (record_id, medicine_name, dosage_instructions) VALUES (?, ?, ?)');
    $stmt->execute([$recordId, $medicine, $dosage]);
} else {
    $stmt = $pdo->prepare('UPDATE prescriptions SET medicine_name = ?, dosage_instructions = ? WHERE id = ? AND record_id = ?');
    $stmt->execute([$medicine, $dosage, $prescriptionId, $recordId]);
    if (!$stmt->rowCount()) { flash('Prescription was not found or no details changed.', 'error'); go('../medical_records.php'); }
}
flash($operation === 'create' ? 'Prescription added.' : 'Prescription updated.');
go('../medical_records.php');
