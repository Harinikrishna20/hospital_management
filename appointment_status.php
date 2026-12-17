<?php
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_patient();
$pageTitle = 'Service status';
$activePage = 'status';
$patientId = patient_id_for($user);
$stmt = $pdo->prepare('SELECT a.*, d.full_name AS doctor_name, d.specialization, b.id AS bill_id, b.total_amount, b.amount_paid, b.status AS payment_status FROM appointments a JOIN doctors d ON d.id = a.doctor_id LEFT JOIN bills b ON b.appointment_id = a.id WHERE a.patient_id = ? ORDER BY a.appointment_date DESC, a.appointment_time DESC');
$stmt->execute([$patientId]);
$appointments = $stmt->fetchAll();
$stmt = $pdo->prepare('SELECT p.*, b.patient_id FROM payments p JOIN bills b ON b.id = p.bill_id WHERE b.patient_id = ? ORDER BY p.paid_at DESC LIMIT 5');
$stmt->execute([$patientId]);
$payments = $stmt->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<div class="page-title-row"><div><span class="eyebrow">KEEP TRACK OF YOUR CARE</span><h1>Appointment & service status</h1><p>Appointment progress, payment status and recent receipts.</p></div></div>
<section class="panel table-panel"><div class="panel-heading"><div><span class="eyebrow">CARE OVERVIEW</span><h2>Appointment status</h2></div></div>
<?php if ($appointments): ?><div class="table-wrap"><table><thead><tr><th>Reference</th><th>Doctor</th><th>Visit date</th><th>Appointment</th><th>Payment</th><th>Due</th></tr></thead><tbody><?php foreach ($appointments as $appointment): $due = max(0, (float)$appointment['total_amount'] - (float)$appointment['amount_paid']); ?><tr><td class="mono"><?= e($appointment['reference_no']) ?></td><td><strong><?= e($appointment['doctor_name']) ?></strong><small><?= e($appointment['specialization']) ?></small></td><td><?= e(date('M j, Y · g:i A', strtotime($appointment['appointment_date'] . ' ' . $appointment['appointment_time']))) ?></td><td><span class="status-pill status-<?= strtolower($appointment['status']) ?>"><?= e($appointment['status']) ?></span></td><td><?= $appointment['payment_status'] ? '<span class="status-pill status-' . e(strtolower(str_replace(' ', '-', $appointment['payment_status']))) . '">' . e($appointment['payment_status']) . '</span>' : '—' ?></td><td><?= $appointment['payment_status'] ? '₹' . number_format($due, 2) : '—' ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><div class="empty-state compact"><div>◷</div><strong>No service activity yet</strong><span>Appointments and their status will appear here.</span><a class="btn btn-soft" href="appointments.php">Book an appointment</a></div><?php endif; ?></section>
<section class="panel table-panel payment-history"><div class="panel-heading"><div><span class="eyebrow">RECENT ACTIVITY</span><h2>Payment receipts</h2></div><a href="payments.php">View billing →</a></div><?php if ($payments): ?><div class="table-wrap"><table><thead><tr><th>Receipt</th><th>Paid on</th><th>Amount</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($payments as $payment): ?><tr><td class="mono"><?= e($payment['receipt_no']) ?></td><td><?= e(date('M j, Y · g:i A', strtotime($payment['paid_at']))) ?></td><td><strong>₹<?= number_format((float)$payment['amount'], 2) ?></strong></td><td><span class="status-pill status-green">Success</span></td><td><a href="receipt.php?id=<?= (int)$payment['id'] ?>">Receipt →</a></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><div class="empty-inline">No payment activity recorded.</div><?php endif; ?></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
