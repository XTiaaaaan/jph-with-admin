<?php
// ============================================================
//  account.php  –  User account dashboard (DB-powered)
// ============================================================
require_once 'includes/db.php';
require_once 'includes/auth.php';

$page_title   = 'Account – JPH Sports Complex';
$current_page = 'account';

// ---- Profile update (POST) ----
$profileMsg = '';
$profileErr = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    require_login('login.php?redirect=account.php');
    $u     = current_user();
    $first = trim($_POST['first_name'] ?? '');
    $last  = trim($_POST['last_name']  ?? '');
    $phone = trim($_POST['phone']      ?? '');

    if ($first && $last) {
        $stmt = db()->prepare("UPDATE users SET first_name=?, last_name=?, phone=? WHERE id=?");
        $stmt->bind_param('sssi', $first, $last, $phone, $u['id']);
        if ($stmt->execute()) {
            // Update session
            $_SESSION['jph_first_name'] = $first;
            $_SESSION['jph_last_name']  = $last;
            $profileMsg = 'Profile updated successfully!';
        }
        $stmt->close();
    } else {
        $profileErr = 'First name and last name are required.';
    }
}

// ---- Change password ----
$pwdMsg = ''; $pwdErr = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    require_login('login.php?redirect=account.php');
    $u       = current_user();
    $oldPwd  = $_POST['old_password']  ?? '';
    $newPwd  = $_POST['new_password']  ?? '';
    $confPwd = $_POST['conf_password'] ?? '';

    if (!$oldPwd || !$newPwd || !$confPwd) {
        $pwdErr = 'Please fill in all password fields.';
    } elseif ($newPwd !== $confPwd) {
        $pwdErr = 'New passwords do not match.';
    } elseif (!preg_match('/(?=.*[a-z])(?=.*[A-Z]).{8,}/', $newPwd)) {
        $pwdErr = 'Password must be 8+ chars with upper & lowercase.';
    } else {
        $st = db()->prepare("SELECT password_hash FROM users WHERE id=?");
        $st->bind_param('i', $u['id']);
        $st->execute();
        $st->bind_result($hash); $st->fetch(); $st->close();
        if (!verify_password($oldPwd, $hash)) {
            $pwdErr = 'Current password is incorrect.';
        } else {
            $newHash = hash_password($newPwd);
            $up = db()->prepare("UPDATE users SET password_hash=? WHERE id=?");
            $up->bind_param('si', $newHash, $u['id']);
            $up->execute(); $up->close();
            $pwdMsg = 'Password changed successfully!';
        }
    }
}

// ---- Support ticket submit ----
$ticketMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_ticket'])) {
    require_login('login.php?redirect=account.php');
    $u       = current_user();
    $subject = trim($_POST['ticket_subject']  ?? '');
    $cat     = trim($_POST['ticket_category'] ?? '');
    $message = trim($_POST['ticket_message']  ?? '');
    if ($subject && $message) {
        $st = db()->prepare("INSERT INTO support_tickets (user_id, subject, category, message) VALUES (?,?,?,?)");
        $st->bind_param('isss', $u['id'], $subject, $cat, $message);
        $st->execute(); $st->close();
        $ticketMsg = 'Your support ticket has been submitted! We\'ll respond within 24–48 hours.';
    }
}

// ---- Student verification submit ----
$studentMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_student'])) {
    require_login('login.php?redirect=account.php');
    $u      = current_user();
    $idNum  = trim($_POST['student_id_number'] ?? '');
    $school = trim($_POST['school_name']        ?? '');
    $idFile = null;

    if (isset($_FILES['student_id_file']) && $_FILES['student_id_file']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['image/jpeg','image/png','image/gif','application/pdf'];
        if (in_array($_FILES['student_id_file']['type'], $allowed) && $_FILES['student_id_file']['size'] <= 5*1024*1024) {
            $ext   = pathinfo($_FILES['student_id_file']['name'], PATHINFO_EXTENSION);
            $idFile = 'sid_' . $u['id'] . '_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['student_id_file']['tmp_name'], __DIR__ . '/uploads/student_ids/' . $idFile);
        }
    }

    $st = db()->prepare("UPDATE users SET student_id_number=?, school_name=?, is_student=1 WHERE id=?");
    $st->bind_param('ssi', $idNum, $school, $u['id']);
    $st->execute(); $st->close();
    $studentMsg = 'Verification submitted! Our team will review within 24–48 hours.';
}

