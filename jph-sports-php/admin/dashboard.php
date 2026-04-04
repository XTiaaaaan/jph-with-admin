<?php
$page_title = 'Dashboard';
$active_nav = 'dashboard';
require_once __DIR__ . '/includes/admin_auth.php';
require_admin();
$db = db();

// Stats
$total_bookings  = $db->query("SELECT COUNT(*) FROM bookings")->fetch_row()[0];
$active_users    = $db->query("SELECT COUNT(*) FROM users")->fetch_row()[0];
$total_revenue   = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='paid'")->fetch_row()[0];
$avail_slots     = $db->query("SELECT COUNT(*) FROM schedules WHERE is_occupied=0")->fetch_row()[0];
$pending_bookings = $db->query("SELECT COUNT(*) FROM bookings WHERE status='pending'")->fetch_row()[0];
$pending_payments = $db->query("SELECT COUNT(*) FROM payments WHERE status='pending'")->fetch_row()[0];

// Recent bookings
$recent = $db->query("
  SELECT b.*, CONCAT(u.first_name,' ',u.last_name) AS user_name, u.email,
         p.status AS pay_status, p.payment_method
  FROM bookings b
  JOIN users u ON u.id = b.user_id
  LEFT JOIN payments p ON p.booking_id = b.id
  ORDER BY b.created_at DESC LIMIT 8
");

// Revenue by sport
$sport_rev = $db->query("
  SELECT b.sport, COALESCE(SUM(p.amount),0) AS rev, COUNT(*) AS cnt
  FROM bookings b
  LEFT JOIN payments p ON p.booking_id = b.id AND p.status='paid'
  GROUP BY b.sport ORDER BY rev DESC
");
$sport_rows = [];
$max_rev = 1;
while ($r = $sport_rev->fetch_assoc()) { $sport_rows[] = $r; if ($r['rev'] > $max_rev) $max_rev = $r['rev']; }

include __DIR__ . '/includes/layout_head.php';
?>

<!-- Stats Row -->
<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="d-flex align-items-start justify-content-between gap-3">
        <div>
          <div class="stat-label">Total Bookings</div>
          <div class="stat-value"><?= number_format($total_bookings) ?></div>
          <?php if ($pending_bookings > 0): ?>
          <div class="stat-change mt-1">
            <i class="bi bi-clock-fill me-1"></i><?= $pending_bookings ?> pending
          </div>
          <?php endif; ?>
        </div>
        <div class="stat-icon yellow"><i class="bi bi-receipt-cutoff"></i></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card green">
      <div class="d-flex align-items-start justify-content-between gap-3">
        <div>
          <div class="stat-label">Registered Users</div>
          <div class="stat-value"><?= number_format($active_users) ?></div>
        </div>
        <div class="stat-icon green"><i class="bi bi-people-fill"></i></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card blue">
      <div class="d-flex align-items-start justify-content-between gap-3">
        <div>
          <div class="stat-label">Total Revenue</div>
          <div class="stat-value">₱<?= number_format($total_revenue, 0) ?></div>
          <?php if ($pending_payments > 0): ?>
          <div class="stat-change mt-1">
            <i class="bi bi-hourglass me-1"></i><?= $pending_payments ?> unverified
          </div>
          <?php endif; ?>
        </div>
        <div class="stat-icon blue"><i class="bi bi-cash-coin"></i></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="d-flex align-items-start justify-content-between gap-3">
        <div>
          <div class="stat-label">Available Slots</div>
          <div class="stat-value"><?= number_format($avail_slots) ?></div>
        </div>
        <div class="stat-icon yellow"><i class="bi bi-calendar-check"></i></div>
      </div>
    </div>
  </div>
</div>

<!-- Quick Actions -->
<div class="admin-card mb-4">
  <div class="admin-card-header">
    <h6 class="admin-card-title"><i class="bi bi-lightning-charge-fill text-yellow me-2"></i>Quick Actions</h6>
  </div>
  <div class="admin-card-body">
    <div class="row g-3">
      <div class="col-6 col-md-4 col-lg-2">
        <a href="schedules.php?action=add" class="quick-action-btn">
          <div class="qa-icon"><i class="bi bi-calendar-plus"></i></div>
          <span>Add Schedule</span>
        </a>
      </div>
      <div class="col-6 col-md-4 col-lg-2">
        <a href="bookings.php" class="quick-action-btn">
          <div class="qa-icon"><i class="bi bi-receipt"></i></div>
          <span>View Bookings</span>
        </a>
      </div>
      <div class="col-6 col-md-4 col-lg-2">
        <a href="discounts.php?action=add" class="quick-action-btn">
          <div class="qa-icon"><i class="bi bi-tag"></i></div>
          <span>New Discount</span>
        </a>
      </div>
      <div class="col-6 col-md-4 col-lg-2">
        <a href="admins.php?action=add" class="quick-action-btn">
          <div class="qa-icon"><i class="bi bi-person-plus"></i></div>
          <span>Add Admin</span>
        </a>
      </div>
      <div class="col-6 col-md-4 col-lg-2">
        <a href="users.php" class="quick-action-btn">
          <div class="qa-icon"><i class="bi bi-people"></i></div>
          <span>Manage Users</span>
        </a>
      </div>
      <div class="col-6 col-md-4 col-lg-2">
        <a href="payments.php" class="quick-action-btn">
          <div class="qa-icon"><i class="bi bi-credit-card"></i></div>
          <span>Payments</span>
        </a>
      </div>
    </div>
  </div>
</div>

<div class="row g-4">
  <!-- Recent Bookings -->
  <div class="col-lg-8">
    <div class="admin-card">
      <div class="admin-card-header">
        <h6 class="admin-card-title"><i class="bi bi-clock-history me-2 text-yellow"></i>Recent Bookings</h6>
        <a href="bookings.php" class="btn-admin-outline" style="font-size:0.8rem;padding:5px 12px;">View All</a>
      </div>
      <div class="table-wrapper">
        <table class="admin-table">
          <thead>
            <tr>
              <th>#</th>
              <th>User</th>
              <th>Sport / Court</th>
              <th>Date</th>
              <th>Amount</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($row = $recent->fetch_assoc()): ?>
            <tr>
              <td style="color:var(--text-muted-custom);font-size:0.78rem;">#<?= $row['id'] ?></td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <div class="user-avatar"><?= strtoupper(substr($row['user_name'],0,1)) ?></div>
                  <div>
                    <div style="font-weight:600;font-size:0.83rem;"><?= htmlspecialchars($row['user_name']) ?></div>
                    <div style="font-size:0.72rem;color:var(--text-muted-custom);"><?= htmlspecialchars($row['email']) ?></div>
                  </div>
                </div>
              </td>
              <td>
                <div style="font-weight:600;font-size:0.83rem;"><?= ucfirst(htmlspecialchars($row['sport'])) ?></div>
                <div style="font-size:0.72rem;color:var(--text-muted-custom);"><?= htmlspecialchars($row['court_name']) ?></div>
              </td>
              <td style="font-size:0.82rem;">
                <?= date('M d, Y', strtotime($row['booking_date'])) ?><br>
                <span style="color:var(--text-muted-custom);font-size:0.72rem;"><?= $row['time_slot'] ?></span>
              </td>
              <td style="font-weight:700;font-size:0.88rem;">₱<?= number_format($row['total_amount'],2) ?></td>
              <td><span class="badge-status badge-<?= $row['status'] ?>"><?= ucfirst($row['status']) ?></span></td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Revenue by Sport -->
  <div class="col-lg-4">
    <div class="admin-card h-100">
      <div class="admin-card-header">
        <h6 class="admin-card-title"><i class="bi bi-bar-chart me-2 text-yellow"></i>Revenue by Sport</h6>
      </div>
      <div class="admin-card-body">
        <?php foreach ($sport_rows as $sr): ?>
        <div class="mb-3">
          <div class="d-flex justify-content-between mb-1">
            <span style="font-size:0.83rem;font-weight:600;text-transform:capitalize;"><?= htmlspecialchars($sr['sport']) ?></span>
            <span style="font-size:0.83rem;font-weight:700;">₱<?= number_format($sr['rev'],0) ?></span>
          </div>
          <div class="progress-bar-custom">
            <div class="progress-fill" style="width:<?= $max_rev > 0 ? round($sr['rev']/$max_rev*100) : 0 ?>%"></div>
          </div>
          <div style="font-size:0.72rem;color:var(--text-muted-custom);margin-top:2px;"><?= $sr['cnt'] ?> bookings</div>
        </div>
        <?php endforeach; ?>
        <?php if (empty($sport_rows)): ?>
        <p class="text-muted-custom" style="font-size:0.85rem;">No revenue data yet.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/layout_foot.php'; ?>
