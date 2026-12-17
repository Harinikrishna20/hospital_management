<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_patient();
header('Content-Type: application/json; charset=utf-8');
$patientId = patient_id_for($user);
$stmt = $pdo->prepare('SELECT a.reference_no, a.appointment_date, a.appointment_time, a.status, d.full_name AS doctor, b.total_amount, b.amount_paid, b.status AS payment_status FROM appointments a JOIN doctors d ON d.id = a.doctor_id LEFT JOIN bills b ON b.appointment_id = a.id WHERE a.patient_id = ? ORDER BY a.appointment_date DESC, a.appointment_time DESC');
$stmt->execute([$patientId]);
echo json_encode($stmt->fetchAll(), JSON_THROW_ON_ERROR);