// ---- AJAX: cancel a booking from account page ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_cancel_booking'])) {
    header('Content-Type: application/json');
    require_login();
    $u   = current_user();
    $bid = (int)($_POST['booking_id'] ?? 0);
    $st  = db()->prepare("UPDATE bookings SET status='cancelled' WHERE id=? AND user_id=?");
    $st->bind_param('ii', $bid, $u['id']);
    $st->execute();
    $ok = $st->affected_rows > 0;
    $st->close();
    echo json_encode(['success' => $ok]);
    exit;
}

// ---- Guard: must be logged in ----
require_login('login.php?redirect=account.php');
$user = current_user();

// ---- Load user data from DB ----
$dbUser = [];
$st = db()->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
$st->bind_param('i', $user['id']);
$st->execute();
$res = $st->get_result();
$dbUser = $res->fetch_assoc() ?? [];
$st->close();

// Upcoming bookings
$upcoming = [];
$st = db()->prepare(
    "SELECT b.*, p.reference_no FROM bookings b
     LEFT JOIN payments p ON p.booking_id=b.id
     WHERE b.user_id=? AND b.status IN ('pending','confirmed') AND b.booking_date >= CURDATE()
     ORDER BY b.booking_date ASC, b.time_slot ASC"
);
$st->bind_param('i', $user['id']);
$st->execute();
$res = $st->get_result();
while ($row = $res->fetch_assoc()) $upcoming[] = $row;
$st->close();

// Past bookings
$past = [];
$st = db()->prepare(
    "SELECT b.*, p.reference_no FROM bookings b
     LEFT JOIN payments p ON p.booking_id=b.id
     WHERE b.user_id=? AND (b.status IN ('completed','cancelled') OR b.booking_date < CURDATE())
     ORDER BY b.booking_date DESC LIMIT 20"
);
$st->bind_param('i', $user['id']);
$st->execute();
$res = $st->get_result();
while ($row = $res->fetch_assoc()) $past[] = $row;
$st->close();

// Support tickets
$tickets = [];
$st = db()->prepare("SELECT * FROM support_tickets WHERE user_id=? ORDER BY created_at DESC LIMIT 10");
$st->bind_param('i', $user['id']);
$st->execute();
$res = $st->get_result();
while ($row = $res->fetch_assoc()) $tickets[] = $row;
$st->close();

