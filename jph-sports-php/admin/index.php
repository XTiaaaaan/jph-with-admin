<?php
// admin/index.php – redirect to dashboard or login
require_once __DIR__ . '/includes/admin_auth.php';
if (is_admin_logged_in()) {
    header('Location: dashboard.php');
} else {
    header('Location: ../login.php');
}
exit;
