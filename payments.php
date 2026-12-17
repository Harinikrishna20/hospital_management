<?php
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();
if ($user['role'] === 'doctor') {
    http_response_code(403);
    exit('Billing access is not available to doctor accounts.');
}
$pageTitle = 'Billing & payments';
$activePage = 'payments';
$staff = in_array($user['role'], ['staff','admin'], true);
if ($staff) {
    $stmt = $pdo->query('SELECT b.*, a.reference_no, pt.full_name AS patient_name FROM bills b LEFT JOIN appointments a ON a.id = b.appointment_id JOIN patients pt ON pt.id = b.patient_id ORDER BY b.created_at DESC, b.id DESC');
} else {
    $patientId = patient_id_for($user);
    $stmt = $pdo->prepare('SELECT b.*, a.reference_no FROM bills b LEFT JOIN appointments a ON a.id = b.appointment_id WHERE b.patient_id = ? ORDER BY b.created_at DESC, b.id DESC');
    $stmt->execute([$patientId]);
}
$bills = $stmt->fetchAll();
if ($staff) {
    $stmt = $pdo->query('SELECT p.*, b.patient_id, pt.full_name AS patient_name FROM payments p JOIN bills b ON b.id = p.bill_id JOIN patients pt ON pt.id = b.patient_id ORDER BY p.paid_at DESC');
} else {
    $stmt = $pdo->prepare('SELECT p.*, b.patient_id FROM payments p JOIN bills b ON b.id = p.bill_id WHERE b.patient_id = ? ORDER BY p.paid_at DESC');
    $stmt->execute([$patientId]);
}
$payments = $stmt->fetchAll();
if ($staff) {
    $patients = $pdo->query('SELECT id, full_name, registration_no FROM patients ORDER BY full_name')->fetchAll();
    $appointments = $pdo->query("SELECT a.id, a.reference_no, a.patient_id, d.consultation_fee, p.full_name FROM appointments a JOIN doctors d ON d.id = a.doctor_id JOIN patients p ON p.id = a.patient_id WHERE a.status != 'Cancelled' ORDER BY a.appointment_date DESC")->fetchAll();
}
require __DIR__ . '/includes/header.php';
?>
<div class="page-title-row"><div><span class="eyebrow">TRANSPARENT & SECURE BILLING</span><h1>Billing & payments</h1><p>Review your charges and make secure simulated payments.</p></div></div>
<?php if ($staff): ?><section class="panel form-panel staff-record-form"><div class="panel-heading"><div><span class="eyebrow">STAFF BILLING</span><h2>Issue a patient bill</h2><p class="panel-subtitle">Bill charges are saved to the patient account.</p></div></div><form action="actions/create_bill.php" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><div class="form-grid two"><label>Patient<select name="patient_id" id="bill-patient" required><option value="">Select patient</option><?php foreach ($patients as $patient): ?><option value="<?= (int)$patient['id'] ?>"><?= e($patient['full_name']) ?> · <?= e($patient['registration_no']) ?></option><?php endforeach; ?></select></label><label>Appointment (optional)<select name="appointment_id" id="bill-appointment"><option value="">No appointment</option><?php foreach ($appointments as $appointment): ?><option value="<?= (int)$appointment['id'] ?>" data-patient="<?= (int)$appointment['patient_id'] ?>" data-fee="<?= e((string)$appointment['consultation_fee']) ?>"><?= e($appointment['reference_no']) ?> · <?= e($appointment['full_name']) ?></option><?php endforeach; ?></select></label><label>Consultation charges (₹)<input type="number" name="consultation_charges" id="consultation-charge" min="0" max="9999999" step="0.01" value="0" required></label><label>Treatment charges (₹)<input type="number" name="treatment_charges" id="treatment-charge" min="0" max="9999999" step="0.01" value="0" required></label></div><p class="bill-total-preview" id="bill-total">Calculated total: ₹0.00</p><div class="form-actions"><button class="btn btn-primary" type="submit">Create bill</button></div></form></section><?php endif; ?>
<div class="billing-note"><span>🔒</span><p><strong>Demo payment processing</strong><br>Payments are simulated within this portal. No real payment gateway or bank is connected.</p></div>
<section class="panel table-panel"><div class="panel-heading"><div><span class="eyebrow">YOUR ACCOUNT</span><h2>Bills</h2></div></div>
<?php if ($bills): ?><div class="table-wrap"><table><thead><tr><th>Bill</th><th>Appointment</th><th>Consultation</th><th>Treatment</th><th>Total</th><th>Paid</th><th>Pending</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($bills as $bill): $due = max(0, (float)$bill['total_amount'] - (float)$bill['amount_paid']); ?><tr><td>#<?= (int)$bill['id'] ?><?php if ($staff): ?><small><?= e($bill['patient_name']) ?></small><?php endif; ?><small><?= e(date('M j, Y', strtotime($bill['created_at']))) ?></small></td><td class="mono"><?= e($bill['reference_no'] ?? '—') ?></td><td>₹<?= number_format((float)$bill['consultation_charges'], 2) ?></td><td>₹<?= number_format((float)$bill['treatment_charges'], 2) ?></td><td><strong>₹<?= number_format((float)$bill['total_amount'], 2) ?></strong></td><td>₹<?= number_format((float)$bill['amount_paid'], 2) ?></td><td>₹<?= number_format($due, 2) ?></td><td><span class="status-pill status-<?= strtolower(str_replace(' ', '-', $bill['status'])) ?>"><?= e($bill['status']) ?></span></td><td><?php if (!$staff && $due > 0): ?><form action="actions/process_payment.php" method="post" class="pay-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="bill_id" value="<?= (int)$bill['id'] ?>"><input type="number" name="amount" min="0.01" max="<?= number_format($due, 2, '.', '') ?>" step="0.01" value="<?= number_format($due, 2, '.', '') ?>" required aria-label="Payment amount"><small class="payment-preview" data-due="<?= number_format($due, 2, '.', '') ?>">Due ₹<?= number_format($due, 2) ?></small><select name="payment_method" required aria-label="Payment method"><option>UPI</option><option>Card</option><option>Cash</option><option>Bank transfer</option></select><button class="btn btn-small btn-primary" type="submit">Pay</button></form><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php else: ?><div class="empty-state compact"><div>▱</div><strong>No bills to display</strong><span>When a bill is issued, you’ll find it here.</span></div><?php endif; ?></section>
<section class="panel table-panel payment-history"><div class="panel-heading"><div><span class="eyebrow">PAYMENT HISTORY</span><h2>Receipts</h2></div></div>
<?php if ($payments): ?><div class="table-wrap"><table><thead><tr><th>Receipt</th><th>Date</th><th>Method</th><th>Amount</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($payments as $payment): ?><tr><td class="mono"><?= e($payment['receipt_no']) ?></td><td><?= e(date('M j, Y · g:i A', strtotime($payment['paid_at']))) ?></td><td><?= e($payment['payment_method']) ?></td><td><strong>₹<?= number_format((float)$payment['amount'], 2) ?></strong></td><td><span class="status-pill status-green">Success</span></td><td><a href="receipt.php?id=<?= (int)$payment['id'] ?>">View receipt →</a></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><div class="empty-inline">Completed payment receipts will appear here.</div><?php endif; ?></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
