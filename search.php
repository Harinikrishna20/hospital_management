<?php
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();
$pageTitle = 'Search';
$term = trim((string)($_GET['q'] ?? ''));
if (strlen($term) > 80) $term = substr($term, 0, 80);
$staff = in_array($user['role'], ['staff','admin'], true);
$results = ['Doctors' => [], 'Appointments' => [], 'Medical records' => [], 'Bills' => [], 'Patients' => []];
if ($term !== '') {
    $like = '%' . $term . '%';
    $stmt = $pdo->prepare('SELECT full_name, specialization, consultation_fee FROM doctors WHERE active = 1 AND (full_name LIKE ? OR specialization LIKE ?) ORDER BY full_name LIMIT 20');
    $stmt->execute([$like, $like]);
    $results['Doctors'] = $stmt->fetchAll();

    if ($staff) {
        $stmt = $pdo->prepare('SELECT a.reference_no, a.appointment_date, a.status, p.full_name AS patient_name, d.full_name AS doctor_name FROM appointments a JOIN patients p ON p.id = a.patient_id JOIN doctors d ON d.id = a.doctor_id WHERE a.reference_no LIKE ? OR p.full_name LIKE ? OR d.full_name LIKE ? ORDER BY a.appointment_date DESC LIMIT 20');
        $stmt->execute([$like, $like, $like]);
        $results['Appointments'] = $stmt->fetchAll();
        $stmt = $pdo->prepare('SELECT mr.visit_date, mr.diagnosis, p.full_name AS patient_name, d.full_name AS doctor_name FROM medical_records mr JOIN patients p ON p.id = mr.patient_id JOIN doctors d ON d.id = mr.doctor_id WHERE mr.diagnosis LIKE ? OR mr.symptoms LIKE ? OR p.full_name LIKE ? ORDER BY mr.visit_date DESC LIMIT 20');
        $stmt->execute([$like, $like, $like]);
        $results['Medical records'] = $stmt->fetchAll();
        $stmt = $pdo->prepare('SELECT id, full_name, registration_no FROM patients WHERE full_name LIKE ? OR registration_no LIKE ? ORDER BY full_name LIMIT 20');
        $stmt->execute([$like, $like]);
        $results['Patients'] = $stmt->fetchAll();
        $stmt = $pdo->prepare('SELECT b.id, b.status, b.total_amount, p.full_name AS patient_name FROM bills b JOIN patients p ON p.id = b.patient_id WHERE p.full_name LIKE ? ORDER BY b.created_at DESC LIMIT 20');
        $stmt->execute([$like]);
        $results['Bills'] = $stmt->fetchAll();
    } elseif ($user['role'] === 'doctor') {
        $doctorId = (int)$user['doctor_id'];
        $stmt = $pdo->prepare('SELECT a.reference_no, a.appointment_date, a.status, p.full_name AS patient_name, d.full_name AS doctor_name FROM appointments a JOIN patients p ON p.id = a.patient_id JOIN doctors d ON d.id = a.doctor_id WHERE a.doctor_id = ? AND (a.reference_no LIKE ? OR p.full_name LIKE ?) ORDER BY a.appointment_date DESC LIMIT 20');
        $stmt->execute([$doctorId, $like, $like]);
        $results['Appointments'] = $stmt->fetchAll();
        $stmt = $pdo->prepare('SELECT mr.visit_date, mr.diagnosis, p.full_name AS patient_name, d.full_name AS doctor_name FROM medical_records mr JOIN patients p ON p.id = mr.patient_id JOIN doctors d ON d.id = mr.doctor_id WHERE mr.doctor_id = ? AND (mr.diagnosis LIKE ? OR mr.symptoms LIKE ? OR p.full_name LIKE ?) ORDER BY mr.visit_date DESC LIMIT 20');
        $stmt->execute([$doctorId, $like, $like, $like]);
        $results['Medical records'] = $stmt->fetchAll();
        $stmt = $pdo->prepare("SELECT DISTINCT p.id, p.full_name, p.registration_no FROM patients p JOIN appointments a ON a.patient_id = p.id WHERE a.doctor_id = ? AND (p.full_name LIKE ? OR p.registration_no LIKE ?) ORDER BY p.full_name LIMIT 20");
        $stmt->execute([$doctorId, $like, $like]);
        $results['Patients'] = $stmt->fetchAll();
    } else {
        $patientId = patient_id_for($user);
        $stmt = $pdo->prepare('SELECT a.reference_no, a.appointment_date, a.status, d.full_name AS doctor_name FROM appointments a JOIN doctors d ON d.id = a.doctor_id WHERE a.patient_id = ? AND (a.reference_no LIKE ? OR d.full_name LIKE ?) ORDER BY a.appointment_date DESC LIMIT 20');
        $stmt->execute([$patientId, $like, $like]);
        $results['Appointments'] = $stmt->fetchAll();
        $stmt = $pdo->prepare('SELECT mr.visit_date, mr.diagnosis, d.full_name AS doctor_name FROM medical_records mr JOIN doctors d ON d.id = mr.doctor_id WHERE mr.patient_id = ? AND (mr.diagnosis LIKE ? OR mr.symptoms LIKE ?) ORDER BY mr.visit_date DESC LIMIT 20');
        $stmt->execute([$patientId, $like, $like]);
        $results['Medical records'] = $stmt->fetchAll();
        $stmt = $pdo->prepare('SELECT b.id, b.status, b.total_amount FROM bills b WHERE b.patient_id = ? AND (CAST(b.id AS CHAR) LIKE ? OR b.status LIKE ?) ORDER BY b.created_at DESC LIMIT 20');
        $stmt->execute([$patientId, $like, $like]);
        $results['Bills'] = $stmt->fetchAll();
    }
}
$pageTitle = 'Search';
$activePage = '';
require __DIR__ . '/includes/header.php';
?>
<div class="page-title-row"><div><span class="eyebrow">FIND WHAT YOU NEED</span><h1>Search MediCare</h1><p>Search doctors, appointments, care records and billing information.</p></div></div>
<form class="search-page-form" action="search.php" method="get"><input type="search" name="q" value="<?= e($term) ?>" maxlength="80" placeholder="Try a doctor name, reference or diagnosis" required><button class="btn btn-primary" type="submit">Search</button></form>
<?php if ($term !== ''): $totalResults = array_sum(array_map('count', $results)); ?><p class="search-summary"><?= $totalResults ?> result<?= $totalResults === 1 ? '' : 's' ?> for <strong><?= e($term) ?></strong></p>
    <?php if (!$totalResults): ?><section class="panel empty-state"><div>⌕</div><strong>No matching results</strong><span>Try a different doctor name, appointment reference or keyword.</span></section><?php endif; ?>
    <?php foreach ($results as $category => $items): if (!$items) continue; ?>
    <section class="panel search-results"><div class="panel-heading"><div><span class="eyebrow">MATCHING RESULTS</span><h2><?= e($category) ?></h2></div></div>
        <?php foreach ($items as $item): ?>
        <?php
        $title = '';
        $detail = '';
        $link = 'appointments.php';
        if ($category === 'Doctors') { $title = $item['full_name']; $detail = $item['specialization'] . ' · Consultation ₹' . number_format((float)$item['consultation_fee'], 2); }
        elseif ($category === 'Appointments') { $title = $item['reference_no'] . ' · ' . $item['doctor_name']; $detail = (isset($item['patient_name']) ? $item['patient_name'] . ' · ' : '') . date('M j, Y', strtotime($item['appointment_date'])) . ' · ' . $item['status']; $link = $staff ? 'appointments.php' : 'appointment_status.php'; }
        elseif ($category === 'Medical records') { $title = $item['diagnosis']; $detail = (isset($item['patient_name']) ? $item['patient_name'] . ' · ' : '') . $item['doctor_name'] . ' · ' . date('M j, Y', strtotime($item['visit_date'])); $link = 'medical_records.php'; }
        elseif ($category === 'Patients') { $title = $item['full_name']; $detail = $item['registration_no']; $link = 'medical_records.php'; }
        else { $title = 'Bill #' . $item['id'] . (isset($item['patient_name']) ? ' · ' . $item['patient_name'] : ''); $detail = $item['status'] . ' · ₹' . number_format((float)$item['total_amount'], 2); $link = 'payments.php'; }
        ?>
        <a class="search-result" href="<?= e($link) ?>"><span class="search-result-icon">⌕</span><span><strong><?= e($title) ?></strong><small><?= e($detail) ?></small></span><b>→</b></a>
        <?php endforeach; ?>
    </section>
    <?php endforeach; ?>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
