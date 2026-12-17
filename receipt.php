<?php
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();
if ($user['role'] === 'doctor') { http_response_code(403); exit('Billing access is not available to doctor accounts.'); }
$paymentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (in_array($user['role'], ['staff','admin'], true)) {
    $stmt = $pdo->prepare('SELECT p.*, b.total_amount, b.amount_paid, b.consultation_charges, b.treatment_charges, b.patient_id, pt.full_name, pt.registration_no, pt.email, pt.mobile, a.reference_no FROM payments p JOIN bills b ON b.id = p.bill_id JOIN patients pt ON pt.id = b.patient_id LEFT JOIN appointments a ON a.id = b.appointment_id WHERE p.id = ?');
    $stmt->execute([$paymentId ?: 0]);
} else {
    $patientId = patient_id_for($user);
    $stmt = $pdo->prepare('SELECT p.*, b.total_amount, b.amount_paid, b.consultation_charges, b.treatment_charges, b.patient_id, pt.full_name, pt.registration_no, pt.email, pt.mobile, a.reference_no FROM payments p JOIN bills b ON b.id = p.bill_id JOIN patients pt ON pt.id = b.patient_id LEFT JOIN appointments a ON a.id = b.appointment_id WHERE p.id = ? AND b.patient_id = ?');
    $stmt->execute([$paymentId ?: 0, $patientId]);
}
$receipt = $stmt->fetch();
if (!$receipt) { http_response_code(404); exit('Receipt not found.'); }
$pageTitle = 'Payment receipt';
$activePage = 'payments';
require __DIR__ . '/includes/header.php';
?>
<div class="page-title-row no-print"><div><span class="eyebrow">PAYMENT CONFIRMATION</span><h1>Payment receipt</h1><p>Your payment has been recorded successfully.</p></div><button class="btn btn-soft" type="button" onclick="window.print()">Print receipt</button></div>
<article class="panel receipt-card"><div class="receipt-brand"><span class="brand-mark">+</span><div><strong>MediCare Portal</strong><span>Patient services</span></div><span class="receipt-paid">✓ &nbsp;PAID</span></div><div class="receipt-title"><span class="eyebrow">PAYMENT RECEIPT</span><h2><?= e($receipt['receipt_no']) ?></h2><p><?= e(date('F j, Y · g:i A', strtotime($receipt['paid_at']))) ?></p></div><div class="receipt-two"><div><span class="muted-label">BILLED TO</span><strong><?= e($receipt['full_name']) ?></strong><span><?= e($receipt['registration_no']) ?></span><span><?= e($receipt['email']) ?></span><span><?= e($receipt['mobile']) ?></span></div><div><span class="muted-label">PAYMENT DETAILS</span><strong><?= e($receipt['payment_method']) ?> · Simulated</strong><span>Appointment: <?= e($receipt['reference_no'] ?? '—') ?></span><span>Bill #<?= (int)$receipt['bill_id'] ?></span><span>Status: Successful</span></div></div><div class="receipt-line"><span>Consultation charges</span><span>₹<?= number_format((float)$receipt['consultation_charges'], 2) ?></span></div><div class="receipt-line"><span>Treatment charges</span><span>₹<?= number_format((float)$receipt['treatment_charges'], 2) ?></span></div><div class="receipt-line"><span>Amount paid in this transaction</span><strong>₹<?= number_format((float)$receipt['amount'], 2) ?></strong></div><div class="receipt-total"><span>Total bill</span><strong>₹<?= number_format((float)$receipt['total_amount'], 2) ?></strong></div><div class="receipt-thanks">Thank you. Please retain this receipt for your records.</div></article>
<div class="receipt-actions no-print"><a href="payments.php" class="btn btn-soft">← Back to billing</a></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
