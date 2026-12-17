<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_patient();
header('Content-Type: application/json; charset=utf-8');
$doctorId = filter_input(INPUT_GET, 'doctor_id', FILTER_VALIDATE_INT);
if (!$doctorId) {
    http_response_code(400);
    echo json_encode(['error' => 'Select a doctor.']);
    exit;
}
$stmt = $pdo->prepare("SELECT DISTINCT available_date FROM doctor_availability WHERE doctor_id = ? AND status = 'Available' AND available_date >= CURDATE() AND (available_date > CURDATE() OR start_time > CURTIME()) ORDER BY available_date");
$stmt->execute([$doctorId]);
echo json_encode($stmt->fetchAll(PDO::FETCH_COLUMN), JSON_THROW_ON_ERROR);
