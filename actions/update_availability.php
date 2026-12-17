<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_doctor();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('../doctor/manage_availability.php');
verify_csrf();
$slotId = filter_var($_POST['availability_id'] ?? '', FILTER_VALIDATE_INT);
$operation = (string)($_POST['operation'] ?? '');
if (!$slotId || !in_array($operation, ['block','unblock','delete'], true)) {
    flash('Invalid availability action.', 'error');
    go('../doctor/manage_availability.php');
}
try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT id, status FROM doctor_availability WHERE id = ? AND doctor_id = ? FOR UPDATE');
    $stmt->execute([$slotId, (int)$user['doctor_id']]);
    $slot = $stmt->fetch();
    if (!$slot || $slot['status'] === 'Booked') throw new DomainException('A booked slot cannot be changed.');
    if ($operation === 'delete') {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE availability_id = ? AND status IN ('Pending','Confirmed')");
        $stmt->execute([$slotId]);
        if ((int)$stmt->fetchColumn() > 0) throw new DomainException('A slot with an active appointment cannot be deleted.');
        $stmt = $pdo->prepare('DELETE FROM doctor_availability WHERE id = ? AND doctor_id = ?');
        $stmt->execute([$slotId, (int)$user['doctor_id']]);
    } else {
        $newStatus = $operation === 'block' ? 'Blocked' : 'Available';
        $stmt = $pdo->prepare('UPDATE doctor_availability SET status = ? WHERE id = ? AND doctor_id = ?');
        $stmt->execute([$newStatus, $slotId, (int)$user['doctor_id']]);
    }
    audit($pdo, (int)$user['id'], 'availability_' . $operation, 'availability', $slotId);
    $pdo->commit();
    flash('Availability updated.');
} catch (DomainException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash($exception->getMessage(), 'error');
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $exception;
}
go('../doctor/manage_availability.php');
