<?php
// Admin login is now handled through the main login page.
// This file redirects to the frontend login to avoid confusion.
require_once __DIR__ . '/includes/admin_auth.php';

if (is_admin_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

header('Location: ../login.php');
exit;
