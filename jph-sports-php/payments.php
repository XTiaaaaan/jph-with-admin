<?php
// ============================================================
//  payments.php  –  Payment checkout + DB booking save
// ============================================================
require_once 'includes/db.php';
require_once 'includes/auth.php';

$page_title   = 'Payments – JPH Sports Complex';
$current_page = 'payments';

// ---- AJAX: Confirm payment → write booking + payment to DB ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_confirm'])) {
    header('Content-Type: application/json');

    $user    = current_user();
    $userId  = $user ? (int)$user['id'] : null;

    // Collect booking data (passed from JS via POST)
    $court      = trim($_POST['court']       ?? '');
    $courtId    = trim($_POST['court_id']    ?? '');
    $sport      = trim($_POST['sport']       ?? '');
    $isoDate    = trim($_POST['iso_date']    ?? date('Y-m-d'));
    $timeSlot   = trim($_POST['time_slot']   ?? '');
    $hourIdx    = (int)($_POST['hour_idx']   ?? 0);
    $basePrice  = (float)($_POST['base_price'] ?? 0);
    $eqFee      = 100.00;
    $vat        = round(($basePrice + $eqFee) * 0.12, 2);
    $discCode   = strtoupper(trim($_POST['discount_code'] ?? ''));
    $discAmt    = 0.00;
    if ($discCode === 'STUDENT10') $discAmt = round(($basePrice + $eqFee + $vat) * 0.10, 2);
    if ($discCode === 'JPH2026')   $discAmt = 50.00;
    $total      = $basePrice + $eqFee + $vat - $discAmt;

    $method     = trim($_POST['payment_method'] ?? 'gcash');
    $email      = trim($_POST['receipt_email']  ?? '');

    // Handle proof of payment upload
    $proofFilename = null;
    if (isset($_FILES['proof']) && $_FILES['proof']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['image/jpeg','image/png','image/gif','application/pdf'];
        if (in_array($_FILES['proof']['type'], $allowed) && $_FILES['proof']['size'] <= 5*1024*1024) {
            $ext = pathinfo($_FILES['proof']['name'], PATHINFO_EXTENSION);
            $fn  = 'proof_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            move_uploaded_file($_FILES['proof']['tmp_name'], __DIR__ . '/uploads/proofs/' . $fn);
            $proofFilename = $fn;
        }
    }

    // Guest bookings: still save but with null user_id workaround
    // (For guests we just return success without a DB write)
    if (!$userId) {
        $refNo = 'JPH-GUEST-' . strtoupper(bin2hex(random_bytes(4)));
        echo json_encode(['success' => true, 'ref' => $refNo, 'guest' => true]);
        exit;
    }

    // Insert booking
    $bStmt = db()->prepare(
        "INSERT INTO bookings (user_id, court_name, sport, booking_date, time_slot,
         base_price, equipment_fee, vat_amount, discount_code, discount_amt, total_amount, status)
         VALUES (?,?,?,?,?, ?,?,?,?,?,?,'confirmed')"
    );
    $bStmt->bind_param('issssdddsdd',
        $userId, $court, $sport, $isoDate, $timeSlot,
        $basePrice, $eqFee, $vat, $discCode, $discAmt, $total
    );

    if (!$bStmt->execute()) {
        echo json_encode(['success' => false, 'error' => 'Booking save failed.']);
        $bStmt->close(); exit;
    }
    $bookingId = $bStmt->insert_id;
    $bStmt->close();

    // Mark schedule slot as occupied
    $sStmt = db()->prepare(
        "INSERT INTO schedules (court_id, court_name, sport, slot_date, time_slot, hour_index, is_occupied, booking_id)
         VALUES (?,?,?,?,?,?,1,?)"
    );
    $sStmt->bind_param('sssssii', $courtId, $court, $sport, $isoDate, $timeSlot, $hourIdx, $bookingId);
    $sStmt->execute();
    $sStmt->close();

    // Generate reference number
    $refNo = 'JPH-' . date('Ymd') . '-' . str_pad($bookingId, 4, '0', STR_PAD_LEFT);

    // Insert payment record
    $validMethods = ['gcash','paymaya','paypal','bank'];
    $method = in_array($method, $validMethods) ? $method : 'gcash';
    $pStmt = db()->prepare(
        "INSERT INTO payments (booking_id, user_id, payment_method, amount, receipt_email,
         proof_filename, discount_code, discount_amount, status, reference_no, paid_at)
         VALUES (?,?,?,?,?, ?,?,?,'paid',?,NOW())"
    );
    $pStmt->bind_param('iisdssdss',
        $bookingId, $userId, $method, $total, $email,
        $proofFilename, $discCode, $discAmt, $refNo
    );
    $pStmt->execute();
    $pStmt->close();

    echo json_encode(['success' => true, 'ref' => $refNo, 'booking_id' => $bookingId]);
    exit;
}

