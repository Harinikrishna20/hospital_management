<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_doctor();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('../doctor/manage_availability.php');
verify_csrf();
$doctorId = (int)$user['doctor_id'];
$date = (string)($_POST['available_date'] ?? '');
$start = (string)($_POST['start_time'] ?? '');
$end = (string)($_POST['end_time'] ?? '');
$duration = filter_var($_POST['duration_minutes'] ?? '', FILTER_VALIDATE_INT);
$startAt = DateTimeImmutable::createFromFormat('!H:i', $start);
$endAt = DateTimeImmutable::createFromFormat('!H:i', $end);
$validTimes = $startAt && $endAt && $startAt->format('H:i') === $start && $endAt->format('H:i') === $end;
if (!valid_date($date) || $date < date('Y-m-d') || !$validTimes || !$duration || !in_array($duration, [15,30,60], true)
    || $endAt <= $startAt || (($endAt->getTimestamp() - $startAt->getTimestamp()) / 60) % $duration !== 0
    || (($endAt->getTimestamp() - $startAt->getTimestamp()) / 60 / $duration) > 24
    || ($date === date('Y-m-d') && $start <= date('H:i'))) {
    flash('Choose a future date and a valid time range divisible by the selected appointment duration.', 'error');
    go('../doctor/manage_availability.php');
}
$startSeconds = (int)$startAt->format('H') * 3600 + (int)$startAt->format('i') * 60;
$endSeconds = (int)$endAt->format('H') * 3600 + (int)$endAt->format('i') * 60;
$pdo->beginTransaction();
try {
    $insert = $pdo->prepare("INSERT INTO doctor_availability (doctor_id, available_date, start_time, end_time, duration_minutes, status) VALUES (?, ?, ?, ?, ?, 'Available')");
    for ($cursor = $startSeconds; $cursor < $endSeconds; $cursor += $duration * 60) {
        $slotStart = gmdate('H:i:s', $cursor);
        $slotEnd = gmdate('H:i:s', min($cursor + $duration * 60, $endSeconds));
        $insert->execute([$doctorId, $date, $slotStart, $slotEnd, $duration]);
    }
    audit($pdo, (int)$user['id'], 'availability_added', 'doctor', $doctorId, $date . ' ' . $start . '-' . $end);
    $pdo->commit();
    flash('Availability added to your calendar.');
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($exception->getCode() === '23000') {
        flash('One or more of these slots already exist. Review your calendar before adding them again.', 'error');
    } else {
        throw $exception;
    }
}
go('../doctor/manage_availability.php');
