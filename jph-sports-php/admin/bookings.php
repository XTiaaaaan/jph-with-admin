<?php
$page_title = 'Booking Management';
$active_nav = 'bookings';
require_once __DIR__ . '/includes/admin_auth.php';
require_admin();
$db = db();

// Update booking status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'update_status') {
        $id     = (int)$_POST['id'];
        $status = $_POST['status'] ?? 'pending';
        $allowed = ['pending','confirmed','cancelled','completed'];
        if (in_array($status, $allowed)) {
            $stmt = $db->prepare("UPDATE bookings SET status=? WHERE id=?");
            $stmt->bind_param('si', $status, $id);
            $stmt->execute();
            $stmt->close();
            $_SESSION['admin_flash'] = ['type'=>'success','msg'=>'Booking status updated.'];
        }
    }
    header('Location: bookings.php');
    exit;
}

$f_status = $_GET['status'] ?? '';
$f_sport  = $_GET['sport']  ?? '';

$where  = '1=1';
$params = [];
$types  = '';
if ($f_status) { $where .= ' AND b.status = ?'; $params[] = $f_status; $types .= 's'; }
if ($f_sport)  { $where .= ' AND b.sport = ?';  $params[] = $f_sport;  $types .= 's'; }

$stmt = $db->prepare("
  SELECT b.*, CONCAT(u.first_name,' ',u.last_name) AS user_name, u.email, u.phone,
         p.status AS pay_status, p.payment_method, p.amount AS paid_amount,
         p.proof_filename, p.reference_no
  FROM bookings b
  JOIN users u ON u.id = b.user_id
  LEFT JOIN payments p ON p.booking_id = b.id
  WHERE $where
  ORDER BY b.created_at DESC
");
if ($types) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$bookings = $stmt->get_result();
$stmt->close();

include __DIR__ . '/includes/layout_head.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
  <div>
    <h5 class="fw-700 mb-0">Booking Management</h5>
    <div class="text-muted-custom" style="font-size:0.82rem;">View and manage all customer bookings</div>
  </div>
</div>

<!-- Filters -->
<div class="admin-card mb-4">
  <div class="admin-card-body py-3">
    <form method="GET" class="filter-bar">
      <div class="search-input-wrap">
        <i class="bi bi-search"></i>
        <input type="text" class="admin-form-control" placeholder="Search by user, court, reference..."
               data-search-target="#bookTable">
      </div>
      <select name="status" class="admin-form-control admin-form-select" style="max-width:160px;">
        <option value="">All Statuses</option>
        <?php foreach (['pending','confirmed','cancelled','completed'] as $s): ?>
        <option value="<?= $s ?>" <?= $f_status===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="sport" class="admin-form-control admin-form-select" style="max-width:150px;">
        <option value="">All Sports</option>
        <?php foreach (['basketball','badminton','tennis','volleyball'] as $s): ?>
        <option value="<?= $s ?>" <?= $f_sport===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn-admin-primary"><i class="bi bi-funnel"></i> Filter</button>
      <a href="bookings.php" class="btn-admin-outline">Clear</a>
    </form>
  </div>
</div>

<div class="admin-card">
  <div class="table-wrapper" data-paginate="#bookPaging" data-per-page="10">
    <table class="admin-table" id="bookTable">
      <thead>
        <tr>
          <th>#</th>
          <th>User</th>
          <th>Sport / Court</th>
          <th>Date & Slot</th>
          <th>Total</th>
          <th>Payment</th>
          <th>Proof</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $bookings->fetch_assoc()): ?>
        <tr>
          <td style="color:var(--text-muted-custom);font-size:0.78rem;">#<?= $row['id'] ?></td>
          <td>
            <div class="d-flex align-items-center gap-2">
              <div class="user-avatar"><?= strtoupper(substr($row['user_name'],0,1)) ?></div>
              <div>
                <div style="font-weight:600;font-size:0.83rem;"><?= htmlspecialchars($row['user_name']) ?></div>
                <div style="font-size:0.7rem;color:var(--text-muted-custom);"><?= htmlspecialchars($row['email']) ?></div>
                <?php if ($row['phone']): ?>
                <div style="font-size:0.7rem;color:var(--text-muted-custom);"><?= htmlspecialchars($row['phone']) ?></div>
                <?php endif; ?>
              </div>
            </div>
          </td>
          <td>
            <div style="font-weight:600;font-size:0.83rem;text-transform:capitalize;"><?= htmlspecialchars($row['sport']) ?></div>
            <div style="font-size:0.72rem;color:var(--text-muted-custom);"><?= htmlspecialchars($row['court_name']) ?></div>
          </td>
          <td style="font-size:0.82rem;">
            <?= date('M d, Y', strtotime($row['booking_date'])) ?><br>
            <span style="color:var(--text-muted-custom);font-size:0.72rem;"><?= $row['time_slot'] ?></span>
          </td>
          <td>
            <div style="font-weight:700;font-size:0.88rem;">₱<?= number_format($row['total_amount'],2) ?></div>
            <?php if ($row['discount_amt'] > 0): ?>
            <div style="font-size:0.7rem;color:#0ea84c;">-₱<?= number_format($row['discount_amt'],2) ?> disc.</div>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($row['payment_method']): ?>
            <div style="font-size:0.82rem;font-weight:500;text-transform:uppercase;"><?= htmlspecialchars($row['payment_method']) ?></div>
            <?php if ($row['reference_no']): ?>
            <div style="font-size:0.7rem;color:var(--text-muted-custom);"><?= htmlspecialchars($row['reference_no']) ?></div>
            <?php endif; ?>
            <?php if ($row['pay_status']): ?>
            <span class="badge-status badge-<?= $row['pay_status'] ?>" style="margin-top:2px;"><?= ucfirst($row['pay_status']) ?></span>
            <?php endif; ?>
            <?php else: echo '<span style="color:var(--text-muted-custom);font-size:0.8rem;">None</span>'; endif; ?>
          </td>
          <td>
            <?php
            $proof = $row['proof_filename'];
            if ($proof) {
                $proof_path = '../../uploads/proofs/' . $proof;
                $web_path   = '../uploads/proofs/' . $proof;
                $exists     = file_exists(__DIR__ . '/../uploads/proofs/' . $proof);
                if ($exists):
            ?>
            <img src="<?= $web_path ?>" class="proof-thumb" alt="Proof"
                 onclick="previewImage('<?= $web_path ?>', 'Booking #<?= $row['id'] ?> – <?= htmlspecialchars($row['user_name']) ?>')">
            <?php else: ?>
            <button class="btn-icon btn-icon-view" onclick="previewImage('<?= $web_path ?>','Proof')" title="View proof">
              <i class="bi bi-file-image"></i>
            </button>
            <?php endif; } else { ?>
            <div class="proof-placeholder"><span>N/A</span></div>
            <?php } ?>
          </td>
          <td><span class="badge-status badge-<?= $row['status'] ?>"><?= ucfirst($row['status']) ?></span></td>
          <td>
            <button class="btn-icon btn-icon-edit" title="Change status"
              onclick="openStatusModal(<?= $row['id'] ?>, '<?= $row['status'] ?>')">
              <i class="bi bi-pencil"></i>
            </button>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
  <div class="admin-pagination">
    <span class="paging-info"></span>
    <div class="paging-btns" id="bookPaging"></div>
  </div>
</div>

<!-- Change Status Modal -->
<div class="modal fade admin-modal" id="statusModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered" style="max-width:380px;">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Update Booking Status</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="update_status">
        <input type="hidden" name="id" id="stat_book_id">
        <div class="modal-body">
          <label class="admin-form-label">New Status</label>
          <select name="status" id="stat_status" class="admin-form-control admin-form-select">
            <option value="pending">Pending</option>
            <option value="confirmed">Confirmed</option>
            <option value="cancelled">Cancelled</option>
            <option value="completed">Completed</option>
          </select>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-admin-outline" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-admin-primary"><i class="bi bi-check-lg"></i> Update</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openStatusModal(id, status) {
  document.getElementById('stat_book_id').value = id;
  document.getElementById('stat_status').value  = status;
  new bootstrap.Modal(document.getElementById('statusModal')).show();
}
</script>
<?php include __DIR__ . '/includes/layout_foot.php'; ?>
