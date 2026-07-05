<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
log_action($pdo, 'Authentication', 'User logged out: ' . $_SESSION['full_name']);
logout();
header('Location: /fms/login.php');
exit;