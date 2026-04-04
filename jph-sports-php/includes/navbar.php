<?php
// ============================================================
//  includes/navbar.php  –  Shared navigation bar
//  Requires: $current_page variable set before inclusion
//  e.g. $current_page = 'home';
// ============================================================
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/auth.php';
$_user = current_user();
?>
<nav class="navbar navbar-expand-lg navbar-dark jph-navbar fixed-top" id="mainNav">
  <div class="container-fluid px-3 px-lg-4">
    <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
      <img src="assets/images/logo.png" alt="JPH Logo" height="42">
      <span class="brand-text">JPH <span class="text-yellow">Sports Complex</span></span>
    </a>
    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
      <ul class="navbar-nav align-items-lg-center gap-lg-1">

        <!-- HOME -->
        <li class="nav-item dropdown mega-dropdown">
          <a class="nav-link fw-semibold <?= ($current_page??'')==='home'?'active':'' ?>" href="index.php" role="button" data-bs-toggle="dropdown">Home</a>
          <ul class="dropdown-menu jph-dropdown">
            <li><a class="dropdown-item" href="index.php#facility-status"><i class="bi bi-check-circle me-2 text-yellow"></i>Facility Status List</a></li>
            <li><a class="dropdown-item" href="index.php#top-deals"><i class="bi bi-fire me-2 text-yellow"></i>Today's Top Deals</a></li>
            <li><a class="dropdown-item" href="schedules.php"><i class="bi bi-lightning me-2 text-yellow"></i>Quick-Book Button</a></li>
            <li><a class="dropdown-item" href="index.php#announcements"><i class="bi bi-megaphone me-2 text-yellow"></i>Announcements</a></li>
            <li><a class="dropdown-item" href="index.php#contact"><i class="bi bi-telephone me-2 text-yellow"></i>Contact &amp; Location</a></li>
          </ul>
        </li>

        <!-- VENUE -->
        <li class="nav-item dropdown mega-dropdown">
          <a class="nav-link fw-semibold <?= ($current_page??'')==='venue'?'active':'' ?>" href="venue.php" role="button" data-bs-toggle="dropdown">Venue</a>
          <ul class="dropdown-menu jph-dropdown">
            <li><a class="dropdown-item" href="venue.php#basketball-volleyball"><i class="bi bi-dribbble me-2 text-yellow"></i>Basketball / Volleyball Details</a></li>
            <li><a class="dropdown-item" href="venue.php#badminton-tennis"><i class="bi bi-activity me-2 text-yellow"></i>Badminton / Tennis Details</a></li>
            <li><a class="dropdown-item" href="venue.php#amenities"><i class="bi bi-bag me-2 text-yellow"></i>Standard Amenities</a></li>
            <li><a class="dropdown-item" href="venue.php#equipment"><i class="bi bi-gear me-2 text-yellow"></i>Equipment Rental</a></li>
            <li><a class="dropdown-item" href="venue.php#event-booking"><i class="bi bi-calendar-event me-2 text-yellow"></i>Event Booking</a></li>
          </ul>
        </li>

        <!-- SCHEDULES -->
        <li class="nav-item dropdown mega-dropdown">
          <a class="nav-link fw-semibold <?= ($current_page??'')==='schedules'?'active':'' ?>" href="schedules.php" role="button" data-bs-toggle="dropdown">Schedules</a>
          <ul class="dropdown-menu jph-dropdown">
            <li><a class="dropdown-item" href="schedules.php#time-slots"><i class="bi bi-clock me-2 text-yellow"></i>Hourly Time-Slot</a></li>
            <li><a class="dropdown-item" href="schedules.php#date-nav"><i class="bi bi-calendar3 me-2 text-yellow"></i>Date Navigator</a></li>
            <li><a class="dropdown-item" href="schedules.php#sport-filter"><i class="bi bi-funnel me-2 text-yellow"></i>Sport Filter Buttons</a></li>
            <li><a class="dropdown-item" href="schedules.php#booking-summary"><i class="bi bi-receipt me-2 text-yellow"></i>Booking Summary</a></li>
            <li><a class="dropdown-item" href="schedules.php#slot-locking"><i class="bi bi-lock me-2 text-yellow"></i>Live Slot Locking</a></li>
          </ul>
        </li>

        <!-- PAYMENTS -->
        <li class="nav-item dropdown mega-dropdown">
          <a class="nav-link fw-semibold <?= ($current_page??'')==='payments'?'active':'' ?>" href="payments.php" role="button" data-bs-toggle="dropdown">Payments</a>
          <ul class="dropdown-menu jph-dropdown">
            <li><a class="dropdown-item" href="payments.php#method"><i class="bi bi-credit-card me-2 text-yellow"></i>Payment Method Selection</a></li>
            <li><a class="dropdown-item" href="payments.php#breakdown"><i class="bi bi-list-ol me-2 text-yellow"></i>Price Breakdown</a></li>
            <li><a class="dropdown-item" href="payments.php#discount"><i class="bi bi-tag me-2 text-yellow"></i>Discount Code</a></li>
            <li><a class="dropdown-item" href="payments.php#erecipient"><i class="bi bi-envelope-check me-2 text-yellow"></i>E-Recipient</a></li>
            <li><a class="dropdown-item" href="payments.php#cancellation"><i class="bi bi-x-circle me-2 text-yellow"></i>Cancellation Status</a></li>
          </ul>
        </li>

        <?php if ($_user): ?>
        <!-- ACCOUNT (logged in) -->
        <li class="nav-item dropdown mega-dropdown" id="navAccountMenu">
          <a class="nav-link fw-semibold d-flex align-items-center gap-1" href="#" role="button" data-bs-toggle="dropdown">
            <i class="bi bi-person-circle fs-4 text-yellow"></i>
          </a>
          <ul class="dropdown-menu jph-dropdown dropdown-menu-end">
            <li><a class="dropdown-item" href="account.php#upcoming"><i class="bi bi-calendar-check me-2 text-yellow"></i>Upcoming Sessions</a></li>
            <li><a class="dropdown-item" href="account.php#past"><i class="bi bi-clock-history me-2 text-yellow"></i>Past Activity Log</a></li>
            <li><a class="dropdown-item" href="account.php#student"><i class="bi bi-mortarboard me-2 text-yellow"></i>Student Verification</a></li>
            <li><a class="dropdown-item" href="account.php#profile"><i class="bi bi-person-gear me-2 text-yellow"></i>Profile Settings</a></li>
            <li><a class="dropdown-item" href="account.php#support"><i class="bi bi-headset me-2 text-yellow"></i>Support Ticket Form</a></li>
            <li><hr class="dropdown-divider border-secondary"></li>
            <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Log Out</a></li>
          </ul>
        </li>
        <?php else: ?>
        <!-- LOGIN BTN (logged out) -->
        <li class="nav-item" id="navLoginBtn">
          <a class="btn btn-yellow ms-lg-2 px-4" href="login.php">Log in</a>
        </li>
        <?php endif; ?>

      </ul>
    </div>
  </div>
</nav>
