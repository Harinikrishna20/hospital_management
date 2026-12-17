<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../config/database.php';

function column_exists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $stmt->execute([$table, $column]);
    return (int)$stmt->fetchColumn() > 0;
}

function constraint_exists(PDO $pdo, string $name): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = ?');
    $stmt->execute([$name]);
    return (int)$stmt->fetchColumn() > 0;
}

$pdo->exec("CREATE TABLE IF NOT EXISTS departments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL UNIQUE,
    description VARCHAR(500) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");
$departments = ['Cardiology','Neurology','Orthopedics','Dermatology','Pediatrics','General Medicine','ENT','Gynecology'];
$insertDepartment = $pdo->prepare('INSERT IGNORE INTO departments (name) VALUES (?)');
foreach ($departments as $department) $insertDepartment->execute([$department]);

$doctorColumns = [
    'department_id' => 'BIGINT UNSIGNED NULL',
    'mobile' => 'VARCHAR(20) NULL',
    'qualification' => 'VARCHAR(160) NULL',
    'experience_years' => 'SMALLINT UNSIGNED NOT NULL DEFAULT 0',
];
foreach ($doctorColumns as $column => $definition) {
    if (!column_exists($pdo, 'doctors', $column)) $pdo->exec("ALTER TABLE doctors ADD COLUMN {$column} {$definition}");
}
$pdo->exec('UPDATE doctors d JOIN departments dep ON dep.name = d.specialization SET d.department_id = dep.id WHERE d.department_id IS NULL');
if (!constraint_exists($pdo, 'fk_doctors_department')) {
    $pdo->exec('ALTER TABLE doctors ADD CONSTRAINT fk_doctors_department FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL');
}

$userColumns = [
    'doctor_id' => 'BIGINT UNSIGNED NULL',
    'is_active' => 'TINYINT(1) NOT NULL DEFAULT 1',
];
foreach ($userColumns as $column => $definition) {
    if (!column_exists($pdo, 'users', $column)) $pdo->exec("ALTER TABLE users ADD COLUMN {$column} {$definition}");
}
if (!constraint_exists($pdo, 'fk_users_doctor')) {
    $pdo->exec('ALTER TABLE users ADD CONSTRAINT fk_users_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE SET NULL');
}

$pdo->exec("CREATE TABLE IF NOT EXISTS doctor_availability (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    doctor_id BIGINT UNSIGNED NOT NULL,
    available_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    duration_minutes SMALLINT UNSIGNED NOT NULL,
    status ENUM('Available','Blocked','Booked') NOT NULL DEFAULT 'Available',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_availability_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
    UNIQUE KEY uq_doctor_availability_slot (doctor_id, available_date, start_time),
    KEY idx_availability_lookup (available_date, status, doctor_id)
) ENGINE=InnoDB");

$appointmentColumns = [
    'availability_id' => 'BIGINT UNSIGNED NULL',
    'rejection_remarks' => 'VARCHAR(500) NULL',
    'consultation_notes' => 'TEXT NULL',
];
foreach ($appointmentColumns as $column => $definition) {
    if (!column_exists($pdo, 'appointments', $column)) $pdo->exec("ALTER TABLE appointments ADD COLUMN {$column} {$definition}");
}
$pdo->exec("ALTER TABLE appointments MODIFY COLUMN status ENUM('Pending','Confirmed','Rejected','Completed','Cancelled') NOT NULL DEFAULT 'Pending'");
if (!constraint_exists($pdo, 'fk_appointments_availability')) {
    $pdo->exec('ALTER TABLE appointments ADD CONSTRAINT fk_appointments_availability FOREIGN KEY (availability_id) REFERENCES doctor_availability(id) ON DELETE SET NULL');
}

foreach ([
    'treatment' => 'TEXT NULL',
    'consultation_notes' => 'TEXT NULL',
] as $column => $definition) {
    if (!column_exists($pdo, 'medical_records', $column)) $pdo->exec("ALTER TABLE medical_records ADD COLUMN {$column} {$definition}");
}
foreach ([
    'frequency' => 'VARCHAR(80) NULL',
    'duration' => 'VARCHAR(100) NULL',
    'instructions' => 'VARCHAR(500) NULL',
] as $column => $definition) {
    if (!column_exists($pdo, 'prescriptions', $column)) $pdo->exec("ALTER TABLE prescriptions ADD COLUMN {$column} {$definition}");
}
if (!column_exists($pdo, 'bills', 'other_charges')) $pdo->exec('ALTER TABLE bills ADD COLUMN other_charges DECIMAL(10,2) NOT NULL DEFAULT 0');

$pdo->exec("CREATE TABLE IF NOT EXISTS doctor_schedules (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    doctor_id BIGINT UNSIGNED NOT NULL,
    weekday TINYINT UNSIGNED NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    duration_minutes SMALLINT UNSIGNED NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_schedules_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
    UNIQUE KEY uq_doctor_weekday_start (doctor_id, weekday, start_time)
) ENGINE=InnoDB");
$pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    type VARCHAR(60) NOT NULL,
    message VARCHAR(500) NOT NULL,
    target_url VARCHAR(255) NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    KEY idx_notifications_user (user_id, is_read, created_at)
) ENGINE=InnoDB");
$pdo->exec("CREATE TABLE IF NOT EXISTS audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_id BIGINT UNSIGNED NULL,
    action VARCHAR(80) NOT NULL,
    entity_type VARCHAR(80) NOT NULL,
    entity_id BIGINT UNSIGNED NULL,
    details TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_actor FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL,
    KEY idx_audit_entity (entity_type, entity_id, created_at)
) ENGINE=InnoDB");

fwrite(STDOUT, "Role and appointment workflow migration completed for {$dbName}.\n");
