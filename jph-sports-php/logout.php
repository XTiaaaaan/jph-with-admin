<?php
// ============================================================
//  logout.php  –  Destroy session and redirect home
// ============================================================
require_once 'includes/auth.php';
logout_user();
header('Location: index.php');
exit;