// Determine active tab from hash
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include 'includes/head.php'; ?></head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="account-section pb-5">
  <div id="accountContent">
    <div class="container">
      <h1 class="text-center fw-bold mb-3" style="letter-spacing:0.08em;">ACCOUNT</h1>
      <p class="text-center text-muted small mb-3">Welcome back, <strong><?= htmlspecialchars($user['full_name']) ?></strong></p>

      <!-- TABS -->
      <div class="account-tabs mb-4">
        <button class="account-tab-btn active" data-tab="upcoming"  onclick="switchTab('upcoming')">Upcoming Sessions</button>
        <button class="account-tab-btn"         data-tab="past"     onclick="switchTab('past')">Past Activity Log</button>
        <button class="account-tab-btn"         data-tab="student"  onclick="switchTab('student')">Student Verification</button>
        <button class="account-tab-btn"         data-tab="profile"  onclick="switchTab('profile')">Profile Settings</button>
        <button class="account-tab-btn"         data-tab="support"  onclick="switchTab('support')">Support Ticket Form</button>
      </div>

      <!-- ==================== UPCOMING SESSIONS ==================== -->
      <div id="tab-upcoming">
        <p class="text-muted text-center small mb-4">Your upcoming court bookings and sessions</p>
        <?php if (empty($upcoming)): ?>
        <div class="text-center py-4 text-muted">
          <i class="bi bi-calendar-x fs-1 mb-3"></i>
          <p>No upcoming bookings found.</p>
        </div>
        <?php else: ?>
        <?php foreach ($upcoming as $b): ?>
        <div class="session-card" id="booking-<?= $b['id'] ?>">
          <div>
            <div class="session-info-item mb-2"><i class="bi bi-geo-alt-fill"></i> <?= htmlspecialchars($b['court_name']) ?></div>
            <div class="session-info-item mb-2"><i class="bi bi-calendar3"></i>
              <?= date('l, F j, Y', strtotime($b['booking_date'])) ?></div>
            <div class="session-info-item"><i class="bi bi-clock"></i> <?= htmlspecialchars($b['time_slot']) ?></div>
            <?php if ($b['reference_no']): ?>
            <div class="session-info-item mt-1 small text-muted"><i class="bi bi-receipt me-1"></i>Ref: <?= htmlspecialchars($b['reference_no']) ?></div>
            <?php endif; ?>
            <span class="session-status-badge badge-confirmed mt-2 d-inline-block" id="status-<?= $b['id'] ?>">Confirmed</span>
          </div>
          <div class="text-end">
            <div class="session-price mb-2">₱<?= number_format($b['total_amount'], 2) ?></div>
            <button class="btn btn-sm fw-bold" style="background:var(--red);color:#fff;"
                    onclick="cancelBooking(<?= $b['id'] ?>)">Cancel Booking</button>
          </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
        <div class="text-center mt-3">
          <a href="schedules.php" class="btn btn-yellow px-4">+ Book New Session</a>
        </div>
      </div>

      <!-- ==================== PAST ACTIVITY LOG ==================== -->
      <div id="tab-past" class="d-none">
        <p class="text-muted text-center small mb-4">History of your past bookings and sessions</p>
        <?php if (empty($past)): ?>
        <div class="text-center py-4 text-muted">
          <i class="bi bi-clock-history fs-1 mb-3"></i>
          <p>No past bookings found.</p>
        </div>
        <?php else: ?>
        <?php foreach ($past as $b):
          $badge = 'badge-past';
          $label = 'Completed';
          if ($b['status'] === 'cancelled') { $badge = 'badge-cancelled-tag'; $label = 'Cancelled'; }
        ?>
        <div class="session-card">
          <div>
            <div class="session-info-item mb-2"><i class="bi bi-geo-alt-fill"></i> <?= htmlspecialchars($b['court_name']) ?></div>
            <div class="session-info-item mb-2"><i class="bi bi-calendar3"></i>
              <?= date('l, F j, Y', strtotime($b['booking_date'])) ?></div>
            <div class="session-info-item"><i class="bi bi-clock"></i> <?= htmlspecialchars($b['time_slot']) ?></div>
            <span class="session-status-badge <?= $badge ?> mt-2 d-inline-block"><?= $label ?></span>
          </div>
          <div class="text-end">
            <div class="session-price mb-2">₱<?= number_format($b['total_amount'], 2) ?></div>
            <a href="receipt.php?booking_id=<?= $b['id'] ?>" class="btn btn-sm fw-bold"
               style="background:var(--yellow);color:var(--dark);">View Receipt</a>
          </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- ==================== STUDENT VERIFICATION ==================== -->
      <div id="tab-student" class="d-none">
        <p class="text-muted text-center small mb-4">Verify your student status to receive exclusive discounts and benefits</p>
        <div class="row justify-content-center">
          <div class="col-12 col-md-7">
            <?php if ($studentMsg): ?>
            <div class="alert alert-success py-2 small"><?= htmlspecialchars($studentMsg) ?></div>
            <?php endif; ?>
            <div class="verification-status-box">
              <?php if ($dbUser['student_verified']): ?>
              <i class="bi bi-check-circle-fill fs-4 text-success"></i>
              <span class="text-success fw-semibold">Verified Student</span>
              <?php elseif ($dbUser['is_student']): ?>
              <i class="bi bi-hourglass-split fs-4 text-warning"></i>
              <span>Pending Review – Your ID is being verified</span>
              <?php else: ?>
              <i class="bi bi-exclamation-circle fs-4 text-muted"></i>
              <span>Not Verified – Upload your student ID to get verified</span>
              <?php endif; ?>
            </div>
            <?php if (!$dbUser['student_verified']): ?>
            <form class="spec-card" method="POST" action="account.php#student" enctype="multipart/form-data">
              <h6 class="fw-bold mb-3">Upload Student ID</h6>
              <div class="mb-3">
                <label class="form-label">Student ID Number</label>
                <input type="text" name="student_id_number" class="form-control"
                       placeholder="Enter your student ID number"
                       value="<?= htmlspecialchars($dbUser['student_id_number'] ?? '') ?>">
              </div>
              <div class="mb-3">
                <label class="form-label">University / School Name</label>
                <input type="text" name="school_name" class="form-control"
                       placeholder="Enter your school name"
                       value="<?= htmlspecialchars($dbUser['school_name'] ?? '') ?>">
              </div>
              <div class="mb-3">
                <label class="form-label">Upload Student ID Image</label>
                <div class="upload-box">
                  <i class="bi bi-cloud-upload fs-3 text-yellow mb-2"></i>
                  <div class="fw-semibold">Click to upload</div>
                  <div class="text-muted small">JPG, PNG, PDF up to 5MB</div>
                  <input type="file" name="student_id_file" class="form-control mt-2" accept="image/*,.pdf">
                </div>
              </div>
              <button type="submit" name="submit_student" class="btn btn-yellow w-100 py-2 fw-bold">Submit for Verification</button>
            </form>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- ==================== PROFILE SETTINGS ==================== -->
      <div id="tab-profile" class="d-none">
        <p class="text-muted text-center small mb-4">Manage your account information</p>
        <div class="row justify-content-center">
          <div class="col-12 col-md-7">

            <?php if ($profileMsg): ?>
            <div class="alert alert-success py-2 small"><?= htmlspecialchars($profileMsg) ?></div>
            <?php endif; ?>
            <?php if ($profileErr): ?>
            <div class="alert alert-danger py-2 small"><?= htmlspecialchars($profileErr) ?></div>
            <?php endif; ?>

            <!-- Update profile -->
            <form class="spec-card mb-3" method="POST" action="account.php#profile">
              <h6 class="fw-bold mb-3">Personal Information</h6>
              <div class="row g-3">
                <div class="col-6">
                  <label class="form-label">First Name</label>
                  <input type="text" name="first_name" class="form-control"
                         value="<?= htmlspecialchars($dbUser['first_name'] ?? $user['first_name']) ?>">
                </div>
                <div class="col-6">
                  <label class="form-label">Last Name</label>
                  <input type="text" name="last_name" class="form-control"
                         value="<?= htmlspecialchars($dbUser['last_name'] ?? $user['last_name']) ?>">
                </div>
              </div>
              <div class="mt-3">
                <label class="form-label">Email</label>
                <input type="email" class="form-control"
                       value="<?= htmlspecialchars($dbUser['email'] ?? $user['email']) ?>" disabled>
                <div class="text-muted small mt-1">Email cannot be changed.</div>
              </div>
              <div class="mt-3">
                <label class="form-label">Phone Number</label>
                <div class="input-group">
                  <span class="input-group-text">+63</span>
                  <input type="tel" name="phone" class="form-control" maxlength="10"
                         value="<?= htmlspecialchars($dbUser['phone'] ?? '') ?>">
                </div>
              </div>
              <button type="submit" name="update_profile" class="btn btn-yellow w-100 py-2 fw-bold mt-3">Save Changes</button>
            </form>

            <!-- Change password -->
            <?php if ($pwdMsg): ?>
            <div class="alert alert-success py-2 small"><?= htmlspecialchars($pwdMsg) ?></div>
            <?php endif; ?>
            <?php if ($pwdErr): ?>
            <div class="alert alert-danger py-2 small"><?= htmlspecialchars($pwdErr) ?></div>
            <?php endif; ?>

            <form class="spec-card" method="POST" action="account.php#profile">
              <h6 class="fw-bold mb-3">Change Password</h6>
              <div class="mb-3">
                <label class="form-label">Current Password</label>
                <input type="password" name="old_password" class="form-control" placeholder="••••••••">
              </div>
              <div class="mb-3">
                <label class="form-label">New Password</label>
                <input type="password" name="new_password" class="form-control" placeholder="••••••••">
                <div class="text-muted small mt-1">At least 8 chars with upper &amp; lowercase letters.</div>
              </div>
              <div class="mb-3">
                <label class="form-label">Confirm New Password</label>
                <input type="password" name="conf_password" class="form-control" placeholder="••••••••">
              </div>
              <button type="submit" name="change_password" class="btn btn-yellow w-100 py-2 fw-bold">Change Password</button>
            </form>
          </div>
        </div>
      </div>

      <!-- ==================== SUPPORT TICKET FORM ==================== -->
      <div id="tab-support" class="d-none">
        <p class="text-muted text-center small mb-4">Having an issue? Submit a support ticket and we'll get back to you.</p>
        <div class="row justify-content-center">
          <div class="col-12 col-md-7">

            <?php if ($ticketMsg): ?>
            <div class="alert alert-success py-2 small"><?= htmlspecialchars($ticketMsg) ?></div>
            <?php endif; ?>

            <form class="spec-card" method="POST" action="account.php#support">
              <h6 class="fw-bold mb-3">Submit a Ticket</h6>
              <div class="mb-3">
                <label class="form-label">Category</label>
                <select name="ticket_category" class="form-select">
                  <option value="booking">Booking Issue</option>
                  <option value="payment">Payment Issue</option>
                  <option value="account">Account Issue</option>
                  <option value="facility">Facility Issue</option>
                  <option value="other">Other</option>
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label">Subject</label>
                <input type="text" name="ticket_subject" class="form-control" placeholder="Brief description of your issue" required>
              </div>
              <div class="mb-3">
                <label class="form-label">Message</label>
                <textarea name="ticket_message" class="form-control" rows="5"
                          placeholder="Please describe your issue in detail..." required></textarea>
              </div>
              <button type="submit" name="submit_ticket" class="btn btn-yellow w-100 py-2 fw-bold">Submit Ticket</button>
            </form>

            <!-- My tickets -->
            <?php if (!empty($tickets)): ?>
            <div class="mt-4">
              <h6 class="fw-bold mb-3">My Tickets</h6>
              <?php foreach ($tickets as $t): ?>
              <div class="spec-card mb-2">
                <div class="d-flex justify-content-between align-items-start">
                  <div>
                    <div class="fw-semibold small"><?= htmlspecialchars($t['subject']) ?></div>
                    <div class="text-muted" style="font-size:0.78rem;"><?= date('M j, Y', strtotime($t['created_at'])) ?></div>
                  </div>
                  <span class="badge <?= $t['status']==='open'?'bg-warning text-dark':'bg-success' ?> small">
                    <?= ucfirst(str_replace('_',' ',$t['status'])) ?>
                  </span>
                </div>
                <p class="small text-muted mt-2 mb-0"><?= htmlspecialchars(mb_substr($t['message'],0,120)) ?>…</p>
              </div>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>

          </div>
        </div>
      </div>

    </div><!-- /container -->
  </div><!-- /accountContent -->
