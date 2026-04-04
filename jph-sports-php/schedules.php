<?php
// ============================================================
//  schedules.php  –  Time-slot picker + booking save to DB
// ============================================================
require_once 'includes/db.php';
require_once 'includes/auth.php';

$page_title  = 'Schedules – JPH Sports Complex';
$current_page = 'schedules';

// ---- AJAX: save a quick-book slot to session (pre-booking) ---
// The actual DB write happens on payments.php after payment confirm.
// Here we just return occupied slots for the selected date so JS
// can shade already-booked slots correctly.
if (isset($_GET['api']) && $_GET['api'] === 'occupied') {
    header('Content-Type: application/json');
    $date = $_GET['date'] ?? date('Y-m-d');
    $date = preg_replace('/[^0-9\-]/', '', $date); // sanitize

    $occupied = [];
    $stmt = db()->prepare(
        "SELECT court_id, hour_index FROM schedules
         WHERE slot_date = ? AND is_occupied = 1"
    );
    // If schedules table is seeded from bookings, use this query instead:
    // SELECT s.court_id, s.hour_index FROM schedules s WHERE s.slot_date=?
    // For now fall back gracefully if no data
    if ($stmt) {
        $stmt->bind_param('s', $date);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $occupied[] = $row['court_id'] . '-' . $row['hour_index'];
        }
        $stmt->close();
    }
    echo json_encode(['occupied' => $occupied]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include 'includes/head.php'; ?></head>
<body>

<?php include 'includes/navbar.php'; ?>

<!-- PAGE TITLE -->
<div style="margin-top: 70px; background: var(--dark);" class="text-white text-center py-4">
  <h1 class="fw-bold mb-1" style="font-size:1.8rem; color: var(--yellow);">Select Schedule</h1>
  <p class="mb-0 small">Choose your preferred time slot.</p>
</div>

<!-- LOGIN NOTICE (shown only when not logged in) -->
<?php if (!is_logged_in()): ?>
<div class="container mt-3">
  <div class="alert alert-warning py-2 small text-center">
    <i class="bi bi-info-circle me-1"></i>
    You are browsing as a guest. <a href="login.php?redirect=schedules.php" class="fw-bold">Log in</a> to save your booking.
  </div>
</div>
<?php endif; ?>

<!-- TOOLBAR: DATE NAV + SPORT FILTER -->
<div class="schedules-toolbar" id="date-nav">
  <div class="container">
    <div class="d-flex flex-column flex-md-row align-items-center justify-content-between gap-3">
      <div class="d-flex align-items-center gap-3" id="sport-filter">
        <button class="date-nav-btn" id="prevDay"><i class="bi bi-chevron-left"></i></button>
        <span class="date-display" id="dateDisplay">Loading…</span>
        <button class="date-nav-btn" id="nextDay"><i class="bi bi-chevron-right"></i></button>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <button class="sport-filter-btn active" data-sport="all">All</button>
        <button class="sport-filter-btn" data-sport="basketball">Basketball</button>
        <button class="sport-filter-btn" data-sport="volleyball">Volleyball</button>
        <button class="sport-filter-btn" data-sport="tennis">Tennis</button>
        <button class="sport-filter-btn" data-sport="badminton">Badminton</button>
      </div>
    </div>
  </div>
</div>

<!-- MAIN CONTENT -->
<div class="container py-4" id="time-slots">
  <div class="row g-4">
    <!-- SLOTS COLUMN -->
    <div class="col-12 col-lg-8" id="slot-locking">
      <div id="slotsContainer"></div>
    </div>
    <!-- BOOKING SUMMARY -->
    <div class="col-12 col-lg-4" id="booking-summary">
      <div class="booking-summary-box">
        <h6 class="fw-bold mb-3 pb-2 border-bottom">Booking Summary</h6>
        <div class="mb-2">
          <div class="sum-label">Court</div>
          <div class="sum-val" id="sumCourt">—</div>
        </div>
        <div class="mb-2">
          <div class="sum-label">Time</div>
          <div class="sum-val" id="sumTime">—</div>
        </div>
        <div class="mb-3">
          <div class="sum-label">Date</div>
          <div class="sum-val" id="sumDate">—</div>
        </div>
        <div class="d-flex justify-content-between align-items-center border-top pt-3">
          <span class="sum-label">Total</span>
          <span class="sum-total" id="sumTotal">₱0.00</span>
        </div>
        <a href="payments.php" class="btn btn-yellow w-100 mt-3 py-2" id="proceedBtn"
           style="opacity:0.45;pointer-events:none;">Proceed to Payment</a>
        <div class="text-muted text-center small mt-2" id="proceedHint">Select a time slot to continue</div>
        <?php if (!is_logged_in()): ?>
        <div class="text-center small mt-2 text-warning">
          <i class="bi bi-exclamation-triangle me-1"></i>
          <a href="login.php?redirect=schedules.php">Log in</a> to save your booking
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- FOOTER -->
<footer class="jph-footer py-3 text-center">
  <div class="container">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
      <div class="small">
        <i class="bi bi-telephone-fill text-yellow me-1"></i> 09389382916 &nbsp;|&nbsp;
        <i class="bi bi-geo-alt-fill text-yellow me-1"></i> 160 Peras Street, Cainta, Rizal
      </div>
      <div class="small">&copy; 2026 JPH Sports Complex. <span class="fst-italic">Educational purposes only.</span></div>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
<script>
// --- Data ---
const HOURS = ['6:00 AM','7:00 AM','8:00 AM','9:00 AM','10:00 AM','11:00 AM','12:00 PM',
               '1:00 PM','2:00 PM','3:00 PM','4:00 PM','5:00 PM','6:00 PM','7:00 PM','8:00 PM','9:00 PM'];
const COURTS = [
  { id:'bball1',  name:'Basketball Court 1',  sport:'basketball', price:200 },
  { id:'bball2',  name:'Basketball Court 2',  sport:'basketball', price:200 },
  { id:'vol1',    name:'Volleyball Court 1',  sport:'volleyball', price:200 },
  { id:'vol2',    name:'Volleyball Court 2',  sport:'volleyball', price:200 },
  { id:'tennis1', name:'Tennis Court 1',      sport:'tennis',     price:300 },
  { id:'tennis2', name:'Tennis Court 2',      sport:'tennis',     price:300 },
  { id:'bad1',    name:'Badminton Court 1',   sport:'badminton',  price:300 },
  { id:'bad2',    name:'Badminton Court 2',   sport:'badminton',  price:300 },
];

// DB-occupied slots fetched from PHP API
let dbOccupied = new Set();

let currentDate = new Date();
let activeFilter = 'all';
let selected = null;

function formatDate(d) {
  return d.toLocaleDateString('en-US',{weekday:'long',year:'numeric',month:'long',day:'numeric'});
}
function isoDate(d) {
  return d.toISOString().slice(0,10);
}

// Fetch DB-occupied slots for a given date
async function fetchOccupied(dateStr) {
  try {
    const r = await fetch(`schedules.php?api=occupied&date=${dateStr}`);
    const j = await r.json();
    dbOccupied = new Set(j.occupied || []);
  } catch(e) {
    dbOccupied = new Set();
  }
}

function isOccupied(courtId, hourIdx) {
  return dbOccupied.has(courtId + '-' + hourIdx);
}

function renderSlots() {
  const filtered = activeFilter === 'all' ? COURTS : COURTS.filter(c => c.sport === activeFilter);
  const container = document.getElementById('slotsContainer');
  let html = '';
  HOURS.forEach((h, hi) => {
    html += `<div class="time-slot-header"><i class="bi bi-clock me-1"></i>${h}</div>`;
    html += `<div class="row g-2 mb-1">`;
    filtered.forEach(c => {
      const occ  = isOccupied(c.id, hi);
      const isSel = selected && selected.key === c.id+'-'+hi;
      html += `<div class="col-6 col-sm-4 col-md-3">
        <div class="slot-card ${occ?'occupied':''} ${isSel?'selected':''}"
             data-key="${c.id}-${hi}" data-court="${c.name}"
             data-price="${c.price}" data-time="${h} – ${HOURS[hi+1]||'10:00 PM'}"
             data-sport="${c.sport}" data-court-id="${c.id}" data-hour="${hi}">
          <div class="d-flex justify-content-between align-items-start">
            <div class="slot-name">${c.name}</div>
            <span class="slot-badge ${occ?'occupied':'open'}">${occ?'Taken':'OPEN'}</span>
          </div>
          <div class="slot-price">₱${c.price}/hr</div>
        </div>
      </div>`;
    });
    html += `</div>`;
  });
  container.innerHTML = html;

  document.querySelectorAll('.slot-card:not(.occupied)').forEach(card => {
    card.addEventListener('click', () => {
      selected = {
        key:      card.dataset.key,
        court:    card.dataset.court,
        courtId:  card.dataset.courtId,
        price:    parseInt(card.dataset.price),
        time:     card.dataset.time,
        sport:    card.dataset.sport,
        hourIdx:  parseInt(card.dataset.hour),
      };
      updateSummary();
      renderSlots();
    });
  });
}

function updateSummary() {
  if (!selected) return;
  document.getElementById('sumCourt').textContent = selected.court;
  document.getElementById('sumTime').textContent  = selected.time;
  document.getElementById('sumDate').textContent  = formatDate(currentDate);
  document.getElementById('sumTotal').textContent = `₱${selected.price}.00`;

  const btn = document.getElementById('proceedBtn');
  btn.style.opacity = '1';
  btn.style.pointerEvents = 'auto';
  document.getElementById('proceedHint').textContent = '';

  // Save to sessionStorage so payments.php can read it
  sessionStorage.setItem('jph_booking', JSON.stringify({
    court:    selected.court,
    courtId:  selected.courtId,
    time:     selected.time,
    date:     formatDate(currentDate),
    isoDate:  isoDate(currentDate),
    price:    selected.price,
    sport:    selected.sport,
    hourIdx:  selected.hourIdx,
  }));
}

async function changeDate(d) {
  currentDate = d;
  document.getElementById('dateDisplay').textContent = formatDate(currentDate);
  selected = null;
  await fetchOccupied(isoDate(currentDate));
  renderSlots();
}

document.getElementById('prevDay').addEventListener('click', () => {
  const d = new Date(currentDate);
  d.setDate(d.getDate()-1);
  changeDate(d);
});
document.getElementById('nextDay').addEventListener('click', () => {
  const d = new Date(currentDate);
  d.setDate(d.getDate()+1);
  changeDate(d);
});

document.querySelectorAll('.sport-filter-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    activeFilter = btn.dataset.sport;
    document.querySelectorAll('.sport-filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    selected = null;
    renderSlots();
  });
});

// Init
(async () => {
  await fetchOccupied(isoDate(currentDate));
  document.getElementById('dateDisplay').textContent = formatDate(currentDate);
  renderSlots();
})();
</script>
</body>
</html>
