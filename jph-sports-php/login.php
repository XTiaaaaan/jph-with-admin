<?php
// ============================================================
//  login.php  –  User login page with email_verified check
//  Updated: blocks login if email not yet verified
// ============================================================
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'admin/includes/admin_auth.php';

// Already logged in → redirect
if (is_logged_in() || is_admin_logged_in()) {
    if (is_admin_logged_in()) {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: account.php');
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $plain = $_POST['password'] ?? '';

    if (empty($email) || empty($plain)) {
        $error = 'Please fill in all fields.';
    } else {
        $db = db();

        // --- Check admin accounts first (by email) ---
        $stmt = $db->prepare("SELECT * FROM admins WHERE email = ? AND is_active = 1 LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($admin && verify_password($plain, $admin['password_hash'])) {
            login_admin($admin);
            $upd = $db->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?");
            $upd->bind_param('i', $admin['id']);
            $upd->execute();
            $upd->close();
            header('Location: admin/dashboard.php');
            exit;
        }

        // --- Check regular users ---
        $stmt = $db->prepare("SELECT id, first_name, last_name, email, password_hash, email_verified FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && verify_password($plain, $user['password_hash'])) {
            // NEW: Check email verification
            if (!$user['email_verified']) {
                $error = 'Your email is not verified yet. Please check your inbox for the verification link. <a href="resend_verification.php?email=' . urlencode($email) . '" class="alert-link">Resend verification email</a>';
            } else {
                login_user($user);
                $redirect = $_GET['redirect'] ?? 'index.php';
                header('Location: ' . $redirect);
                exit;
            }
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

$page_title = 'Log In – JPH Sports Complex';
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include 'includes/head.php'; ?></head>
<body>

<!-- MINIMAL NAV -->
<nav class="navbar navbar-dark jph-navbar fixed-top px-4">
  <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
    <img src="assets/images/logo.png" alt="JPH" height="38">
    <span class="brand-text">JPH <span class="text-yellow">Sports Complex</span></span>
  </a>
</nav>

<div class="auth-page">
  <div class="auth-card">
    <div class="logo-wrap">
      <img src="assets/images/logo.png" alt="JPH Logo">
    </div>
    <h2 class="text-center mb-1">Welcome Back</h2>
    <p class="text-muted text-center small mb-4">Sign in to your account</p>

    <?php if ($error): ?>
    <div class="alert alert-danger py-2 small"><?= $error ?></div>
    <?php endif; ?>

    <?php if (isset($_GET['registered'])): ?>
    <div class="alert alert-success py-2 small">
      <i class="bi bi-envelope-check me-1"></i>
      Account created! Please verify your email before logging in.
    </div>
    <?php endif; ?>

    <?php if (isset($_GET['verified'])): ?>
    <div class="alert alert-success py-2 small">
      <i class="bi bi-patch-check me-1"></i>
      Email verified! You can now log in.
    </div>
    <?php endif; ?>

    <form method="POST" action="login.php<?= isset($_GET['redirect']) ? '?redirect='.urlencode($_GET['redirect']) : '' ?>">
      <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" placeholder="spicyking@gmail.com"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
      </div>
      <div class="mb-2">
        <label class="form-label">Password</label>
        <div class="position-relative">
          <input type="password" name="password" id="loginPassword" class="form-control pe-5" placeholder="••••••••••" required>
          <button type="button" class="btn btn-sm position-absolute end-0 top-50 translate-middle-y me-1 p-1 text-muted" id="togglePwd">
            <i class="bi bi-eye" id="eyeIcon"></i>
          </button>
        </div>
      </div>
      <div class="text-end mb-3">
        <a href="#" class="auth-link small">Forgot password?</a>
      </div>
      <button type="submit" class="btn btn-yellow w-100 py-2 mb-3">Sign In</button>
    </form>

    <p class="text-center small text-muted">No account yet? <a href="register.php" class="auth-link">Register Now</a></p>

  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
<script>
document.getElementById('togglePwd').addEventListener('click', () => {
  const inp  = document.getElementById('loginPassword');
  const icon = document.getElementById('eyeIcon');
  if (inp.type === 'password') { inp.type = 'text';     icon.className = 'bi bi-eye-slash'; }
  else                         { inp.type = 'password'; icon.className = 'bi bi-eye'; }
});
</script>
</body>
</html>
