<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_patient();
header('Content-Type: application/json; charset=utf-8');
$doctorId = filter_input(INPUT_GET, 'doctor_id', FILTER_VALIDATE_INT);
$date = (string)($_GET['date'] ?? '');
if (!$doctorId || !valid_date($date) || $date < date('Y-m-d')) {
    http_response_code(400);
    echo json_encode(['error' => 'Choose a valid doctor and future date.']);
    exit;
}
$slots = ['09:00:00','09:30:00','10:00:00','10:30:00','11:00:00','11:30:00','13:00:00','13:30:00','14:00:00','14:30:00','15:00:00','15:30:00'];
$stmt = $pdo->prepare("SELECT appointment_time FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND status IN ('Pending','Confirmed')");
$stmt->execute([$doctorId, $date]);
$booked = array_column($stmt->fetchAll(), 'appointment_time');
if ($date === date('Y-m-d')) {
    $slots = array_values(array_filter($slots, static fn($time) => $time > date('H:i:s')));
}
$available = array_values(array_diff($slots, $booked));
echo json_encode(['slots' => $available], JSON_THROW_ON_ERROR);
