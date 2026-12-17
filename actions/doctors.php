<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_patient();
header('Content-Type: application/json; charset=utf-8');
$doctors = $pdo->query('SELECT id, full_name, specialization, consultation_fee FROM doctors WHERE active = 1 ORDER BY full_name')->fetchAll();
echo json_encode($doctors, JSON_THROW_ON_ERROR);
