<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_patient();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('../payments.php');
verify_csrf();
$patientId = patient_id_for($user);
$billId = filter_var($_POST['bill_id'] ?? '', FILTER_VALIDATE_INT);
$amountRaw = (string)($_POST['amount'] ?? '');
$method = (string)($_POST['payment_method'] ?? '');
if (!$billId || !preg_match('/^\d{1,8}(\.\d{1,2})?$/', $amountRaw) || !in_array($method, ['Cash','Card','UPI','Bank transfer'], true)) {
    flash('Enter a valid payment amount and method.', 'error');
    go('../payments.php');
}
$amount = (float)$amountRaw;
$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('SELECT id, total_amount, amount_paid FROM bills WHERE id = ? AND patient_id = ? FOR UPDATE');
    $stmt->execute([$billId, $patientId]);
    $bill = $stmt->fetch();
    if (!$bill) throw new DomainException('Bill not found.');
    $due = round((float)$bill['total_amount'] - (float)$bill['amount_paid'], 2);
    if ($amount <= 0 || $amount > $due) throw new DomainException('Payment must be greater than zero and no more than the outstanding amount of ₹' . number_format($due, 2) . '.');
    $receipt = 'RCT' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
    $stmt = $pdo->prepare("INSERT INTO payments (receipt_no, bill_id, amount, payment_method, status) VALUES (?, ?, ?, ?, 'Success')");
    $stmt->execute([$receipt, $billId, $amount, $method]);
    $paid = round((float)$bill['amount_paid'] + $amount, 2);
    $status = $paid >= (float)$bill['total_amount'] ? 'Paid' : 'Partially Paid';
    $stmt = $pdo->prepare('UPDATE bills SET amount_paid = ?, status = ? WHERE id = ?');
    $stmt->execute([$paid, $status, $billId]);
    $paymentId = (int)$pdo->lastInsertId();
    $pdo->commit();
    flash('Simulated payment successful. Receipt ' . $receipt . '.');
    go('../receipt.php?id=' . $paymentId);
} catch (DomainException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash($exception->getMessage(), 'error');
    go('../payments.php');
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $exception;
}
