<?php
// verify.php – Email verification handler
require_once 'includes/db.php';
require_once 'includes/auth.php';

$message = '';
$type    = 'success';

if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = $_GET['token'];
    $db    = db();

    // Look up token in email_verifications table
    $stmt = $db->prepare("SELECT email FROM email_verifications WHERE token = ? AND expires_at > NOW() LIMIT 1");
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $result = $stmt->get_result();
    $row    = $result->fetch_assoc();
    $stmt->close();

    if ($row) {
        $email = $row['email'];

        // Mark user as verified
        $upd = $db->prepare("UPDATE users SET email_verified = 1 WHERE email = ? AND email_verified = 0");
        $upd->bind_param('s', $email);
        $upd->execute();
        $affected = $upd->affected_rows;
        $upd->close();

        // Delete used token
        $del = $db->prepare("DELETE FROM email_verifications WHERE email = ?");
        $del->bind_param('s', $email);
        $del->execute();
        $del->close();

        if ($affected > 0) {
            $message = "Email verified successfully! You can now <a href='login.php'>log in</a>.";
        } else {
            $type    = 'warning';
            $message = 'Your email is already verified. <a href="login.php">Log in</a>.';
        }
    } else {
        $type    = 'warning';
        $message = 'Invalid or expired verification link. <a href="register.php">Register again</a>.';
    }
} else {
    $type    = 'danger';
    $message = 'No verification token provided.';
}

$page_title = 'Verify Email – JPH Sports Complex';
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
  <div class="auth-card" style="max-width:500px;">
    <div class="logo-wrap">
      <img src="assets/images/logo.png" alt="JPH Logo">
    </div>
    <h2 class="text-center mb-4">Email Verification</h2>
    <div class="alert alert-<?= $type ?> py-3">
      <?= $message ?>
    </div>
    <div class="text-center">
      <a href="login.php" class="btn btn-yellow px-4">Go to Login</a>
      <a href="register.php" class="btn btn-outline-secondary px-4 ms-2">Register New</a>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
