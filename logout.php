<?php
require_once __DIR__ . '/includes/bootstrap.php';
$_SESSION = []; session_destroy(); session_start(); session_regenerate_id(true);
$_SESSION['flash'] = ['ok', 'You have been signed out. See you soon.', 'Signed out'];
header('Location: ' . url('login.php')); exit;
