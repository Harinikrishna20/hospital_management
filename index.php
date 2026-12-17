<?php
require_once __DIR__ . '/includes/bootstrap.php';
go(current_user() ? role_home(current_user()['role']) : 'login.php');
