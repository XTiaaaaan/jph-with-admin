<?php
// ============================================================
//  receipt.php  –  Booking receipt / confirmation page
// ============================================================
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_login('login.php?redirect=account.php');

$page_title   = 'Receipt – JPH Sports Complex';
$current_page = '';

$user      = current_user();
$bookingId = (int)($_GET['booking_id'] ?? 0);

// Load booking + payment
$booking = null; $payment = null;
if ($bookingId) {
    $st = db()->prepare(
        "SELECT b.*, p.payment_method, p.reference_no, p.status AS pay_status, p.paid_at, p.receipt_email
         FROM bookings b
         LEFT JOIN payments p ON p.booking_id = b.id
         WHERE b.id=? AND b.user_id=? LIMIT 1"
    );
    $st->bind_param('ii', $bookingId, $user['id']);
    $st->execute();
    $booking = $st->get_result()->fetch_assoc();
    $st->close();
}

if (!$booking) {
    header('Location: account.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include 'includes/head.php'; ?></head>
<body>
<?php include 'includes/navbar.php'; ?>

<div class="container py-5" style="margin-top:70px; max-width:600px;">

  <div class="text-center mb-4">
    <img src="assets/images/logo.png" alt="JPH Logo" height="60" class="mb-2">
    <h4 class="fw-bold">JPH Sports Complex</h4>
    <p class="text-muted small">Official Booking Receipt</p>
  </div>

  <div class="payment-card">
    <div class="text-center mb-3">
      <?php if ($booking['status'] === 'cancelled'): ?>
      <span class="badge bg-danger fs-6 px-4 py-2">CANCELLED</span>
      <?php else: ?>
      <span class="badge bg-success fs-6 px-4 py-2">CONFIRMED</span>
      <?php endif; ?>
    </div>

    <h6 class="fw-bold border-bottom pb-2 mb-3">Booking Details</h6>
    <div class="price-row"><span class="text-muted">Reference No</span><span class="fw-bold text-yellow"><?= htmlspecialchars($booking['reference_no'] ?? '—') ?></span></div>
    <div class="price-row"><span class="text-muted">Court</span><span class="fw-semibold"><?= htmlspecialchars($booking['court_name']) ?></span></div>
    <div class="price-row"><span class="text-muted">Sport</span><span><?= htmlspecialchars(ucfirst($booking['sport'])) ?></span></div>
    <div class="price-row"><span class="text-muted">Date</span><span><?= date('l, F j, Y', strtotime($booking['booking_date'])) ?></span></div>
    <div class="price-row"><span class="text-muted">Time</span><span><?= htmlspecialchars($booking['time_slot']) ?></span></div>

    <h6 class="fw-bold border-bottom pb-2 mb-3 mt-4">Payment Details</h6>
    <div class="price-row"><span class="text-muted">Method</span><span><?= htmlspecialchars(ucfirst($booking['payment_method'] ?? '—')) ?></span></div>
    <div class="price-row"><span class="text-muted">Base Rate</span><span>₱<?= number_format($booking['base_price'], 2) ?></span></div>
    <div class="price-row"><span class="text-muted">Equipment Fee</span><span>₱<?= number_format($booking['equipment_fee'], 2) ?></span></div>
    <div class="price-row"><span class="text-muted">VAT (12%)</span><span>₱<?= number_format($booking['vat_amount'], 2) ?></span></div>
    <?php if ($booking['discount_amt'] > 0): ?>
    <div class="price-row"><span class="text-success">Discount (<?= htmlspecialchars($booking['discount_code']) ?>)</span><span class="text-success">-₱<?= number_format($booking['discount_amt'], 2) ?></span></div>
    <?php endif; ?>
    <div class="price-total-row"><span>Total Paid</span><span>₱<?= number_format($booking['total_amount'], 2) ?></span></div>

    <?php if ($booking['paid_at']): ?>
    <div class="text-muted small text-center mt-3">
      Paid on <?= date('F j, Y \a\t g:i A', strtotime($booking['paid_at'])) ?>
    </div>
    <?php endif; ?>
  </div>

  <div class="text-center mt-4">
    <button onclick="window.print()" class="btn btn-yellow px-5 me-2">
      <i class="bi bi-printer me-1"></i> Print Receipt
    </button>
    <a href="account.php" class="btn btn-outline-secondary px-4">Back to Account</a>
  </div>

  <p class="text-center text-muted small mt-4 fst-italic">
    Disclaimer: This website is for educational purposes only and is not a real service.
  </p>
</div>

<?php include 'includes/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
