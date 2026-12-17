<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_patient();
header('Content-Type: application/json; charset=utf-8');
$departmentId = filter_input(INPUT_GET, 'department_id', FILTER_VALIDATE_INT);
if (!$departmentId) {
    http_response_code(400);
    echo json_encode(['error' => 'Select a department.']);
    exit;
}
$stmt = $pdo->prepare('SELECT d.id, d.full_name, d.specialization, d.consultation_fee, dep.name AS department FROM doctors d JOIN departments dep ON dep.id = d.department_id WHERE d.department_id = ? AND d.active = 1 AND dep.is_active = 1 ORDER BY d.full_name');
$stmt->execute([$departmentId]);
echo json_encode($stmt->fetchAll(), JSON_THROW_ON_ERROR);
