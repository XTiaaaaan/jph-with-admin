<?php
// ============================================================
//  superadmin/login.php  –  Superadmin-only login page
//  Only accepts accounts with role = 'super_admin'
// ============================================================
require_once __DIR__ . '/../includes/db.php';
require_once realpath(__DIR__ . '/../admin/includes/admin_auth.php');


if (is_admin_logged_in() && ($_SESSION['jph_admin_role'] ?? '') === 'super_admin') {
    header('Location: ../admin/dashboard.php');
    exit;
} elseif (is_admin_logged_in()) {
    // Logged in but not superadmin — go to normal dashboard
    header('Location: ../admin/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $plain = $_POST['password'] ?? '';

    if (empty($email) || empty($plain)) {
        $error = 'Please fill in all fields.';
    } else {
        $db   = db();
        $stmt = $db->prepare("SELECT * FROM admins WHERE email = ? AND is_active = 1 AND role = 'super_admin' LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($admin && verify_admin_password($plain, $admin['password_hash'])) {
            login_admin($admin);
            $upd = $db->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?");
            $upd->bind_param('i', $admin['id']);
            $upd->execute();
            $upd->close();
            header('Location: ../admin/dashboard.php');
            exit;
        } else {
            $error = 'Invalid credentials or you do not have Superadmin access.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Superadmin Login – JPH Sports Complex</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/styles.css">
</head>
<body>

<nav class="navbar navbar-dark jph-navbar fixed-top px-4">
  <a class="navbar-brand d-flex align-items-center gap-2" href="../index.php">
    <img src="../assets/images/logo.png" alt="JPH" height="38">
    <span class="brand-text">JPH <span class="text-yellow">Sports Complex</span></span>
  </a>
</nav>

<div class="auth-page">
  <div class="auth-card">
    <div class="logo-wrap">
      <img src="../assets/images/logo.png" alt="JPH Logo">
    </div>

    <!-- Superadmin badge -->
    <div class="text-center mb-3">
      <span style="background:#6a0572;color:#fff;padding:5px 18px;border-radius:20px;font-size:0.78rem;font-weight:600;letter-spacing:1px;">
        <i class="bi bi-shield-fill-check me-1"></i>SUPERADMIN PORTAL
      </span>
    </div>

    <h2 class="text-center mb-1">Superadmin Log In</h2>
    <p class="text-muted text-center small mb-4">Restricted access – Superadmins only</p>

    <?php if ($error): ?>
    <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php">
      <div class="mb-3">
        <label class="form-label">Superadmin Email</label>
        <input type="email" name="email" class="form-control" placeholder="superadmin@jph.com"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
      </div>
      <div class="mb-4">
        <label class="form-label">Password</label>
        <div class="position-relative">
          <input type="password" name="password" id="loginPassword" class="form-control pe-5" placeholder="••••••••••" required>
          <button type="button" class="btn btn-sm position-absolute end-0 top-50 translate-middle-y me-1 p-1 text-muted" id="togglePwd">
            <i class="bi bi-eye" id="eyeIcon"></i>
          </button>
        </div>
      </div>
      <button type="submit" class="btn w-100 py-2 mb-3 text-white fw-bold" style="background:#6a0572;">
        <i class="bi bi-shield-fill-check me-2"></i>Sign In as Superadmin
      </button>
    </form>

    <hr>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('togglePwd').addEventListener('click', () => {
  const inp  = document.getElementById('loginPassword');
  const icon = document.getElementById('eyeIcon');
  if (inp.type === 'password') { inp.type = 'text'; icon.className = 'bi bi-eye-slash'; }
  else { inp.type = 'password'; icon.className = 'bi bi-eye'; }
});
</script>
</body>
</html>
