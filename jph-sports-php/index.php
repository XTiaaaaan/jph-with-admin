<?php
// ============================================================
//  index.php  –  JPH Sports Complex Homepage (DB-connected)
// ============================================================
require_once 'includes/db.php';
require_once 'includes/auth.php';
 
$page_title   = 'JPH Sports Complex';
$current_page = 'home';
$today        = date('Y-m-d');
$now_hour     = (int)date('G'); // 0-23 current hour
 
// -------------------------------------------------------
// 1. ANNOUNCEMENTS  (live from DB, fallback to static)
// -------------------------------------------------------
$announcements = [];
$res = db()->query(
    "SELECT * FROM announcements
     WHERE is_active = 1
     ORDER BY post_date DESC
     LIMIT 4"
);
if ($res) {
    while ($row = $res->fetch_assoc()) $announcements[] = $row;
}
if (empty($announcements)) {
    $announcements = [
        [
            'title'       => 'Court Maintenance Schedule',
            'body'        => 'Basketball Court #3 will be undergoing maintenance from March 25-27. We apologize for any inconvenience.',
            'badge_type'  => 'Important',
            'badge_color' => 'bg-warning text-dark',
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
 
// -------------------------------------------------------
// 2. COURT CATALOGUE  (static definition of all courts)
// -------------------------------------------------------
// Court catalogue for FACILITY STATUS (8 separate courts)
$all_courts = [
    ['court_id' => 'basketball-1', 'court_name' => 'Basketball Court #1',  'sport' => 'basketball', 'icon' => 'bi-dribbble'],
    ['court_id' => 'basketball-2', 'court_name' => 'Basketball Court #2',  'sport' => 'basketball', 'icon' => 'bi-dribbble'],
    ['court_id' => 'volleyball-1', 'court_name' => 'Volleyball Court #1',  'sport' => 'volleyball', 'icon' => 'bi-people'],
    ['court_id' => 'volleyball-2', 'court_name' => 'Volleyball Court #2',  'sport' => 'volleyball', 'icon' => 'bi-people'],
    ['court_id' => 'badminton-1',  'court_name' => 'Badminton Court #1',   'sport' => 'badminton',  'icon' => 'bi-activity'],
    ['court_id' => 'badminton-2',  'court_name' => 'Badminton Court #2',   'sport' => 'badminton',  'icon' => 'bi-activity'],
    ['court_id' => 'tennis-1',     'court_name' => 'Tennis Court #1',      'sport' => 'tennis',     'icon' => 'bi-trophy'],
    ['court_id' => 'tennis-2',     'court_name' => 'Tennis Court #2',      'sport' => 'tennis',     'icon' => 'bi-trophy'],
];
 
// Court catalogue for AVAILABLE COURTS section (4 combined courts)
$display_court_catalogue = [
    [
        'court_id'    => 'bvball-1',
        'court_name'  => 'Basketball & Volleyball Court #1',
        'sport'       => 'basketball',
        'icon'        => 'bi-dribbble',
        'image'       => 'assets/images/basketball.jpg',
        'alt'         => 'Basketball & Volleyball Court',
        'price_range' => '₱280 – 400',
        'base_price'  => 280,
    ],
    [
        'court_id'    => 'bvball-2',
        'court_name'  => 'Basketball & Volleyball Court #2',
        'sport'       => 'volleyball',
        'icon'        => 'bi-people',
        'image'       => 'assets/images/volleyball.jpg',
        'alt'         => 'Basketball & Volleyball Court',
        'price_range' => '₱280 – 400',
        'base_price'  => 280,
    ],
    [
        'court_id'    => 'bt-1',
        'court_name'  => 'Tennis & Badminton Court #1',
        'sport'       => 'badminton',
        'icon'        => 'bi-activity',
        'image'       => 'assets/images/badminton.jpg',
        'alt'         => 'Tennis & Badminton Court',
        'price_range' => '₱300 – 500',
        'base_price'  => 300,
    ],
    [
        'court_id'    => 'bt-2',
        'court_name'  => 'Tennis & Badminton Court #2',
        'sport'       => 'tennis',
        'icon'        => 'bi-trophy',
        'image'       => 'assets/images/tennis.jpg',
        'alt'         => 'Tennis & Badminton Court',
        'price_range' => '₱300 – 500',
        'base_price'  => 300,
    ],
];
 
// -------------------------------------------------------
// 3. FACILITY STATUS  (live from DB – schedules + bookings)
//    A court is "Occupied" if the schedules table has an
//    is_occupied=1 slot for today at the current hour, OR
//    if there is a confirmed/pending booking today whose
//    court_name matches.
// -------------------------------------------------------
$occupied_now = [];
 
// 3a. Check schedules table (most accurate when slots are seeded)
$stmt = db()->prepare(
    "SELECT DISTINCT court_id FROM schedules
     WHERE slot_date = ? AND is_occupied = 1 AND hour_index = ?"
);
if ($stmt) {
    $stmt->bind_param('si', $today, $now_hour);
    $stmt->execute();
    $res2 = $stmt->get_result();
    while ($r = $res2->fetch_assoc()) {
        $occupied_now[$r['court_id']] = true;
    }
    $stmt->close();
}
 
// 3b. Also check bookings table — only mark occupied if current time
//     falls within the booking's actual time_slot (e.g. "9:00 AM - 10:00 AM")
$bk_res = db()->query(
    "SELECT court_name, time_slot FROM bookings
     WHERE booking_date = '$today'
       AND status IN ('confirmed','pending')"
);
if ($bk_res) {
    $now_ts = time();
 
    while ($bk = $bk_res->fetch_assoc()) {
        $occupied = false;
 
        // Parse time_slot — expected format: "9:00 AM - 10:00 AM"
        if (!empty($bk['time_slot'])) {
            $parts = explode(' - ', $bk['time_slot']);
            if (count($parts) === 2) {
                $slot_start = strtotime($parts[0], strtotime($today));
                $slot_end   = strtotime($parts[1], strtotime($today));
                if ($slot_start && $slot_end && $now_ts >= $slot_start && $now_ts < $slot_end) {
                    $occupied = true;
                }
            }
        }
 
        if ($occupied) {
            foreach ($all_courts as $c) {
                // fuzzy match court name
                if (stripos($bk['court_name'], $c['court_name']) !== false
                    || stripos($c['court_name'], $bk['court_name']) !== false) {
                    $occupied_now[$c['court_id']] = true;
                }
            }
        }
    }
}
 
// -------------------------------------------------------
// 4. AVAILABLE COURTS  (uses the 4 combined court catalogue)
//    A combined court is "occupied" if either of its individual
//    courts is occupied in $occupied_now.
// -------------------------------------------------------
$combined_occupied = [
    'bvball-1' => isset($occupied_now['basketball-1']) || isset($occupied_now['volleyball-1']),
    'bvball-2' => isset($occupied_now['basketball-2']) || isset($occupied_now['volleyball-2']),
    'bt-1'     => isset($occupied_now['badminton-1'])  || isset($occupied_now['tennis-1']),
    'bt-2'     => isset($occupied_now['badminton-2'])  || isset($occupied_now['tennis-2']),
];
 
$available_courts   = [];
$unavailable_courts = [];
foreach ($display_court_catalogue as $c) {
    if (!$combined_occupied[$c['court_id']]) {
        $available_courts[] = $c;
    } else {
        $unavailable_courts[] = $c;
    }
}
// Always show all 4; available first, occupied padded after
$display_courts = array_slice($available_courts, 0, 4);
if (count($display_courts) < 4) {
    $pad            = array_slice($unavailable_courts, 0, 4 - count($display_courts));
    $display_courts = array_merge($display_courts, $pad);
}
 
// -------------------------------------------------------
// 5. TODAY'S DEALS  (active discount codes from DB)
// -------------------------------------------------------
$deal_codes = [];
$deal_res = db()->query(
    "SELECT * FROM discount_codes
     WHERE is_active = 1
       AND (expires_at IS NULL OR expires_at > NOW())
       AND (max_uses = 0 OR used_count < max_uses)
     ORDER BY discount_value DESC
     LIMIT 2"
);
if ($deal_res) {
    while ($dr = $deal_res->fetch_assoc()) $deal_codes[] = $dr;
}
 
$deals = [];
for ($i = 0; $i < min(count($deal_codes), 2); $i++) {
    $dc     = $deal_codes[$i];
    $court  = $all_courts[$i % count($all_courts)];
    if ($dc['discount_type'] === 'percentage') {
        $disc_price = (int)round($court['base_price'] * (1 - $dc['discount_value'] / 100));
    } else {
        $disc_price = max(0, $court['base_price'] - (int)$dc['discount_value']);
    }
    $deals[] = [
        'court'      => $court,
        'code'       => $dc['code'],
        'desc'       => $dc['description'] ?? '',
        'orig_price' => $court['base_price'],
        'disc_price' => $disc_price,
    ];
}
// No fallback — if no active discount codes exist, the section is hidden entirely.
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include 'includes/head.php'; ?></head>
<body>
 
<?php include 'includes/navbar.php'; ?>
 
<!-- ============================================================
     HERO
============================================================ -->
<section class="hero-section d-flex align-items-center justify-content-center text-center"
         style="background-image: url('assets/images/background-landing.png');">
  <div class="hero-overlay"></div>
  <div class="container position-relative z-1">
    <img src="assets/images/logo.png" alt="JPH Logo" class="hero-logo mb-3">
    <h1 class="hero-title text-yellow fw-bold">Reserve with Ease,<br>Play as You Please.</h1>
    <p class="hero-subtitle text-white mx-auto">
      At JPH Sports Complex, securing your spot is quick and effortless.
      Choose your time, gather your team, and get ready to experience the game your way.
    </p>
    <a href="schedules.php" class="btn btn-yellow btn-lg px-5 mt-2 hero-btn">Book Now</a>
  </div>
</section>
 
<!-- ============================================================
     FACILITY STATUS  (live from DB)
============================================================ -->
<section class="py-5 bg-light" id="facility-status">
  <div class="container">
    <div class="section-header text-center mb-4">
      <span class="section-tag">Live Status</span>
      <h2 class="section-title">Facility Status</h2>
      <p class="text-muted small mt-1">
        Status reflects real-time bookings for
        <strong><?= date('F j, Y') ?></strong> at <?= date('g:i A') ?>
      </p>
    </div>
    <div class="row g-3">
      <?php
      $sport_icons = [
          'basketball' => 'bi-dribbble',
          'volleyball' => 'bi-people',
          'badminton'  => 'bi-activity',
          'tennis'     => 'bi-trophy',
      ];
      foreach ($all_courts as $c):
          $is_occ = isset($occupied_now[$c['court_id']]);
          $badge  = $is_occ ? 'bg-danger' : 'bg-success';
          $label  = $is_occ ? 'Occupied'  : 'Available';
          $icon   = $sport_icons[$c['sport']] ?? 'bi-building';
      ?>
      <div class="col-6 col-md-3">
        <div class="facility-card text-center p-3 rounded-3 h-100">
          <div class="facility-icon mb-2">
            <i class="bi <?= $icon ?> text-yellow fs-2"></i>
          </div>
          <div class="fw-semibold small"><?= htmlspecialchars($c['court_name']) ?></div>
          <span class="badge <?= $badge ?> mt-1"><?= $label ?></span>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
 
    <!-- Summary pill row -->
    <?php
    $avail_cnt = count($all_courts) - count($occupied_now);
    $occ_cnt   = count($occupied_now);
    $total_cnt = count($all_courts);
    ?>
    <div class="mt-3 text-center">
      <span class="badge bg-success me-2 px-3 py-2 fs-small">
        <i class="bi bi-check-circle me-1"></i><?= $avail_cnt ?> / <?= $total_cnt ?> Available
      </span>
      <span class="badge bg-danger px-3 py-2 fs-small">
        <i class="bi bi-x-circle me-1"></i><?= $occ_cnt ?> / <?= $total_cnt ?> Occupied
      </span>
    </div>
  </div>
</section>
 
<!-- ============================================================
     AVAILABLE COURTS  (DB-driven — occupied courts auto-replaced)
============================================================ -->
<section class="py-5 bg-dark-section" id="available-courts">
  <div class="container">
    <div class="section-header text-center mb-4">
      <span class="section-tag">Explore</span>
      <h2 class="section-title text-white">Available Courts</h2>
      <p class="text-white-50 small mt-1">
        Currently occupied courts are replaced with the next available alternative.
      </p>
    </div>
 
    <?php if (empty($available_courts)): ?>
    <!-- All courts occupied -->
    <div class="text-center text-white py-5">
      <i class="bi bi-calendar-x fs-1 text-yellow mb-3 d-block"></i>
      <h5>All courts are currently occupied</h5>
      <p class="text-white-50">Check the schedule page to find the next open slot.</p>
      <a href="schedules.php" class="btn btn-yellow mt-2 px-4">View Full Schedule</a>
    </div>
    <?php else: ?>
    <div class="row g-4 justify-content-center">
      <?php foreach ($display_courts as $c):
          $is_occ = isset($occupied_now[$c['court_id']]);
      ?>
      <div class="col-12 col-sm-6 col-lg-3">
        <div class="court-card rounded-3 overflow-hidden<?= $is_occ ? ' opacity-75' : '' ?>">
          <div class="court-img-wrap position-relative">
            <img src="<?= htmlspecialchars($c['image']) ?>"
                 alt="<?= htmlspecialchars($c['alt']) ?>"
                 class="w-100 court-img">
            <?php if ($is_occ): ?>
              <span class="badge-available" style="background:#dc3545 !important;">Occupied</span>
            <?php else: ?>
              <span class="badge-available">Available</span>
            <?php endif; ?>
          </div>
          <div class="court-info p-3">
            <div class="fw-semibold"><?= htmlspecialchars($c['court_name']) ?></div>
            <div class="text-yellow fw-bold mt-1">
              <?= htmlspecialchars($c['price_range']) ?>
              <small class="text-muted fw-normal fs-small">per hour</small>
            </div>
            <?php if (!$is_occ): ?>
              <a href="schedules.php" class="btn btn-yellow btn-sm mt-2 w-100">Book Now</a>
            <?php else: ?>
              <button class="btn btn-secondary btn-sm mt-2 w-100" disabled>Currently Occupied</button>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
 
    <div class="text-center mt-4">
      <a href="venue.php" class="btn btn-yellow px-5">See All Courts &amp; Specs</a>
    </div>
  </div>
</section>
 
<!-- ============================================================
     TODAY'S TOP DEALS  (live discount codes from DB)
     Hidden entirely when no active discount codes exist
============================================================ -->
<?php if (!empty($deals)): ?>
<section class="py-5 bg-light" id="top-deals">
  <div class="container">
    <div class="section-header text-center mb-4">
      <span class="section-tag">Deals</span>
      <h2 class="section-title">Today's Top Deals</h2>
    </div>
    <div class="row g-4 justify-content-center">
      <?php foreach ($deals as $deal):
          $c = $deal['court'];
      ?>
      <div class="col-12 col-md-6 col-lg-4">
        <div class="court-card rounded-3 overflow-hidden">
          <div class="court-img-wrap">
            <img src="<?= htmlspecialchars($c['image']) ?>"
                 alt="<?= htmlspecialchars($c['alt']) ?>"
                 class="w-100 court-img">
            <span class="badge-deal">🔥 Deal</span>
          </div>
          <div class="court-info p-3">
            <div class="fw-semibold"><?= htmlspecialchars($c['court_name']) ?></div>
            <div class="mt-1">
              <span class="text-yellow fw-bold">₱<?= number_format($deal['disc_price']) ?> </span>
              <span class="text-decoration-line-through text-muted small">₱<?= number_format($deal['orig_price']) ?></span>
              <small class="text-muted fw-normal"> per hour</small>
            </div>
            <div class="mt-1">
              <span class="badge bg-warning text-dark small">
                <i class="bi bi-tag-fill me-1"></i>Use code: <strong><?= htmlspecialchars($deal['code']) ?></strong>
              </span>
            </div>
            <?php if (!empty($deal['desc'])): ?>
            <div class="text-muted small mt-1"><?= htmlspecialchars($deal['desc']) ?></div>
            <?php endif; ?>
            <a href="schedules.php" class="btn btn-yellow btn-sm mt-2 w-100">Book Now</a>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
 
<!-- ============================================================
     QUICK BOOK BANNER
============================================================ -->
<section class="quick-book-banner py-5 text-center text-white">
  <div class="container">
    <h2 class="fw-bold mb-2">Play sooner! Tap to lock in<br>the next open slot.</h2>
    <a href="schedules.php" class="btn btn-dark-solid mt-3 px-5">Reserve now</a>
  </div>
</section>
 
<!-- ============================================================
     ANNOUNCEMENTS  (live from DB, fallback to static)
============================================================ -->
<section class="py-5 bg-light" id="announcements">
  <div class="container">
    <div class="section-header text-center mb-4">
      <span class="section-tag">News</span>
      <h2 class="section-title">Announcements</h2>
    </div>
 
    <?php if (empty($announcements)): ?>
    <div class="text-center text-muted py-4">
      <i class="bi bi-megaphone fs-1 mb-2 d-block"></i>
      No announcements at this time. Check back soon!
    </div>
    <?php else: ?>
    <div class="row g-3">
      <?php foreach ($announcements as $ann): ?>
      <div class="col-12 col-md-6">
        <div class="announcement-card p-4 rounded-3 h-100">
          <div class="d-flex align-items-center gap-2 mb-2">
            <i class="<?= htmlspecialchars($ann['icon'] ?? 'bi-megaphone-fill') ?> text-yellow fs-5"></i>
            <span class="badge <?= htmlspecialchars($ann['badge_color'] ?? 'bg-warning text-dark') ?> fw-semibold">
              <?= htmlspecialchars($ann['badge_type'] ?? 'Notice') ?>
            </span>
          </div>
          <h6 class="fw-bold mb-1"><?= htmlspecialchars($ann['title']) ?></h6>
          <p class="text-muted small mb-0"><?= nl2br(htmlspecialchars($ann['body'])) ?></p>
          <div class="text-muted small mt-2">
            <i class="bi bi-calendar3 me-1"></i>
            <?= date('F j, Y', strtotime($ann['post_date'])) ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
 
<!-- ============================================================
     CONTACT & LOCATION
============================================================ -->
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
              <a href="https://maps.app.goo.gl/1bdFZiewTG7jdw9SA" target="_blank" class="text-yellow small">
                View on Google Maps <i class="bi bi-box-arrow-up-right"></i>
              </a>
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
 
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>
<script src="assets/js/main.js"></script>
 
</body>
</html>