<?php
// ============================================================
//  register.php  –  User registration with email verification
// ============================================================
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/smtp_helper.php';

if (is_logged_in()) {
    header('Location: account.php');
    exit;
}

$error   = '';
$success = '';
$vals    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first  = trim($_POST['first_name'] ?? '');
    $last   = trim($_POST['last_name']  ?? '');
    $email  = trim($_POST['email']      ?? '');
    $phone  = trim($_POST['phone']      ?? '');
    $pwd    = $_POST['password']        ?? '';
    $pwdC   = $_POST['password_confirm'] ?? '';
    $agree  = isset($_POST['agree_terms']);

    $vals = compact('first', 'last', 'email', 'phone');

    if (!$first || !$last || !$email || !$pwd || !$pwdC) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (!preg_match('/(?=.*[a-z])(?=.*[A-Z]).{8,}/', $pwd)) {
        $error = 'Password must be at least 8 characters with uppercase and lowercase letters.';
    } elseif ($pwd !== $pwdC) {
        $error = 'Passwords do not match.';
    } elseif (!$agree) {
        $error = 'Please agree to the Terms and Conditions.';
    } else {
        $db = db();

        // Check duplicate email
        $stmt = $db->prepare("SELECT id, email_verified FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($existing) {
            if (!$existing['email_verified']) {
                // Resend verification email for unverified account
                $token   = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+24 hours'));

                $del = $db->prepare("DELETE FROM email_verifications WHERE email = ?");
                $del->bind_param('s', $email);
                $del->execute();
                $del->close();

                $ins2 = $db->prepare("INSERT INTO email_verifications (email, token, expires_at) VALUES (?,?,?)");
                $ins2->bind_param('sss', $email, $token, $expires);
                $ins2->execute();
                $ins2->close();

                send_verification_email($email, $first . ' ' . $last, $token);
                $success = 'A new verification email has been sent to <strong>' . htmlspecialchars($email) . '</strong>. Please check your inbox (and spam folder).';
            } else {
                $error = 'An account with this email already exists.';
            }
        } else {
            // Insert new user
            $hash = hash_password($pwd);
            $ins  = $db->prepare("INSERT INTO users (first_name, last_name, email, phone, password_hash, email_verified) VALUES (?,?,?,?,?,0)");
            $ins->bind_param('sssss', $first, $last, $email, $phone, $hash);

            if ($ins->execute()) {
                $ins->close();

                // Save token to email_verifications table
                $token   = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+24 hours'));

                $ins2 = $db->prepare("INSERT INTO email_verifications (email, token, expires_at) VALUES (?,?,?)");
                $ins2->bind_param('sss', $email, $token, $expires);
                $ins2->execute();
                $ins2->close();

                // Send verification email
                $sent = send_verification_email($email, $first . ' ' . $last, $token);

                if ($sent) {
                    $success = 'Account created! A verification email has been sent to <strong>' . htmlspecialchars($email) . '</strong>. Please check your inbox and verify before logging in.';
                } else {
                    $success = 'Account created, but we could not send the verification email. Please contact support.';
                }
                $vals = [];
            } else {
                $error = 'Registration failed. Please try again.';
                $ins->close();
            }
        }
    }
}

$page_title = 'Register – JPH Sports Complex';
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
  <div class="auth-card" style="max-width:460px;">
    <div class="logo-wrap">
      <img src="assets/images/logo.png" alt="JPH Logo">
    </div>
    <h2 class="text-center mb-1">Create Account</h2>
    <p class="text-muted text-center small mb-4">Join JPH Sports Complex today</p>

    <?php if ($error): ?>
    <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
    <div class="alert alert-success py-2 small">
      <i class="bi bi-envelope-check-fill me-1"></i><?= $success ?>
    </div>
    <div class="text-center mt-2">
      <a href="login.php" class="btn btn-yellow w-100 py-2">Go to Login</a>
    </div>
    <?php else: ?>

    <form method="POST" action="register.php">
      <div class="row g-3">
        <div class="col-6">
          <label class="form-label">First Name</label>
          <input type="text" name="first_name" class="form-control" placeholder="Karl"
                 value="<?= htmlspecialchars($vals['first'] ?? '') ?>" required>
        </div>
        <div class="col-6">
          <label class="form-label">Last Name</label>
          <input type="text" name="last_name" class="form-control" placeholder="Abalay"
                 value="<?= htmlspecialchars($vals['last'] ?? '') ?>" required>
        </div>
      </div>
      <div class="mt-3">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" placeholder="spicyking@gmail.com"
               value="<?= htmlspecialchars($vals['email'] ?? '') ?>" required>
        <div class="form-text text-muted small mt-1">
          <i class="bi bi-info-circle"></i> A verification link will be sent to this email.
        </div>
      </div>
      <div class="mt-3">
        <label class="form-label">Phone Number</label>
        <div class="input-group">
          <span class="input-group-text">+63</span>
          <input type="tel" name="phone" id="regPhone" class="form-control"
                 placeholder="9XX XXX XXXX" maxlength="10"
                 value="<?= htmlspecialchars($vals['phone'] ?? '') ?>">
        </div>
      </div>
      <div class="mt-3">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" placeholder="••••••••••" required>
        <div class="error-msg mt-1 small text-muted">Must contain at least 8 characters with uppercase and lowercase letters.</div>
      </div>
      <div class="mt-3 mb-3">
        <label class="form-label">Confirm Password</label>
        <input type="password" name="password_confirm" class="form-control" placeholder="••••••••••" required>
      </div>
      <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" name="agree_terms" id="agreeTerms" <?= isset($_POST['agree_terms']) ? 'checked' : '' ?>>
        <label class="form-check-label small" for="agreeTerms">
          Yes, I agree to the <a href="#" class="auth-link">Terms and Conditions</a>
        </label>
      </div>
      <button type="submit" class="btn btn-yellow w-100 py-2 mb-3">Register &amp; Send Verification</button>
    </form>
    <p class="text-center small text-muted">Already have an account? <a href="login.php" class="auth-link">Login Now</a></p>

    <?php endif; ?>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
<script>
document.getElementById('regPhone').addEventListener('input', function() {
  this.value = this.value.replace(/[^0-9]/g, '');
});
</script>
</body>
</html>
