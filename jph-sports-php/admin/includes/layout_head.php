<?php
// admin/includes/layout_head.php
// Include at top of every admin page (after require_admin())
// Required: $page_title, $active_nav (string like 'dashboard')

require_once __DIR__ . '/admin_auth.php';
require_admin('../login.php');
$_admin = current_admin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($page_title ?? 'Admin') ?> – JPH Admin</title>
  <!-- Bootstrap 5 -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <!-- Google Fonts: Poppins -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <!-- Admin CSS -->
  <link rel="stylesheet" href="<?= $asset_prefix ?? '' ?>assets/css/admin.css">
</head>
<body>

<!-- Sidebar Overlay (mobile) -->
<div id="sidebarOverlay"></div>

<!-- ============ SIDEBAR ============ -->
<aside id="adminSidebar">
  <a class="sidebar-brand" href="<?= $asset_prefix ?? '' ?>dashboard.php">
    <img src="<?= $asset_prefix ?? '' ?>../assets/images/logo.png" alt="JPH">
    <div>
      <div class="sidebar-brand-text">JPH <span>Sports</span></div>
      <div class="sidebar-brand-badge">Admin</div>
    </div>
  </a>

  <nav class="sidebar-nav">
    <div class="sidebar-section-label">Main</div>

    <div class="nav-item">
      <a href="<?= $asset_prefix ?? '' ?>dashboard.php" class="nav-link <?= ($active_nav??'')==='dashboard' ? 'active' : '' ?>">
        <i class="bi bi-speedometer2"></i>
        <span class="nav-label">Dashboard</span>
      </a>
    </div>

    <div class="sidebar-section-label">Management</div>

    <div class="nav-item">
      <a href="<?= $asset_prefix ?? '' ?>schedules.php" class="nav-link <?= ($active_nav??'')==='schedules' ? 'active' : '' ?>">
        <i class="bi bi-calendar3"></i>
        <span class="nav-label">Schedules</span>
      </a>
    </div>

    <div class="nav-item">
      <a href="<?= $asset_prefix ?? '' ?>bookings.php" class="nav-link <?= ($active_nav??'')==='bookings' ? 'active' : '' ?>">
        <i class="bi bi-receipt-cutoff"></i>
        <span class="nav-label">Bookings</span>
      </a>
    </div>

    <div class="nav-item">
      <a href="<?= $asset_prefix ?? '' ?>payments.php" class="nav-link <?= ($active_nav??'')==='payments' ? 'active' : '' ?>">
        <i class="bi bi-credit-card"></i>
        <span class="nav-label">Payments</span>
      </a>
    </div>

    <div class="nav-item">
      <a href="<?= $asset_prefix ?? '' ?>users.php" class="nav-link <?= ($active_nav??'')==='users' ? 'active' : '' ?>">
        <i class="bi bi-people"></i>
        <span class="nav-label">Users</span>
      </a>
    </div>

    <div class="sidebar-section-label">Settings</div>

    <div class="nav-item">
      <a href="<?= $asset_prefix ?? '' ?>discounts.php" class="nav-link <?= ($active_nav??'')==='discounts' ? 'active' : '' ?>">
        <i class="bi bi-tag"></i>
        <span class="nav-label">Discount Codes</span>
      </a>
    </div>

    <div class="nav-item">
      <a href="<?= $asset_prefix ?? '' ?>admins.php" class="nav-link <?= ($active_nav??'')==='admins' ? 'active' : '' ?>">
        <i class="bi bi-shield-lock"></i>
        <span class="nav-label">Admin Accounts</span>
      </a>
    </div>

    <div class="nav-item">
      <a href="<?= $asset_prefix ?? '' ?>announcements.php" class="nav-link <?= ($active_nav??'')==='announcements' ? 'active' : '' ?>">
        <i class="bi bi-megaphone"></i>
        <span class="nav-label">Announcements</span>
      </a>
    </div>
  </nav>

  <div class="sidebar-footer">
    <div class="nav-item">
      <a href="../index.php" target="_blank" class="nav-link">
        <i class="bi bi-arrow-up-right-square"></i>
        <span class="nav-label">View Website</span>
      </a>
    </div>
    <div class="nav-item">
      <a href="<?= $asset_prefix ?? '' ?>logout.php" class="nav-link">
        <i class="bi bi-box-arrow-left"></i>
        <span class="nav-label">Log Out</span>
      </a>
    </div>
  </div>
</aside>

<!-- ============ TOPBAR ============ -->
<header id="adminTopbar">
  <button class="topbar-toggle" id="sidebarToggle">
    <i class="bi bi-list"></i>
  </button>
  <div class="topbar-breadcrumb">
    <span class="page-title"><?= htmlspecialchars($page_title ?? '') ?></span>
  </div>
  <div class="topbar-actions">
    <a href="../index.php" target="_blank" class="topbar-icon-btn" title="View site">
      <i class="bi bi-globe"></i>
    </a>
    <div class="dropdown">
      <button class="topbar-profile dropdown-toggle" data-bs-toggle="dropdown">
        <div class="avatar"><?= admin_avatar_initials($_admin['full_name']) ?></div>
        <div class="profile-info">
          <div class="profile-name"><?= htmlspecialchars($_admin['full_name']) ?></div>
          <div class="profile-role"><?= $_admin['role'] === 'super_admin' ? 'Super Admin' : 'Admin' ?></div>
        </div>
      </button>
      <ul class="dropdown-menu dropdown-menu-end" style="min-width:200px;border-radius:12px;border:1px solid rgba(55,54,51,0.1);">
        <li><a class="dropdown-item" href="admins.php"><i class="bi bi-person-gear me-2"></i>My Profile</a></li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-left me-2"></i>Log Out</a></li>
      </ul>
    </div>
  </div>
</header>

<!-- ============ MAIN ============ -->
<main id="adminMain">
<?php
// Flash message display
if (!empty($_SESSION['admin_flash'])) {
    $flash = $_SESSION['admin_flash'];
    $type  = $flash['type'] ?? 'info';
    $icon  = $type === 'success' ? 'check-circle-fill' : ($type === 'error' ? 'exclamation-triangle-fill' : 'info-circle-fill');
    echo "<div class=\"admin-alert $type\" data-dismiss=\"1\"><i class=\"bi bi-{$icon}\"></i>" . htmlspecialchars($flash['msg']) . "</div>";
    unset($_SESSION['admin_flash']);
}
?>
