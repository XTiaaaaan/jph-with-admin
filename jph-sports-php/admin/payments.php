<?php
$page_title = 'Payment Management';
$active_nav = 'payments';
require_once __DIR__ . '/includes/admin_auth.php';
require_admin();
$db = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'update_payment') {
        $id     = (int)$_POST['id'];
        $status = $_POST['status'] ?? 'pending';
        $allowed = ['pending','paid','refunded','failed'];
        if (in_array($status, $allowed)) {
            $paid_at = $status === 'paid' ? 'NOW()' : 'NULL';
            $stmt = $db->prepare("UPDATE payments SET status=?, paid_at=$paid_at WHERE id=?");
            $stmt->bind_param('si', $status, $id);
            $stmt->execute();
            // Also update booking status if paid
            if ($status === 'paid') {
                $p = $db->query("SELECT booking_id FROM payments WHERE id=$id")->fetch_assoc();
                if ($p) $db->query("UPDATE bookings SET status='confirmed' WHERE id=" . (int)$p['booking_id']);
            }
            $_SESSION['admin_flash'] = ['type'=>'success','msg'=>'Payment status updated.'];
        }
    }
    header('Location: payments.php');
    exit;
}

$f_status = $_GET['status'] ?? '';
$f_method = $_GET['method'] ?? '';
$where = '1=1';
$params = []; $types = '';
if ($f_status) { $where .= ' AND p.status = ?'; $params[] = $f_status; $types .= 's'; }
if ($f_method) { $where .= ' AND p.payment_method = ?'; $params[] = $f_method; $types .= 's'; }

