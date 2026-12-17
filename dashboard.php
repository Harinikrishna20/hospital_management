<?php
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();
go(role_home($user['role']));
