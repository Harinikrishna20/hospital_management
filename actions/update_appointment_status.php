<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('../admin/appointments.php');
verify_csrf();
flash('Appointment approvals are managed from the admin review page; doctors complete visits from their consultation workspace.', 'error');
go('../admin/appointments.php');