$stmt = $db->prepare("
  SELECT p.*, CONCAT(u.first_name,' ',u.last_name) AS user_name, u.email,
         b.court_name, b.sport, b.booking_date, b.time_slot
  FROM payments p
  JOIN users u ON u.id = p.user_id
  JOIN bookings b ON b.id = p.booking_id
  WHERE $where
  ORDER BY p.created_at DESC
");
if ($types) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$payments = $stmt->get_result();
$stmt->close();

include __DIR__ . '/includes/layout_head.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
  <div>
    <h5 class="fw-700 mb-0">Payment Management</h5>
    <div class="text-muted-custom" style="font-size:0.82rem;">View and verify payments with proof of payment</div>
  </div>
</div>

<!-- Filters -->
<div class="admin-card mb-4">
  <div class="admin-card-body py-3">
    <form method="GET" class="filter-bar">
      <div class="search-input-wrap">
        <i class="bi bi-search"></i>
        <input type="text" class="admin-form-control" placeholder="Search by user, reference no..."
               data-search-target="#payTable">
      </div>
      <select name="status" class="admin-form-control admin-form-select" style="max-width:150px;">
        <option value="">All Statuses</option>
        <?php foreach (['pending','paid','refunded','failed'] as $s): ?>
        <option value="<?= $s ?>" <?= $f_status===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="method" class="admin-form-control admin-form-select" style="max-width:150px;">
        <option value="">All Methods</option>
        <?php foreach (['gcash','paymaya','paypal','bank'] as $m): ?>
        <option value="<?= $m ?>" <?= $f_method===$m?'selected':'' ?>><?= ucfirst($m) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn-admin-primary"><i class="bi bi-funnel"></i> Filter</button>
      <a href="payments.php" class="btn-admin-outline">Clear</a>
    </form>
  </div>
</div>

<div class="admin-card">
  <div class="table-wrapper" data-paginate="#payPaging" data-per-page="10">
    <table class="admin-table" id="payTable">
      <thead>
        <tr>
          <th>#</th>
          <th>User</th>
          <th>Booking</th>
          <th>Method</th>
          <th>Amount</th>
          <th>Reference</th>
          <th>Proof</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $payments->fetch_assoc()): ?>
        <tr>
          <td style="color:var(--text-muted-custom);font-size:0.78rem;"><?= $row['id'] ?></td>
          <td>
            <div class="d-flex align-items-center gap-2">
              <div class="user-avatar"><?= strtoupper(substr($row['user_name'],0,1)) ?></div>
              <div>
                <div style="font-weight:600;font-size:0.83rem;"><?= htmlspecialchars($row['user_name']) ?></div>
                <div style="font-size:0.7rem;color:var(--text-muted-custom);"><?= htmlspecialchars($row['email']) ?></div>
              </div>
            </div>
          </td>
          <td>
            <div style="font-size:0.82rem;font-weight:500;text-transform:capitalize;"><?= htmlspecialchars($row['sport']) ?></div>
            <div style="font-size:0.7rem;color:var(--text-muted-custom);"><?= htmlspecialchars($row['court_name']) ?></div>
            <div style="font-size:0.7rem;color:var(--text-muted-custom);"><?= date('M d, Y', strtotime($row['booking_date'])) ?> · <?= $row['time_slot'] ?></div>
          </td>
          <td>
            <span style="text-transform:uppercase;font-weight:600;font-size:0.82rem;"><?= htmlspecialchars($row['payment_method']) ?></span>
          </td>
          <td style="font-weight:700;">₱<?= number_format($row['amount'],2) ?></td>
          <td>
            <?php if ($row['reference_no']): ?>
            <code style="font-size:0.75rem;background:var(--admin-bg);padding:2px 7px;border-radius:4px;"><?= htmlspecialchars($row['reference_no']) ?></code>
            <?php else: echo '<span style="color:var(--text-muted-custom);font-size:0.8rem;">—</span>'; endif; ?>
          </td>
          <td>
            <?php
            $proof = $row['proof_filename'];
            if ($proof) {
                $web_path = '../uploads/proofs/' . $proof;
                $exists   = file_exists(__DIR__ . '/../uploads/proofs/' . $proof);
            ?>
            <div class="d-flex align-items-center gap-2">
              <?php if ($exists): ?>
              <img src="<?= $web_path ?>" class="proof-thumb" alt="Proof"
                   onclick="previewImage('<?= $web_path ?>','Payment Proof – <?= htmlspecialchars($row['user_name']) ?> · Ref: <?= htmlspecialchars($row['reference_no'] ?? '') ?>')">
              <?php else: ?>
              <span style="font-size:0.75rem;color:var(--text-muted-custom);">File missing</span>
              <?php endif; ?>
              <span style="font-size:0.7rem;color:var(--text-muted-custom);max-width:80px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= htmlspecialchars($proof) ?>"><?= htmlspecialchars($proof) ?></span>
            </div>
            <?php } else { ?>
            <div class="proof-placeholder"><span>N/A</span></div>
            <?php } ?>
          </td>
          <td><span class="badge-status badge-<?= $row['status'] ?>"><?= ucfirst($row['status']) ?></span></td>
          <td>
            <button class="btn-icon btn-icon-edit" onclick="openPayModal(<?= $row['id'] ?>,'<?= $row['status'] ?>')" title="Update status">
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
    <div class="paging-btns" id="payPaging"></div>
  </div>
</div>

<!-- Update Payment Modal -->
<div class="modal fade admin-modal" id="payModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered" style="max-width:360px;">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-credit-card me-2"></i>Update Payment Status</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="update_payment">
        <input type="hidden" name="id" id="pay_id">
        <div class="modal-body">
          <label class="admin-form-label">Status</label>
          <select name="status" id="pay_status" class="admin-form-control admin-form-select">
            <option value="pending">Pending</option>
            <option value="paid">Paid</option>
            <option value="refunded">Refunded</option>
            <option value="failed">Failed</option>
          </select>
          <p style="font-size:0.78rem;color:var(--text-muted-custom);margin-top:8px;">
            Setting status to <strong>Paid</strong> will also confirm the related booking.
          </p>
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
function openPayModal(id, status) {
  document.getElementById('pay_id').value     = id;
  document.getElementById('pay_status').value = status;
  new bootstrap.Modal(document.getElementById('payModal')).show();
}
</script>
<?php include __DIR__ . '/includes/layout_foot.php'; ?>
