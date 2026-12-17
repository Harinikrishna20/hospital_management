<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_patient();
header('Content-Type: application/json; charset=utf-8');
$doctorId = filter_input(INPUT_GET, 'doctor_id', FILTER_VALIDATE_INT);
$date = (string)($_GET['date'] ?? '');
if (!$doctorId || !valid_date($date) || $date < date('Y-m-d')) {
    http_response_code(400);
    echo json_encode(['error' => 'Choose a valid doctor and date.']);
    exit;
}
$stmt = $pdo->prepare("SELECT id, start_time, end_time, duration_minutes FROM doctor_availability WHERE doctor_id = ? AND available_date = ? AND status = 'Available' AND (available_date > CURDATE() OR start_time > CURTIME()) ORDER BY start_time");
$stmt->execute([$doctorId, $date]);
echo json_encode($stmt->fetchAll(), JSON_THROW_ON_ERROR);
