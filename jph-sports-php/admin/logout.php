<?php
require_once __DIR__ . '/includes/admin_auth.php';
require_once __DIR__ . '/../includes/auth.php';
logout_admin();
logout_user();
header('Location: ../index.php');
exit;