</div>

<?php include 'includes/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
<script src="assets/js/main.js"></script>
<script>
function switchTab(tabName) {
  document.querySelectorAll('[id^="tab-"]').forEach(el => el.classList.add('d-none'));
  document.getElementById('tab-' + tabName).classList.remove('d-none');
  document.querySelectorAll('.account-tab-btn').forEach(b => b.classList.remove('active'));
  const btn = document.querySelector(`.account-tab-btn[data-tab="${tabName}"]`);
  if (btn) btn.classList.add('active');
  window.location.hash = tabName;
}

// Read hash from URL on load
(function() {
  const hash = window.location.hash.replace('#','');
  const tabs = ['upcoming','past','student','profile','support'];
  if (tabs.includes(hash)) switchTab(hash);
})();

// Cancel a booking via AJAX
function cancelBooking(bookingId) {
  if (!confirm('Are you sure you want to cancel this booking?')) return;
  fetch('account.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: `ajax_cancel_booking=1&booking_id=${bookingId}`
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      const badge = document.getElementById('status-' + bookingId);
      if (badge) { badge.textContent = 'Cancelled'; badge.className = 'session-status-badge badge-cancelled-tag mt-2 d-inline-block'; }
      const card = document.getElementById('booking-' + bookingId);
      if (card) {
        const btn = card.querySelector('button');
        if (btn) btn.disabled = true;
      }
    } else {
      alert('Could not cancel booking. Please try again.');
    }
  });
}
</script>
</body>
</html>
