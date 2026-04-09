<?php
// ============================================================
//  resend_verification.php  –  Resend email verification link
// ============================================================
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/mailer.php';

$message = '';
$type    = 'info';
$email   = trim($_GET['email'] ?? '');

if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $db   = db();
    $stmt = $db->prepare("SELECT first_name, last_name, email_verified FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user) {
        $message = 'No account found with that email address.';
        $type    = 'danger';
    } elseif ($user['email_verified']) {
        $message = 'This account is already verified. You can log in now.';
        $type    = 'success';
    } else {
        // Delete old tokens
        $del = $db->prepare("DELETE FROM email_verifications WHERE email = ?");
        $del->bind_param('s', $email);
        $del->execute();
        $del->close();

        // Create new token
        $token   = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+24 hours'));
        $ins     = $db->prepare("INSERT INTO email_verifications (email, token, expires_at) VALUES (?,?,?)");
        $ins->bind_param('sss', $email, $token, $expires);
        $ins->execute();
        $ins->close();

        $name = $user['first_name'] . ' ' . $user['last_name'];
        $sent = send_verification_email($email, $name, $token);

        if ($sent) {
            $message = 'Verification email resent to <strong>' . htmlspecialchars($email) . '</strong>. Please check your inbox.';
            $type    = 'success';
        } else {
            $message = 'Failed to send email. Please try again or contact support.';
            $type    = 'danger';
        }
    }
} else {
    $message = 'Invalid email address.';
    $type    = 'danger';
}

$page_title = 'Resend Verification – JPH Sports Complex';
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include 'includes/head.php'; ?></head>
<body>
<nav class="navbar navbar-dark jph-navbar fixed-top px-4">
  <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
    <img src="assets/images/logo.png" alt="JPH" height="38">
    <span class="brand-text">JPH <span class="text-yellow">Sports Complex</span></span>
  </a>
</nav>
<div class="auth-page">
  <div class="auth-card text-center">
    <div class="logo-wrap"><img src="assets/images/logo.png" alt="JPH Logo"></div>
    <h2 class="mb-3">Resend Verification</h2>
    <div class="alert alert-<?= $type ?> small"><?= $message ?></div>
    <a href="login.php" class="btn btn-yellow w-100 mt-2">Back to Login</a>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
