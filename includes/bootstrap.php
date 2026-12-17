<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off', 'samesite' => 'Lax']);
    session_start();
}
require_once __DIR__ . '/../config/database.php';

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        exit('Invalid request token. Refresh the page and try again.');
    }
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        header('Location: ' . portal_url('login.php'));
        exit;
    }
    global $pdo;
    $stmt = $pdo->prepare('SELECT id, patient_id, doctor_id, name, email, role, is_active FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$user['id']]);
    $freshUser = $stmt->fetch();
    if (!$freshUser || !(int)$freshUser['is_active']) {
        unset($_SESSION['user']);
        session_regenerate_id(true);
        flash('Your account is inactive. Contact hospital administration for help.', 'error');
        header('Location: ' . portal_url('login.php'));
        exit;
    }
    if ($freshUser['role'] === 'doctor' && !empty($freshUser['doctor_id'])) {
        $stmt = $pdo->prepare('SELECT active FROM doctors WHERE id = ?');
        $stmt->execute([(int)$freshUser['doctor_id']]);
        if (!(int)$stmt->fetchColumn()) {
            unset($_SESSION['user']);
            session_regenerate_id(true);
            flash('Your doctor profile is inactive. Contact hospital administration for help.', 'error');
            header('Location: ' . portal_url('login.php'));
            exit;
        }
    }
    $_SESSION['user'] = $freshUser;
    return $freshUser;
}

function require_staff(): array
{
    $user = require_login();
    if (!in_array($user['role'], ['staff', 'doctor', 'admin'], true)) {
        http_response_code(403);
        exit('You do not have permission to access this page.');
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if (!in_array($user['role'], ['admin', 'staff'], true)) {
        http_response_code(403);
        exit('Administrator access is required.');
    }
    return $user;
}

function require_doctor(): array
{
    $user = require_login();
    if ($user['role'] !== 'doctor' || empty($user['doctor_id'])) {
        http_response_code(403);
        exit('This account is not linked to an active doctor profile.');
    }
    return $user;
}

function require_patient(): array
{
    $user = require_login();
    if ($user['role'] !== 'patient' || empty($user['patient_id'])) {
        http_response_code(403);
        exit('Patient access is required.');
    }
    return $user;
}

function role_home(string $role): string
{
    if ($role === 'doctor') return 'doctor/dashboard.php';
    if (in_array($role, ['admin', 'staff'], true)) return 'admin/dashboard.php';
    return 'patient/dashboard.php';
}

function portal_url(string $path): string
{
    $directory = str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/')));
    if (preg_match('~/(patient|doctor|admin|actions|database)$~', $directory)) $directory = dirname($directory);
    return rtrim($directory, '/') . '/' . ltrim($path, '/');
}

function add_notification(PDO $pdo, int $userId, string $type, string $message, ?string $target = null): void
{
    $stmt = $pdo->prepare('INSERT INTO notifications (user_id, type, message, target_url) VALUES (?, ?, ?, ?)');
    $stmt->execute([$userId, $type, $message, $target]);
}

function audit(PDO $pdo, ?int $actorId, string $action, string $entityType, ?int $entityId, ?string $details = null): void
{
    $stmt = $pdo->prepare('INSERT INTO audit_logs (actor_id, action, entity_type, entity_id, details) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$actorId, $action, $entityType, $entityId, $details]);
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function go(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function patient_id_for(array $user): int
{
    if (empty($user['patient_id'])) {
        http_response_code(403);
        exit('This account is not linked to a patient profile.');
    }
    return (int)$user['patient_id'];
}

function valid_date(string $value): bool
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}
