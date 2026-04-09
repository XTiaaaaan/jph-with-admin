<?php
// ============================================================
//  verify_email.php  –  Handles email verification link clicks
//  Validates token, marks account as verified, logs user in.
// ============================================================
require_once 'includes/db.php';
require_once 'includes/auth.php';

$status  = 'error';
$message = 'Invalid or expired verification link.';

$token = trim($_GET['token'] ?? '');

if ($token) {
    $db = db();

    // Look up the token
    $stmt = $db->prepare("SELECT * FROM email_verifications WHERE token = ? LIMIT 1");
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row) {
        // Check expiry
        if (strtotime($row['expires_at']) < time()) {
            $status  = 'expired';
            $message = 'Your verification link has expired. Please register again or request a new link.';
            // Clean up expired token
            $db->query("DELETE FROM email_verifications WHERE token = '" . $db->real_escape_string($token) . "'");
        } else {
            // Mark user as email-verified
            $upd = $db->prepare("UPDATE users SET email_verified = 1 WHERE email = ?");
            $upd->bind_param('s', $row['email']);
            $upd->execute();
            $upd->close();

            // Delete the used token
            $del = $db->prepare("DELETE FROM email_verifications WHERE token = ?");
            $del->bind_param('s', $token);
            $del->execute();
            $del->close();

            $status  = 'success';
            $message = 'Your email has been verified successfully! You can now log in.';
        }
    }
}

$page_title = 'Email Verification – JPH Sports Complex';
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
  <div class="auth-card text-center" style="max-width:440px;">
    <div class="logo-wrap">
      <img src="assets/images/logo.png" alt="JPH Logo">
    </div>

    <?php if ($status === 'success'): ?>
      <div style="font-size:3rem;color:#28a745;margin-bottom:12px;">
        <i class="bi bi-patch-check-fill"></i>
      </div>
      <h2 class="mb-2" style="color:#28a745;">Email Verified!</h2>
      <p class="text-muted small mb-4"><?= htmlspecialchars($message) ?></p>
      <a href="login.php?verified=1" class="btn btn-yellow w-100 py-2">
        <i class="bi bi-box-arrow-in-right me-2"></i>Login Now
      </a>

    <?php elseif ($status === 'expired'): ?>
      <div style="font-size:3rem;color:#f5a623;margin-bottom:12px;">
        <i class="bi bi-clock-history"></i>
      </div>
      <h2 class="mb-2" style="color:#f5a623;">Link Expired</h2>
      <p class="text-muted small mb-4"><?= htmlspecialchars($message) ?></p>
      <a href="register.php" class="btn btn-yellow w-100 py-2">
        <i class="bi bi-arrow-repeat me-2"></i>Register Again
      </a>

    <?php else: ?>
      <div style="font-size:3rem;color:#dc3545;margin-bottom:12px;">
        <i class="bi bi-x-circle-fill"></i>
      </div>
      <h2 class="mb-2" style="color:#dc3545;">Verification Failed</h2>
      <p class="text-muted small mb-4"><?= htmlspecialchars($message) ?></p>
      <a href="register.php" class="btn btn-yellow w-100 py-2">
        <i class="bi bi-arrow-left me-2"></i>Back to Register
      </a>
    <?php endif; ?>

    <p class="mt-3 small text-muted">Need help? Contact us at <a href="mailto:support@jphsports.com" class="auth-link">support@jphsports.com</a></p>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
