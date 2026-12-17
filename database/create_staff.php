<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../config/database.php';

fwrite(STDOUT, 'Staff full name: ');
$name = trim((string)fgets(STDIN));
fwrite(STDOUT, 'Staff email: ');
$email = strtolower(trim((string)fgets(STDIN)));
fwrite(STDOUT, 'Role (admin or staff) [admin]: ');
$role = strtolower(trim((string)fgets(STDIN)));
if ($role === '') $role = 'admin';
fwrite(STDOUT, 'Staff password (12+ characters): ');
$password = trim((string)fgets(STDIN));
if ($name === '' || strlen($name) > 120 || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || !in_array($role, ['admin', 'staff'], true) || strlen($password) < 12 || strlen($password) > 4096) {
    fwrite(STDERR, "A name, valid email, supported role and password of 12 to 4096 characters are required.\n");
    exit(1);
}
try {
    $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
    $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
    fwrite(STDOUT, ucfirst($role) . " account created for {$email}.\n");
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        fwrite(STDERR, "An account already uses that email address.\n");
        exit(1);
    }
    throw $exception;
}
