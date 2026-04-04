<?php
// ============================================================
//  index.php  –  JPH Sports Complex Homepage
// ============================================================
require_once 'includes/db.php';
require_once 'includes/auth.php';

$page_title  = 'JPH Sports Complex';
$current_page = 'home';

// Load announcements from DB
$announcements = [];
$res = db()->query("SELECT * FROM announcements WHERE is_active=1 ORDER BY post_date DESC LIMIT 4");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $announcements[] = $row;
    }
}
// Fallback to static if DB is empty
if (empty($announcements)) {
    $announcements = [
        [
            'title'       => 'Court Maintenance Schedule',
            'body'        => 'Basketball Court #3 will be undergoing maintenance from March 25–27. We apologize for any inconvenience.',
            'badge_type'  => 'Important',
            'badge_color' => 'bg-yellow text-dark',
            'icon'        => 'bi-megaphone-fill',
            'post_date'   => '2026-03-22',
        ],
        [
            'title'       => 'Monthly Tournament — April 2026',
            'body'        => 'Sign up for our upcoming monthly badminton and basketball tournament. Limited slots available!',
            'badge_type'  => 'Event',
            'badge_color' => 'bg-success',
            'icon'        => 'bi-star-fill',
            'post_date'   => '2026-04-05',
        ],
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include 'includes/head.php'; ?></head>
<body>

<?php include 'includes/navbar.php'; ?>

<!-- HERO -->
<section class="hero-section d-flex align-items-center justify-content-center text-center" style="background-image: url('assets/images/background-landing.png');">
  <div class="hero-overlay"></div>
  <div class="container position-relative z-1" data-aos="fade-up">
    <img src="assets/images/logo.png" alt="JPH Logo" class="hero-logo mb-3">
    <h1 class="hero-title text-yellow fw-bold">Reserve with Ease,<br>Play as You Please.</h1>
    <p class="hero-subtitle text-white mx-auto">At JPH Sports Complex, securing your spot is quick and effortless. Choose your time, gather your team, and get ready to experience the game your way.</p>
    <a href="schedules.php" class="btn btn-yellow btn-lg px-5 mt-2 hero-btn">Book Now</a>
  </div>
</section>

<!-- FACILITY STATUS -->
<section class="py-5 bg-light" id="facility-status">
  <div class="container">
    <div class="section-header text-center mb-4">
      <span class="section-tag">Live Status</span>
      <h2 class="section-title">Facility Status</h2>
    </div>
    <div class="row g-3">
      <div class="col-6 col-md-3">
        <div class="facility-card text-center p-3 rounded-3 h-100">
          <div class="facility-icon mb-2"><i class="bi bi-dribbble text-yellow fs-2"></i></div>
          <div class="fw-semibold">Basketball Court</div>
          <span class="badge bg-success mt-1">Available</span>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="facility-card text-center p-3 rounded-3 h-100">
          <div class="facility-icon mb-2"><i class="bi bi-activity text-yellow fs-2"></i></div>
          <div class="fw-semibold">Badminton Court</div>
          <span class="badge bg-success mt-1">Available</span>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="facility-card text-center p-3 rounded-3 h-100">
          <div class="facility-icon mb-2"><i class="bi bi-trophy text-yellow fs-2"></i></div>
          <div class="fw-semibold">Tennis Court</div>
          <span class="badge bg-danger mt-1">Occupied</span>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="facility-card text-center p-3 rounded-3 h-100">
          <div class="facility-icon mb-2"><i class="bi bi-people text-yellow fs-2"></i></div>
          <div class="fw-semibold">Volleyball Court</div>
          <span class="badge bg-success mt-1">Available</span>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- AVAILABLE COURTS -->
<section class="py-5 bg-dark-section" id="available-courts">
  <div class="container">
    <div class="section-header text-center mb-4">
      <span class="section-tag">Explore</span>
      <h2 class="section-title text-white">Available Courts</h2>
    </div>
    <div class="row g-4 justify-content-center">
      <div class="col-12 col-md-6 col-lg-4">
        <div class="court-card rounded-3 overflow-hidden">
          <div class="court-img-wrap">
            <img src="assets/images/badminton.jpg" alt="Badminton Court" class="w-100 court-img">
            <span class="badge-available">Available</span>
          </div>
          <div class="court-info p-3">
            <div class="fw-semibold">Badminton &amp; Tennis Court #4</div>
            <div class="text-yellow fw-bold mt-1">₱300 – 500 <small class="text-muted fw-normal fs-small">per hour</small></div>
          </div>
        </div>
      </div>
      <div class="col-12 col-md-6 col-lg-4">
        <div class="court-card rounded-3 overflow-hidden">
          <div class="court-img-wrap">
            <img src="assets/images/tennis.jpg" alt="Tennis Court" class="w-100 court-img">
            <span class="badge-available">Available</span>
          </div>
          <div class="court-info p-3">
            <div class="fw-semibold">Badminton &amp; Tennis Court #1</div>
            <div class="text-yellow fw-bold mt-1">₱300 – 500 <small class="text-muted fw-normal fs-small">per hour</small></div>
          </div>
        </div>
      </div>
      <div class="col-12 col-md-6 col-lg-4">
        <div class="court-card rounded-3 overflow-hidden">
          <div class="court-img-wrap">
            <img src="assets/images/basketball.jpg" alt="Basketball Court" class="w-100 court-img">
            <span class="badge-available">Available</span>
          </div>
          <div class="court-info p-3">
            <div class="fw-semibold">Basketball &amp; Volleyball Court #1</div>
            <div class="text-yellow fw-bold mt-1">₱200 – 400 <small class="text-muted fw-normal fs-small">per hour</small></div>
          </div>
        </div>
      </div>
    </div>
    <div class="text-center mt-4">
      <a href="venue.php" class="btn btn-yellow px-5">See More Available Courts</a>
    </div>
  </div>
</section>

<!-- TODAY'S TOP DEALS -->
<section class="py-5 bg-light" id="top-deals">
  <div class="container">
    <div class="section-header text-center mb-4">
      <span class="section-tag">Deals</span>
      <h2 class="section-title">Today's Top Deals</h2>
    </div>
    <div class="row g-4 justify-content-center">
      <div class="col-12 col-md-6 col-lg-4">
        <div class="court-card rounded-3 overflow-hidden">
          <div class="court-img-wrap">
            <img src="assets/images/basketball.jpg" alt="Basketball Court" class="w-100 court-img">
            <span class="badge-deal">🔥 Deal</span>
          </div>
          <div class="court-info p-3">
            <div class="fw-semibold">Basketball &amp; Volleyball Court #1</div>
            <div class="mt-1">
              <span class="text-yellow fw-bold">₱200 </span><span class="text-decoration-line-through text-muted small">₱400</span>
              <small class="text-muted fw-normal"> per hour</small>
            </div>
            <a href="schedules.php" class="btn btn-yellow btn-sm mt-2 w-100">Book Now</a>
          </div>
        </div>
      </div>
      <div class="col-12 col-md-6 col-lg-4">
        <div class="court-card rounded-3 overflow-hidden">
          <div class="court-img-wrap">
            <img src="assets/images/badminton.jpg" alt="Badminton Court" class="w-100 court-img">
            <span class="badge-deal">🔥 Deal</span>
          </div>
          <div class="court-info p-3">
            <div class="fw-semibold">Badminton Court #2</div>
            <div class="mt-1">
              <span class="text-yellow fw-bold">₱150 </span><span class="text-decoration-line-through text-muted small">₱300</span>
              <small class="text-muted fw-normal"> per hour</small>
            </div>
            <a href="schedules.php" class="btn btn-yellow btn-sm mt-2 w-100">Book Now</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- QUICK BOOK BANNER -->
<section class="quick-book-banner py-5 text-center text-white">
  <div class="container">
    <h2 class="fw-bold mb-2">Play sooner! Tap to lock in<br>the next open slot.</h2>
    <a href="schedules.php" class="btn btn-dark-solid mt-3 px-5">Reserve now</a>
  </div>
</section>

<!-- ANNOUNCEMENTS (dynamic from DB) -->
<section class="py-5 bg-light" id="announcements">
  <div class="container">
    <div class="section-header text-center mb-4">
      <span class="section-tag">News</span>
      <h2 class="section-title">Announcements</h2>
    </div>
    <div class="row g-3">
      <?php foreach ($announcements as $ann): ?>
      <div class="col-12 col-md-6">
        <div class="announcement-card p-4 rounded-3 h-100">
          <div class="d-flex align-items-center gap-2 mb-2">
            <i class="<?= htmlspecialchars($ann['icon']) ?> text-yellow fs-5"></i>
            <span class="badge <?= htmlspecialchars($ann['badge_color']) ?> fw-semibold"><?= htmlspecialchars($ann['badge_type']) ?></span>
          </div>
          <h6 class="fw-bold mb-1"><?= htmlspecialchars($ann['title']) ?></h6>
          <p class="text-muted small mb-0"><?= htmlspecialchars($ann['body']) ?></p>
          <div class="text-muted small mt-2">
            <i class="bi bi-calendar3 me-1"></i>
            <?= date('F j, Y', strtotime($ann['post_date'])) ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CONTACT & LOCATION -->
<section class="py-5 bg-dark-section text-white" id="contact">
  <div class="container">
    <div class="section-header text-center mb-4">
      <span class="section-tag">Find Us</span>
      <h2 class="section-title text-white">Contact &amp; Location</h2>
    </div>
    <div class="row g-4 justify-content-center">
      <div class="col-12 col-md-5">
        <div class="contact-card p-4 rounded-3">
          <div class="d-flex align-items-start gap-3 mb-3">
            <i class="bi bi-telephone-fill text-yellow fs-4 mt-1"></i>
            <div><div class="fw-semibold">Contact Number</div><div>09389382916</div></div>
          </div>
          <div class="d-flex align-items-start gap-3 mb-3">
            <i class="bi bi-geo-alt-fill text-yellow fs-4 mt-1"></i>
            <div><div class="fw-semibold">Location</div><div>160 Peras Street, Cainta, Rizal</div></div>
          </div>
          <div class="d-flex align-items-start gap-3">
            <i class="bi bi-map-fill text-yellow fs-4 mt-1"></i>
            <div>
              <div class="fw-semibold">Maps</div>
              <a href="https://maps.app.goo.gl/1bdFZiewTG7jdw9SA" target="_blank" class="text-yellow small">View on Google Maps <i class="bi bi-box-arrow-up-right"></i></a>
            </div>
          </div>
        </div>
      </div>
      <div class="col-12 col-md-5 d-flex align-items-center justify-content-center">
        <div class="text-center">
          <img src="assets/images/logo.png" alt="JPH Logo" height="90" class="opacity-100 mb-2">
          <p class="small fst-italic">Disclaimer: This website is for educational purposes only and is not a real service.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
<script src="assets/js/main.js"></script>
</body>
</html>
