<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('../admin/manage_departments.php');
verify_csrf();
$operation = (string)($_POST['operation'] ?? '');
$departmentId = filter_var($_POST['department_id'] ?? '', FILTER_VALIDATE_INT);
$name = trim((string)($_POST['name'] ?? ''));
$description = trim((string)($_POST['description'] ?? ''));
try {
    if ($operation === 'toggle' && $departmentId) {
        $active = filter_var($_POST['active'] ?? '', FILTER_VALIDATE_INT);
        if (!in_array($active, [0,1], true)) throw new DomainException('Invalid department status.');
        $stmt = $pdo->prepare('UPDATE departments SET is_active = ? WHERE id = ?');
        $stmt->execute([$active, $departmentId]);
        if (!$stmt->rowCount()) throw new DomainException('Department was not found or status did not change.');
        audit($pdo, (int)$admin['id'], $active ? 'department_activated' : 'department_deactivated', 'department', $departmentId);
        flash($active ? 'Department activated.' : 'Department deactivated.');
    } elseif (in_array($operation, ['create','update'], true) && $name !== '' && strlen($name) <= 120 && strlen($description) <= 500) {
        if ($operation === 'create') {
            $stmt = $pdo->prepare('INSERT INTO departments (name, description) VALUES (?, ?)');
            $stmt->execute([$name, $description ?: null]);
            $departmentId = (int)$pdo->lastInsertId();
        } elseif ($departmentId) {
            $stmt = $pdo->prepare('UPDATE departments SET name = ?, description = ? WHERE id = ?');
            $stmt->execute([$name, $description ?: null, $departmentId]);
        } else {
            throw new DomainException('Invalid department.');
        }
        audit($pdo, (int)$admin['id'], 'department_' . $operation, 'department', $departmentId);
        flash($operation === 'create' ? 'Department created.' : 'Department updated.');
    } else {
        throw new DomainException('Enter a valid department name and description.');
    }
} catch (DomainException $exception) {
    flash($exception->getMessage(), 'error');
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') flash('A department with that name already exists.', 'error');
    else throw $exception;
}
go('../admin/manage_departments.php');
