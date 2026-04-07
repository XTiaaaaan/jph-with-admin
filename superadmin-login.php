<?php
// ============================================================
//  superadmin-login.php – Exclusive Super Admin Login
// ============================================================
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'admin/includes/admin_auth.php';

if (is_admin_logged_in()) {
    header('Location: admin/dashboard.php');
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

        // --- Super Admin only ---
        $stmt = $db->prepare("SELECT * FROM admins WHERE email = ? AND role = 'super_admin' AND is_active = 1 LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($admin && verify_password($plain, $admin['password_hash'])) {
            login_admin($admin);
            // Update last login
            $upd = $db->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?");
            $upd->bind_param('i', $admin['id']);
            $upd->execute();
            $upd->close();
            header('Location: admin/dashboard.php');
            exit;
        } else {
            $error = 'Invalid credentials for Super Admin.';
        }
    }
}

$page_title = 'Super Admin Login – JPH Sports Complex';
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
    <h2 class="text-center mb-1">Super Admin Login</h2>
    <p class="text-muted text-center small mb-4">Enter your Super Admin credentials</p>

    <?php if ($error): ?>
    <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" placeholder="superadmin@jph.com"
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
      <button type="submit" class="btn btn-yellow w-100 py-2 mb-3">Sign In as Super Admin</button>
    </form>

    <div class="mt-3 p-3 rounded-3" style="background:#f9f5e7; font-size:0.78rem; color:#666;">
      <strong>Super Admin access only.</strong><br>
      <span class="text-muted">Create via existing admin > Admins page.</span>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('togglePwd').addEventListener('click', () => {
  const inp  = document.getElementById('loginPassword');
  const icon = document.getElementById('eyeIcon');
  if (inp.type === 'password') { 
    inp.type = 'text';     
    icon.className = 'bi bi-eye-slash'; 
  } else {                         
    inp.type = 'password'; 
    icon.className = 'bi bi-eye'; 
  }
});
</script>
</body>
</html>