// ---- AJAX: Cancel booking ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_cancel'])) {
    header('Content-Type: application/json');
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $user = current_user();
    if (!$user || !$bookingId) {
        echo json_encode(['success' => false]); exit;
    }
    $stmt = db()->prepare("UPDATE bookings SET status='cancelled' WHERE id=? AND user_id=?");
    $stmt->bind_param('ii', $bookingId, $user['id']);
    $stmt->execute();
    $ok = $stmt->affected_rows > 0;
    $stmt->close();
    // Also update payment
    $p = db()->prepare("UPDATE payments SET status='refunded' WHERE booking_id=?");
    $p->bind_param('i', $bookingId);
    $p->execute(); $p->close();
    echo json_encode(['success' => $ok]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include 'includes/head.php'; ?></head>
<body>

<?php include 'includes/navbar.php'; ?>

<!-- PAGE -->
<div class="payments-section pb-5">
  <div class="container">
    <h1 class="fw-bold text-center mb-4" style="font-size:1.8rem;">Payment Checkout</h1>

    <div class="row g-4 justify-content-center">
      <div class="col-12 col-lg-7">

        <!-- BOOKING SUMMARY -->
        <div class="payment-card">
          <h6>Booking Summary</h6>
          <div class="price-row"><span class="text-muted">Court</span><span class="fw-semibold" id="pCourt">Basketball &amp; Volleyball Court #1</span></div>
          <div class="price-row"><span class="text-muted">Date</span><span class="fw-semibold" id="pDate">—</span></div>
          <div class="price-row" style="border:none"><span class="text-muted">Time</span><span class="fw-semibold" id="pTime">9:00 AM – 10:00 AM</span></div>
        </div>

        <!-- PAYMENT METHOD -->
        <div class="payment-card" id="method">
          <h6>Payment Method</h6>
          <p class="text-muted small mb-3">Choose how you want to pay</p>
          <div class="method-option active" data-method="gcash">
            <img src="assets/images/gcash-logo.png" alt="GCash" class="payment-logo-img"> GCash
          </div>
          <div class="method-option" data-method="paymaya">
            <img src="assets/images/paymaya-logo.png" alt="PayMaya" class="payment-logo-img"> PayMaya
          </div>
          <div class="method-option" data-method="paypal">
            <img src="assets/images/paypal-logo.png" alt="PayPal" class="payment-logo-img"> PayPal
          </div>
          <div class="method-option" data-method="bank">
            <img src="assets/images/card.png" alt="Bank Transfer" class="payment-logo-img"> Bank Transfer
          </div>

          <!-- QR + PROOF PANEL -->
          <div id="qrPanel" class="show">
            <div class="qr-wrapper">
              <div class="qr-method-badge" id="qrMethodBadge">
                <i class="bi bi-qr-code me-1"></i>
                <span id="qrMethodName">GCash</span>
              </div>
              <img src="assets/images/qr.jpg" alt="Payment QR Code" class="qr-img" id="qrImage">
              <p class="qr-instruction">
                Open your <strong id="qrAppName">GCash app</strong>, tap <strong>Scan QR</strong>,<br>
                and scan the code above to send the exact amount.
              </p>
            </div>
            <!-- PROOF OF PAYMENT -->
            <div class="proof-upload-area">
              <span class="proof-upload-label">
                <i class="bi bi-upload text-yellow me-1"></i> Upload Proof of Payment
                <span class="text-danger">*</span>
              </span>
              <div class="proof-dropzone" id="proofDropzone">
                <input type="file" id="proofFileInput" name="proof" accept="image/*,.pdf" title="Upload proof of payment">
                <i class="bi bi-cloud-arrow-up dz-icon"></i>
                <div class="dz-text">
                  Drag &amp; drop your screenshot here, or <span>browse file</span>
                </div>
                <div class="text-muted mt-1" style="font-size:0.75rem;">Accepted: JPG, PNG, PDF &bull; Max 5MB</div>
              </div>
              <div class="proof-file-name" id="proofFileName">
                <i class="bi bi-check-circle-fill text-success"></i>
                <span id="proofFileNameText"></span>
                <button type="button" id="removeProof" style="background:none;border:none;color:#aaa;font-size:0.85rem;cursor:pointer;padding:0 4px;" title="Remove file">&times;</button>
              </div>
              <div class="proof-preview-wrap" id="proofPreview">
                <img id="proofPreviewImg" src="" alt="Proof preview">
              </div>
            </div>
          </div>
        </div>

        <!-- DISCOUNT CODE -->
        <div class="payment-card" id="discount">
          <h6>Discount Code</h6>
          <div class="d-flex gap-2 mt-2">
            <input type="text" class="form-control" id="discountInput" placeholder="Enter discount code (STUDENT10 or JPH2026)">
            <button class="btn btn-yellow px-4 fw-bold" id="applyDiscount">Apply</button>
          </div>
          <div class="text-success small mt-2 d-none" id="discountMsg"></div>
          <div class="text-danger small mt-2 d-none" id="discountErr"></div>
        </div>

        <!-- E-RECIPIENT -->
        <div class="payment-card" id="erecipient">
          <h6>E-Receipt Recipient</h6>
          <p class="text-muted small mb-2">Enter the email address where you'd like to receive your receipt</p>
          <input type="email" class="form-control" id="erecipientEmail" placeholder="email@example.com"
                 value="<?= htmlspecialchars(current_user()['email'] ?? '') ?>">
        </div>

        <!-- PRICE BREAKDOWN -->
        <div class="payment-card" id="breakdown">
          <h6>Price Breakdown</h6>
          <div class="price-row"><span>Base Hourly Rate</span><span id="baseRate">₱250.00</span></div>
          <div class="price-row"><span>Equipment Fees</span><span>₱100.00</span></div>
          <div class="price-row"><span>VAT (12%)</span><span id="vatAmt">₱42.00</span></div>
          <div class="price-row" id="discountRow" style="display:none;">
            <span class="text-success">Discount</span>
            <span class="text-success" id="discountAmtDisplay">-₱0.00</span>
          </div>
          <div class="price-total-row"><span>Total Amount:</span><span id="totalAmt">₱392.00</span></div>
        </div>

        <!-- CANCELLATION STATUS -->
        <div class="payment-card" id="cancellation">
          <h6>Cancellation Status</h6>
          <div class="cancellation-box">
            <div>Your booking is: <span class="status-active" id="bookingStatusText">Active</span></div>
            <div class="text-muted small mt-1">Free cancellation up to 24 hours before your booking time</div>
            <button class="btn btn-sm mt-2" style="background:var(--red);color:#fff;font-weight:600;" id="cancelBookingBtn">Cancel Booking</button>
          </div>
        </div>

        <!-- CONFIRM PAYMENT -->
        <button class="confirm-btn mt-1" id="confirmPayBtn">
          Confirm Payment – <span id="confirmTotal">₱392.00</span>
        </button>

      </div>
    </div>
  </div>
</div>

<!-- SUCCESS OVERLAY -->
<div class="success-overlay" id="successOverlay">
  <div class="success-box">
    <div class="success-icon mb-3"><i class="bi bi-check-circle-fill"></i></div>
    <h4 class="fw-bold mb-1">Booking Confirmed!</h4>
    <p class="text-muted small mb-1">Your court has been reserved. A receipt will be sent to your email.</p>
    <p class="small mb-3"><strong>Reference No:</strong> <span id="refNoDisplay" class="text-yellow fw-bold">—</span></p>
    <a href="account.php" class="btn btn-yellow px-4 py-2 me-2">View Bookings</a>
    <a href="index.php" class="btn btn-outline-secondary px-4 py-2">Home</a>
  </div>
</div>

<!-- QR FULL-VIEW MODAL -->
<div class="qr-modal-overlay" id="qrModalOverlay">
  <div class="qr-modal-inner" id="qrModalInner">
    <img id="qrModalImg" src="assets/images/qr.jpg" alt="QR Code Full View">
    <div class="qr-modal-label">Scan with your <span id="qrModalAppName">GCash</span> app</div>
    <span class="qr-zoom-hint" id="qrModalClose">Tap anywhere to close &times;</span>
  </div>
</div>

<footer class="jph-footer py-3 text-center">
  <div class="container small">&copy; 2026 JPH Sports Complex. Educational purposes only.</div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
<script>
// ---- Booking data from sessionStorage ----
const booking = JSON.parse(sessionStorage.getItem('jph_booking') || '{}');
let appliedDiscount = 0;
let appliedDiscountCode = '';
let basePrice = 250, eqFee = 100, vatAmt = 0, totalAmt = 0;

if (booking.court) {
  document.getElementById('pCourt').textContent = booking.court;
  document.getElementById('pDate').textContent  = booking.date || '—';
  document.getElementById('pTime').textContent  = booking.time;
  basePrice = booking.price || 250;
  vatAmt    = Math.round((basePrice + eqFee) * 0.12);
  totalAmt  = basePrice + eqFee + vatAmt;
  refreshBreakdown();
}

function refreshBreakdown() {
  document.getElementById('baseRate').textContent    = `₱${basePrice}.00`;
  document.getElementById('vatAmt').textContent      = `₱${vatAmt}.00`;
  document.getElementById('totalAmt').textContent    = `₱${totalAmt - appliedDiscount}.00`;
  document.getElementById('confirmTotal').textContent= `₱${totalAmt - appliedDiscount}.00`;
}

// ---- QR method config ----
const METHOD_CONFIG = {
  gcash:   { name:'GCash',         app:'GCash app' },
  paymaya: { name:'PayMaya',       app:'PayMaya app' },
  paypal:  { name:'PayPal',        app:'PayPal app' },
  bank:    { name:'Bank Transfer', app:'Banking' },
};
let activeMethod = 'gcash';
let proofUploaded = false;
let proofFile = null;

function updateQrPanel(method) {
  const cfg = METHOD_CONFIG[method];
  document.getElementById('qrMethodName').textContent = cfg.name;
  document.getElementById('qrAppName').textContent    = cfg.app;
  document.getElementById('qrPanel').classList.add('show');
  resetProof();
}

// QR modal
const qrModalOverlay = document.getElementById('qrModalOverlay');
document.getElementById('qrImage').addEventListener('click', () => {
  document.getElementById('qrModalAppName').textContent = METHOD_CONFIG[activeMethod].name;
  qrModalOverlay.classList.add('show');
});
qrModalOverlay.addEventListener('click', (e) => {
  if (e.target === qrModalOverlay || e.target.id === 'qrModalClose')
    qrModalOverlay.classList.remove('show');
});
document.addEventListener('keydown', e => { if(e.key==='Escape') qrModalOverlay.classList.remove('show'); });

// Method selection
document.querySelectorAll('.method-option').forEach(opt => {
  opt.addEventListener('click', () => {
    document.querySelectorAll('.method-option').forEach(o => o.classList.remove('active'));
    opt.classList.add('active');
    activeMethod = opt.dataset.method;
    updateQrPanel(activeMethod);
  });
});
updateQrPanel('gcash');

// Proof upload
const proofInput      = document.getElementById('proofFileInput');
const proofDropzone   = document.getElementById('proofDropzone');
const proofFileName   = document.getElementById('proofFileName');
const proofFileNameTx = document.getElementById('proofFileNameText');
const proofPreview    = document.getElementById('proofPreview');
const proofPreviewImg = document.getElementById('proofPreviewImg');

proofInput.addEventListener('change', handleProofFile);

function handleProofFile() {
  const file = proofInput.files[0];
  if (!file) return;
  if (file.size > 5*1024*1024) { alert('File too large. Max 5MB.'); proofInput.value=''; return; }
  proofFile = file;
  proofFileNameTx.textContent = file.name;
  proofFileName.classList.add('show');
  proofDropzone.classList.add('has-file');
  proofUploaded = true;
  if (file.type.startsWith('image/')) {
    const reader = new FileReader();
    reader.onload = e => { proofPreviewImg.src = e.target.result; proofPreview.classList.add('show'); };
    reader.readAsDataURL(file);
  } else {
    proofPreview.classList.remove('show');
  }
}

function resetProof() {
  proofInput.value=''; proofFileName.classList.remove('show');
  proofDropzone.classList.remove('has-file'); proofPreview.classList.remove('show');
  proofPreviewImg.src=''; proofUploaded=false; proofFile=null;
}

document.getElementById('removeProof').addEventListener('click', e => { e.stopPropagation(); resetProof(); });

proofDropzone.addEventListener('dragover',  e => { e.preventDefault(); proofDropzone.style.background='rgba(237,185,0,0.07)'; });
proofDropzone.addEventListener('dragleave', () => { proofDropzone.style.background=''; });
proofDropzone.addEventListener('drop', e => {
  e.preventDefault(); proofDropzone.style.background='';
  if (e.dataTransfer.files.length) { proofInput.files = e.dataTransfer.files; handleProofFile(); }
});

// Discount
document.getElementById('applyDiscount').addEventListener('click', () => {
  const code = document.getElementById('discountInput').value.trim().toUpperCase();
  const msg  = document.getElementById('discountMsg');
  const err  = document.getElementById('discountErr');
  msg.classList.add('d-none'); err.classList.add('d-none');

  if (code === 'STUDENT10') {
    appliedDiscount     = Math.round(totalAmt * 0.10);
    appliedDiscountCode = code;
    msg.textContent = `Discount applied: 10% off! (-₱${appliedDiscount}.00)`;
    msg.classList.remove('d-none');
    document.getElementById('discountRow').style.display='';
    document.getElementById('discountAmtDisplay').textContent=`-₱${appliedDiscount}.00`;
  } else if (code === 'JPH2026') {
    appliedDiscount     = 50;
    appliedDiscountCode = code;
    msg.textContent = 'Discount applied: ₱50 off!';
    msg.classList.remove('d-none');
    document.getElementById('discountRow').style.display='';
    document.getElementById('discountAmtDisplay').textContent='-₱50.00';
  } else {
    appliedDiscount=0; appliedDiscountCode='';
    err.textContent='Invalid code. Try STUDENT10 or JPH2026.';
    err.classList.remove('d-none');
    document.getElementById('discountRow').style.display='none';
  }
  refreshBreakdown();
});

// Cancel booking (before payment confirmed)
let savedBookingId = null;
document.getElementById('cancelBookingBtn').addEventListener('click', () => {
  if (!confirm('Are you sure you want to cancel this booking?')) return;
  document.getElementById('bookingStatusText').textContent='Cancelled';
  document.getElementById('bookingStatusText').className='status-cancelled';
  document.getElementById('cancelBookingBtn').disabled=true;
  document.getElementById('confirmPayBtn').disabled=true;

  // If we already saved a booking ID, cancel it in DB
  if (savedBookingId) {
    fetch('payments.php', {
      method:'POST',
      body: new URLSearchParams({ ajax_cancel:'1', booking_id: savedBookingId })
    });
  }
});

// Confirm payment → POST to PHP
document.getElementById('confirmPayBtn').addEventListener('click', async () => {
  const email = document.getElementById('erecipientEmail').value.trim();
  if (!email) { alert('Please enter an e-receipt email address.'); return; }
  if (!proofUploaded) {
    alert('Please upload your proof of payment before confirming.');
    document.getElementById('proofDropzone').scrollIntoView({behavior:'smooth',block:'center'});
    return;
  }

  const btn = document.getElementById('confirmPayBtn');
  btn.disabled = true;
  btn.textContent = 'Processing…';

  const fd = new FormData();
  fd.append('ajax_confirm',   '1');
  fd.append('court',          booking.court   || '');
  fd.append('court_id',       booking.courtId || '');
  fd.append('sport',          booking.sport   || '');
  fd.append('iso_date',       booking.isoDate || '');
  fd.append('time_slot',      booking.time    || '');
  fd.append('hour_idx',       booking.hourIdx || 0);
  fd.append('base_price',     basePrice);
  fd.append('payment_method', activeMethod);
  fd.append('receipt_email',  email);
  fd.append('discount_code',  appliedDiscountCode);
  if (proofFile) fd.append('proof', proofFile);

  try {
    const res  = await fetch('payments.php', { method:'POST', body: fd });
    const data = await res.json();
    if (data.success) {
      savedBookingId = data.booking_id || null;
      document.getElementById('refNoDisplay').textContent = data.ref || '—';
      document.getElementById('successOverlay').classList.add('show');
      sessionStorage.removeItem('jph_booking');
    } else {
      alert('Payment failed: ' + (data.error || 'Unknown error'));
      btn.disabled=false;
      btn.textContent='Confirm Payment';
    }
  } catch(e) {
    alert('Network error. Please try again.');
    btn.disabled=false;
    btn.textContent='Confirm Payment';
  }
});
</script>
</body>
</html>
