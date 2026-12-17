<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/database.php';

$patientEmail = 'demo.patient@medicare.local';
$doctorEmail = 'demo.doctor@medicare.local';
$patientPassword = rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');
$doctorPassword = rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email IN (?, ?)');
    $stmt->execute([$patientEmail, $doctorEmail]);
    if ((int)$stmt->fetchColumn() > 0) {
        throw new DomainException('Demo accounts already exist. No additional demo records were inserted.');
    }

    $stmt = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND is_active = 1 ORDER BY id LIMIT 1");
    $adminId = (int)$stmt->fetchColumn();
    if (!$adminId) {
        throw new DomainException('Create and sign in to an administrator account before seeding demo data.');
    }

    $stmt = $pdo->prepare('SELECT id, is_active FROM departments WHERE name = ?');
    $stmt->execute(['General Medicine']);
    $department = $stmt->fetch();
    if (!$department) {
        $pdo->prepare('INSERT INTO departments (name, description) VALUES (?, ?)')
            ->execute(['General Medicine', 'General outpatient care (demo setup).']);
        $departmentId = (int)$pdo->lastInsertId();
    } elseif (!(int)$department['is_active']) {
        throw new DomainException('The General Medicine department is inactive. Activate it before seeding demo data.');
    } else {
        $departmentId = (int)$department['id'];
    }

    $stmt = $pdo->prepare('INSERT INTO doctors (full_name, specialization, consultation_fee, email, department_id, mobile, qualification, experience_years, active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)');
    $stmt->execute(['Dr. Demo Provider', 'General Medicine', 650.00, $doctorEmail, $departmentId, '0000000002', 'Demo qualification', 5]);
    $doctorId = (int)$pdo->lastInsertId();

    $registrationNo = 'MCDEMO' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
    $stmt = $pdo->prepare('INSERT INTO patients (registration_no, full_name, date_of_birth, gender, email, mobile, address, blood_group, emergency_contact, patient_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([
        $registrationNo,
        'Alex Demo Patient',
        '1992-06-15',
        'Other',
        $patientEmail,
        '0000000001',
        'Demo address - test data only',
        'O+',
        '0000000003',
        'General',
    ]);
    $patientId = (int)$pdo->lastInsertId();

    $stmt = $pdo->prepare("INSERT INTO users (patient_id, name, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, 'patient', 1)");
    $stmt->execute([$patientId, 'Alex Demo Patient', $patientEmail, password_hash($patientPassword, PASSWORD_DEFAULT)]);
    $patientUserId = (int)$pdo->lastInsertId();
    $stmt = $pdo->prepare("INSERT INTO users (doctor_id, name, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, 'doctor', 1)");
    $stmt->execute([$doctorId, 'Dr. Demo Provider', $doctorEmail, password_hash($doctorPassword, PASSWORD_DEFAULT)]);
    $doctorUserId = (int)$pdo->lastInsertId();

    $pastDates = [date('Y-m-d', strtotime('-7 days')), date('Y-m-d', strtotime('-3 days'))];
    $futureDate = date('Y-m-d', strtotime('+3 days'));
    $slotRows = [
        [$pastDates[0], '09:00:00', '09:30:00'],
        [$pastDates[1], '09:00:00', '09:30:00'],
        [$futureDate, '10:00:00', '10:30:00'],
        [$futureDate, '11:00:00', '11:30:00'],
    ];
    $slotInsert = $pdo->prepare("INSERT INTO doctor_availability (doctor_id, available_date, start_time, end_time, duration_minutes, status) VALUES (?, ?, ?, ?, 30, 'Booked')");
    $slotIds = [];
    foreach ($slotRows as [$slotDate, $startTime, $endTime]) {
        $slotInsert->execute([$doctorId, $slotDate, $startTime, $endTime]);
        $slotIds[] = (int)$pdo->lastInsertId();
    }

    $appointmentInsert = $pdo->prepare('INSERT INTO appointments (reference_no, patient_id, doctor_id, availability_id, appointment_date, appointment_time, reason, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $appointments = [];
    $appointmentData = [
        [$slotIds[0], $pastDates[0], '09:00:00', 'Completed', 'DEMO ONLY: sample routine visit for portal testing.'],
        [$slotIds[1], $pastDates[1], '09:00:00', 'Completed', 'DEMO ONLY: sample follow-up for portal testing.'],
        [$slotIds[2], $futureDate, '10:00:00', 'Confirmed', 'DEMO ONLY: sample confirmed appointment.'],
        [$slotIds[3], $futureDate, '11:00:00', 'Pending', 'DEMO ONLY: sample appointment awaiting admin review.'],
    ];
    foreach ($appointmentData as [$slotId, $visitDate, $visitTime, $status, $reason]) {
        $reference = 'APTDEMO' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
        $appointmentInsert->execute([$reference, $patientId, $doctorId, $slotId, $visitDate, $visitTime, $reason, $status]);
        $appointments[] = (int)$pdo->lastInsertId();
    }

    $recordInsert = $pdo->prepare('INSERT INTO medical_records (patient_id, doctor_id, appointment_id, visit_date, symptoms, diagnosis, treatment, consultation_notes, follow_up_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $recordInsert->execute([
        $patientId, $doctorId, $appointments[0], $pastDates[0],
        'DEMO ONLY: sample symptom entry.',
        'Demo diagnosis - not a clinical assessment.',
        'Demo treatment entry for software testing only.',
        'This is synthetic demonstration data, not a real consultation.',
        date('Y-m-d', strtotime('+30 days')),
    ]);
    $recordOne = (int)$pdo->lastInsertId();
    $recordInsert->execute([
        $patientId, $doctorId, $appointments[1], $pastDates[1],
        'DEMO ONLY: sample follow-up symptom entry.',
        'Demo follow-up diagnosis - not a clinical assessment.',
        'Demo follow-up treatment entry for software testing only.',
        'This is synthetic demonstration data, not a real consultation.',
        null,
    ]);
    $recordTwo = (int)$pdo->lastInsertId();

    $prescriptionInsert = $pdo->prepare('INSERT INTO prescriptions (record_id, medicine_name, dosage_instructions, frequency, duration, instructions) VALUES (?, ?, ?, ?, ?, ?)');
    $prescriptionInsert->execute([$recordOne, 'DEMO - not a real medicine', 'Demo instructions only; not for clinical use.', 'Demo frequency', 'Demo duration', 'Synthetic sample prescription for software testing only.']);
    $prescriptionInsert->execute([$recordOne, 'DEMO - sample item 2', 'Demo instructions only; not for clinical use.', 'Demo frequency', 'Demo duration', 'Synthetic sample prescription for software testing only.']);
    $prescriptionInsert->execute([$recordTwo, 'DEMO - follow-up sample', 'Demo instructions only; not for clinical use.', 'Demo frequency', 'Demo duration', 'Synthetic sample prescription for software testing only.']);

    $billInsert = $pdo->prepare('INSERT INTO bills (patient_id, appointment_id, consultation_charges, treatment_charges, other_charges, total_amount, amount_paid, status) VALUES (?, ?, ?, ?, 0, ?, ?, ?)');
    $billInsert->execute([$patientId, $appointments[0], 650.00, 450.00, 1100.00, 400.00, 'Partially Paid']);
    $partialBillId = (int)$pdo->lastInsertId();
    $billInsert->execute([$patientId, $appointments[1], 650.00, 200.00, 850.00, 850.00, 'Paid']);
    $paidBillId = (int)$pdo->lastInsertId();

    $paymentInsert = $pdo->prepare("INSERT INTO payments (receipt_no, bill_id, amount, payment_method, status) VALUES (?, ?, ?, 'UPI', 'Success')");
    $paymentInsert->execute(['RCTDEMO' . date('ymd') . strtoupper(bin2hex(random_bytes(3))), $partialBillId, 400.00]);
    $paymentInsert->execute(['RCTDEMO' . date('ymd') . strtoupper(bin2hex(random_bytes(3))), $paidBillId, 850.00]);

    $pdo->prepare("INSERT INTO announcements (title, body, is_active, created_by) VALUES (?, ?, 1, ?)")
        ->execute([
            'Demo notice - sample data',
            'This announcement is demonstration content created for portal testing. It is not a real hospital notice.',
            $adminId,
        ]);

    $notify = $pdo->prepare('INSERT INTO notifications (user_id, type, message, target_url) VALUES (?, ?, ?, ?)');
    $notify->execute([$patientUserId, 'demo_data', 'Demo records, prescriptions and sample receipts are available in your portal.', 'patient/dashboard.php']);
    $notify->execute([$patientUserId, 'appointment_confirmed', 'Your demo appointment has been confirmed.', 'appointment_status.php']);
    $notify->execute([$doctorUserId, 'appointment_request', 'A demo appointment request is waiting for admin review.', 'doctor/appointment_list.php']);
    $notify->execute([$adminId, 'appointment_request', 'A demo appointment request is waiting for review.', 'admin/appointments.php']);

    $audit = $pdo->prepare('INSERT INTO audit_logs (actor_id, action, entity_type, entity_id, details) VALUES (?, ?, ?, ?, ?)');
    $audit->execute([$adminId, 'demo_data_seeded', 'patient', $patientId, 'Synthetic sample data for local portal testing.']);

    $pdo->commit();
    fwrite(STDOUT, "Demo data added to {$dbName}.\n");
    fwrite(STDOUT, "Patient login: {$patientEmail}\nPatient password: {$patientPassword}\n");
    fwrite(STDOUT, "Doctor login: {$doctorEmail}\nDoctor password: {$doctorPassword}\n");
    fwrite(STDOUT, "All inserted patient, visit, prescription, payment and announcement content is labeled as demo/test data.\n");
} catch (DomainException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $exception;
}
