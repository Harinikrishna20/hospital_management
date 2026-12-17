<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$pageTitle = 'Manage patients';
$activePage = 'patients';
$term = trim((string)($_GET['q'] ?? ''));
if (strlen($term) > 80) $term = substr($term, 0, 80);
$sql = 'SELECT p.id, p.registration_no, p.full_name, p.email, p.mobile, p.created_at, u.id AS user_id, u.is_active, (SELECT COUNT(*) FROM appointments a WHERE a.patient_id = p.id) AS appointment_count, (SELECT COUNT(*) FROM bills b WHERE b.patient_id = p.id AND b.status != \'Paid\') AS pending_bills FROM patients p LEFT JOIN users u ON u.patient_id = p.id AND u.role = \'patient\'';
if ($term !== '') {
    $like = '%' . $term . '%';
    $stmt = $pdo->prepare($sql . ' WHERE p.full_name LIKE ? OR p.registration_no LIKE ? OR p.email LIKE ? ORDER BY p.created_at DESC LIMIT 200');
    $stmt->execute([$like, $like, $like]);
} else {
    $stmt = $pdo->query($sql . ' ORDER BY p.created_at DESC LIMIT 200');
}
$patients = $stmt->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="page-title-row"><div><span class="eyebrow">ADMINISTRATION</span><h1>Patient directory</h1><p>Search registered patients, review activity and manage portal account access.</p></div><a class="btn btn-primary" href="<?= e(portal_url('patient_registration.php')) ?>">＋ Register patient</a></div>
<form class="search-page-form compact-search" action="<?= e(portal_url('admin/manage_patients.php')) ?>" method="get"><input type="search" name="q" value="<?= e($term) ?>" maxlength="80" placeholder="Patient name, registration number or email"><button class="btn btn-soft" type="submit">Search</button></form>
<section class="panel table-panel"><div class="panel-heading"><div><span class="eyebrow">PATIENT RECORDS</span><h2><?= count($patients) ?> patient<?= count($patients) === 1 ? '' : 's' ?><?= $term !== '' ? ' found' : '' ?></h2></div></div><?php if ($patients): ?><div class="table-wrap"><table><thead><tr><th>Patient</th><th>Contact</th><th>Appointments</th><th>Pending bills</th><th>Portal access</th><th>Action</th></tr></thead><tbody><?php foreach ($patients as $patient): ?><tr><td><strong><?= e($patient['full_name']) ?></strong><small class="mono"><?= e($patient['registration_no']) ?></small></td><td><?= e($patient['email']) ?><small><?= e($patient['mobile']) ?></small></td><td><?= (int)$patient['appointment_count'] ?></td><td><?= (int)$patient['pending_bills'] ?></td><td><?php if ($patient['user_id']): ?><span class="status-pill <?= (int)$patient['is_active'] ? 'status-green' : 'status-cancelled' ?>"><?= (int)$patient['is_active'] ? 'Active' : 'Disabled' ?></span><?php else: ?><span class="status-pill">No login</span><?php endif; ?></td><td><?php if ($patient['user_id']): ?><form action="<?= e(portal_url('actions/admin_patient.php')) ?>" method="post" class="inline-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="patient_id" value="<?= (int)$patient['id'] ?>"><input type="hidden" name="active" value="<?= (int)$patient['is_active'] ? '0' : '1' ?>"><button class="text-button"><?= (int)$patient['is_active'] ? 'Disable login' : 'Enable login' ?></button></form><?php else: ?><details class="edit-record"><summary>Create login</summary><form action="<?= e(portal_url('actions/admin_patient.php')) ?>" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="patient_id" value="<?= (int)$patient['id'] ?>"><input type="hidden" name="operation" value="create_login"><label>Initial password<input name="password" type="password" minlength="12" maxlength="4096" required autocomplete="new-password"></label><button class="btn btn-small btn-soft">Create patient login</button></form></details><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><div class="empty-state compact"><strong>No matching patients</strong></div><?php endif; ?></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
