<?php
// faq.php - converted from faq.html
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
$page_title   = 'FAQ – JPH Sports Complex';
$current_page = 'faq';
include 'includes/head.php';
?>
</head>
<body>

<!-- NAVBAR -->
<?php include 'includes/navbar.php'; ?>

<!-- HERO -->
<div class="faq-hero text-white">
  <div class="container position-relative z-1">
    <span class="section-tag">Help Center</span>
    <h1 class="fw-bold text-yellow mt-1 mb-2">Frequently Asked Questions</h1>
    <p class="mb-0 small" style="color: rgba(255,255,255,0.65); max-width:500px;">Find quick answers to common questions about booking, payments, cancellations, and more.</p>
  </div>
</div>

<!-- MAIN CONTENT -->
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-12 col-lg-9">

      <!-- SEARCH -->
      <div class="faq-search-wrap">
        <i class="bi bi-search"></i>
        <input type="text" class="faq-search-input" id="faqSearch" placeholder="Search questions, e.g. "cancel booking"…">
      </div>

      <!-- CATEGORY FILTERS -->
      <div class="faq-category-tabs" id="faqCatTabs">
        <button class="faq-cat-btn active" data-cat="all"><i class="bi bi-grid-3x3-gap-fill"></i> All</button>
        <button class="faq-cat-btn" data-cat="booking"><i class="bi bi-calendar-check"></i> Booking</button>
        <button class="faq-cat-btn" data-cat="payments"><i class="bi bi-credit-card"></i> Payments</button>
        <button class="faq-cat-btn" data-cat="cancellation"><i class="bi bi-x-circle"></i> Cancellations</button>
        <button class="faq-cat-btn" data-cat="account"><i class="bi bi-person-circle"></i> Account</button>
        <button class="faq-cat-btn" data-cat="venue"><i class="bi bi-geo-alt"></i> Venue & Courts</button>
      </div>

      <!-- FAQ ITEMS -->
      <div id="faqList">

        <!-- ===== BOOKING ===== -->
        <div class="faq-group-title" data-group="booking">
          <i class="bi bi-calendar-check text-yellow"></i> Booking
        </div>

        <div class="faq-item" data-cat="booking">
          <div class="faq-question">
            <span class="faq-question-text">How do I book a court?</span>
            <i class="bi bi-chevron-down faq-chevron"></i>
          </div>
          <div class="faq-answer">
            Head to the <a href="schedules.php">Schedules</a> page, select your preferred date using the date navigator, filter by sport, then click any open slot. Your booking summary will appear on the right — click <strong>Proceed to Payment</strong> to confirm.
          </div>
        </div>

        <div class="faq-item" data-cat="booking">
          <div class="faq-question">
            <span class="faq-question-text">How far in advance can I book a court?</span>
            <i class="bi bi-chevron-down faq-chevron"></i>
          </div>
          <div class="faq-answer">
            You can book courts up to 7 days in advance. Use the date navigator arrows on the Schedules page to browse upcoming days and check availability.
          </div>
        </div>

        <div class="faq-item" data-cat="booking">
          <div class="faq-question">
            <span class="faq-question-text">Can I book multiple time slots in one session?</span>
            <i class="bi bi-chevron-down faq-chevron"></i>
          </div>
          <div class="faq-answer">
            Currently, each booking covers one hourly time slot per transaction. If you need back-to-back hours, simply complete the first booking and then book the next slot separately. Both will appear in your <a href="account.php#upcoming">Upcoming Sessions</a>.
          </div>
        </div>

        <div class="faq-item" data-cat="booking">
          <div class="faq-question">
            <span class="faq-question-text">Do I need an account to book?</span>
            <i class="bi bi-chevron-down faq-chevron"></i>
          </div>
          <div class="faq-answer">
            Yes. You need to be logged in to complete a booking. If you don't have an account yet, <a href="register.php">register for free</a> — it only takes a minute.
          </div>
        </div>

        <div class="faq-item" data-cat="booking">
          <div class="faq-question">
            <span class="faq-question-text">What sports and courts are available?</span>
            <i class="bi bi-chevron-down faq-chevron"></i>
          </div>
          <div class="faq-answer">
            JPH Sports Complex has 8 courts available for booking:
            <ul>
              <li>Basketball Court 1 &amp; 2 — ₱200/hour</li>
              <li>Volleyball Court 1 &amp; 2 — ₱200/hour</li>
              <li>Tennis Court 1 &amp; 2 — ₱300/hour</li>
              <li>Badminton Court 1 &amp; 2 — ₱300/hour</li>
            </ul>
            Check real-time availability on the <a href="schedules.php">Schedules</a> page or the live status on the <a href="index.php#facility-status">Home</a> page.
          </div>
        </div>

        <div class="faq-item" data-cat="booking">
          <div class="faq-question">
            <span class="faq-question-text">What are the operating hours?</span>
            <i class="bi bi-chevron-down faq-chevron"></i>
          </div>
          <div class="faq-answer">
            Courts are available for booking from <strong>6:00 AM to 10:00 PM</strong>, seven days a week. Last bookable slot starts at 9:00 PM.
          </div>
        </div>

        <!-- ===== PAYMENTS ===== -->
        <div class="faq-group-title" data-group="payments">
          <i class="bi bi-credit-card text-yellow"></i> Payments
        </div>

        <div class="faq-item" data-cat="payments">
          <div class="faq-question">
            <span class="faq-question-text">What payment methods are accepted?</span>
            <i class="bi bi-chevron-down faq-chevron"></i>
          </div>
          <div class="faq-answer">
            We accept the following payment methods:
            <ul>
              <li>GCash</li>
              <li>PayMaya</li>
              <li>Bank Transfer</li>
              <li>PayPal</li>
            </ul>
            Select your preferred method on the <a href="payments.php">Payments</a> page during checkout.
          </div>
        </div>

        <div class="faq-item" data-cat="payments">
          <div class="faq-question">
            <span class="faq-question-text">Do you offer student discounts?</span>
            <i class="bi bi-chevron-down faq-chevron"></i>
          </div>
          <div class="faq-answer">
            Yes! Verified students enjoy discounted rates. Upload your valid school ID in the <a href="account.php#student">Student Verification</a> section of your account. Once approved, discounts will automatically apply at checkout.
          </div>
        </div>

        <div class="faq-item" data-cat="payments">
          <div class="faq-question">
            <span class="faq-question-text">How do I apply a discount code?</span>
            <i class="bi bi-chevron-down faq-chevron"></i>
          </div>
          <div class="faq-answer">
            On the <a href="payments.php#discount">Payments</a> page, look for the <strong>Discount Code</strong> field. Enter your promo code and click Apply — your total will update automatically if the code is valid.
          </div>
        </div>

        <div class="faq-item" data-cat="payments">
          <div class="faq-question">
            <span class="faq-question-text">Will I receive a receipt after payment?</span>
            <i class="bi bi-chevron-down faq-chevron"></i>
          </div>
          <div class="faq-answer">
            Yes. An e-receipt is sent to your registered email address after every successful payment. You can also access your booking history under <a href="account.php#past">Past Activity Log</a> in your account.
          </div>
        </div>

        <div class="faq-item" data-cat="payments">
          <div class="faq-question">
            <span class="faq-question-text">Is my payment information secure?</span>
            <i class="bi bi-chevron-down faq-chevron"></i>
          </div>
          <div class="faq-answer">
            Yes. All transactions are processed through secure, encrypted payment gateways. JPH Sports Complex does not store your full card details on our servers.
          </div>
        </div>

        <!-- ===== CANCELLATIONS ===== -->
        <div class="faq-group-title" data-group="cancellation">
          <i class="bi bi-x-circle text-yellow"></i> Cancellations &amp; Refunds
        </div>

        <div class="faq-item" data-cat="cancellation">
          <div class="faq-question">
            <span class="faq-question-text">Can I cancel my booking?</span>
            <i class="bi bi-chevron-down faq-chevron"></i>
          </div>
          <div class="faq-answer">
            Yes. You can cancel a booking at least <strong>2 hours before</strong> the scheduled start time. Go to <a href="account.php#upcoming">Upcoming Sessions</a> in your account and click the Cancel button on the relevant booking.
          </div>
        </div>

        <div class="faq-item" data-cat="cancellation">
          <div class="faq-question">
            <span class="faq-question-text">Will I get a refund if I cancel?</span>
            <i class="bi bi-chevron-down faq-chevron"></i>
          </div>
          <div class="faq-answer">
            Refunds are processed for cancellations made at least 2 hours before the booking time. Refunds are credited back to your original payment method within 3–5 business days. Cancellations made less than 2 hours before are non-refundable.
          </div>
        </div>

        <div class="faq-item" data-cat="cancellation">
          <div class="faq-question">
            <span class="faq-question-text">What happens if the court becomes unavailable after I book?</span>
            <i class="bi bi-chevron-down faq-chevron"></i>
          </div>
          <div class="faq-answer">
            In rare cases of court unavailability (e.g., emergency maintenance), we will notify you via email and issue a full refund. We will also attempt to offer a comparable alternative slot at no extra charge.
          </div>
        </div>

        <div class="faq-item" data-cat="cancellation">
          <div class="faq-question">
            <span class="faq-question-text">How do I check my cancellation status?</span>
            <i class="bi bi-chevron-down faq-chevron"></i>
          </div>
          <div class="faq-answer">
            Visit the <a href="payments.php#cancellation">Payments</a> page and scroll to the Cancellation Status section. You can also view the status badge on your booking card in <a href="account.php#upcoming">Upcoming Sessions</a>.
          </div>
        </div>

        <!-- ===== ACCOUNT ===== -->
        <div class="faq-group-title" data-group="account">
          <i class="bi bi-person-circle text-yellow"></i> Account &amp; Profile
        </div>

        <div class="faq-item" data-cat="account">
          <div class="faq-question">
            <span class="faq-question-text">How do I create an account?</span>
            <i class="bi bi-chevron-down faq-chevron"></i>
          </div>
          <div class="faq-answer">
            Click the <a href="register.php">Register Now</a> link on the login page or the nav bar. Fill in your first name, last name, email, phone number, and create a password. Once registered, you can log in immediately.
          </div>
        </div>

        <div class="faq-item" data-cat="account">
          <div class="faq-question">
            <span class="faq-question-text">I forgot my password. What should I do?</span>
            <i class="bi bi-chevron-down faq-chevron"></i>
          </div>
          <div class="faq-answer">
            On the <a href="login.php">Login</a> page, click <strong>Forgot password?</strong> and enter your registered email address. A password reset link will be sent to your inbox. Check your spam folder if you don't see it within a few minutes.
          </div>
        </div>

        <div class="faq-item" data-cat="account">
          <div class="faq-question">
            <span class="faq-question-text">How do I update my profile information?</span>
            <i class="bi bi-chevron-down faq-chevron"></i>
          </div>
          <div class="faq-answer">
            Log in and navigate to <a href="account.php#profile">Profile Settings</a> in your account. You can update your name, phone number, and email from there. Changes are saved immediately.
          </div>
        </div>

        <div class="faq-item" data-cat="account">
          <div class="faq-question">
            <span class="faq-question-text">How does student verification work?</span>
            <i class="bi bi-chevron-down faq-chevron"></i>
          </div>
          <div class="faq-answer">
            Go to the <a href="account.php#student">Student Verification</a> tab in your account and upload a photo of your valid school ID. Our team reviews submissions within 1–2 business days. Once verified, the student discount rate will be unlocked for all future bookings.
          </div>
        </div>

        <!-- ===== VENUE ===== -->
        <div class="faq-group-title" data-group="venue">
          <i class="bi bi-geo-alt text-yellow"></i> Venue &amp; Courts
        </div>

        <div class="faq-item" data-cat="venue">
          <div class="faq-question">
            <span class="faq-question-text">Where is JPH Sports Complex located?</span>
            <i class="bi bi-chevron-down faq-chevron"></i>
          </div>
          <div class="faq-answer">
            We are located at <strong>160 Peras Street, Cainta, Rizal</strong>. You can also <a href="https://maps.app.goo.gl/1bdFZiewTG7jdw9SA" target="_blank">view us on Google Maps <i class="bi bi-box-arrow-up-right" style="font-size:0.75rem;"></i></a>. For inquiries, call us at <strong>09389382916</strong>.
          </div>
        </div>

        <div class="faq-item" data-cat="venue">
          <div class="faq-question">
            <span class="faq-question-text">Is equipment rental available?</span>
            <i class="bi bi-chevron-down faq-chevron"></i>
          </div>
          <div class="faq-answer">
            Yes! We offer equipment rental for all sports available at the complex. Visit the <a href="venue.php#equipment">Equipment Rental</a> section on the Venue page for a full list of available items and their rental rates.
          </div>
        </div>

        <div class="faq-item" data-cat="venue">
          <div class="faq-question">
            <span class="faq-question-text">Are there amenities available on site?</span>
            <i class="bi bi-chevron-down faq-chevron"></i>
          </div>
          <div class="faq-answer">
            Yes. JPH Sports Complex provides standard amenities including restrooms, changing rooms, free Wi-Fi, a waiting area, and a snack counter. See the full list on the <a href="venue.php#amenities">Amenities</a> section of the Venue page.
          </div>
        </div>

        <div class="faq-item" data-cat="venue">
          <div class="faq-question">
            <span class="faq-question-text">Can I book the venue for events or tournaments?</span>
            <i class="bi bi-chevron-down faq-chevron"></i>
          </div>
          <div class="faq-answer">
            Absolutely. We offer event packages for tournaments, company outings, and group events. Visit the <a href="venue.php#event-booking">Event Booking</a> section on the Venue page for package details, or contact us directly at <strong>09389382916</strong>.
          </div>
        </div>

      </div><!-- /#faqList -->

      <!-- NO RESULTS -->
      <div class="faq-no-results" id="faqNoResults">
        <i class="bi bi-search"></i>
        <div class="fw-semibold text-dark mb-1">No results found</div>
        <div class="small">Try a different keyword or browse by category above.</div>
      </div>

      <!-- STILL NEED HELP CTA -->
      <div class="faq-cta-box">
        <i class="bi bi-headset text-yellow" style="font-size:2rem;"></i>
        <h5 class="mt-2">Still have questions?</h5>
        <p>Our support team is happy to help. Submit a ticket and we'll get back to you within 24–48 hours.</p>
        <a href="account.php#support" class="btn btn-yellow px-5 py-2 fw-bold">Contact Support</a>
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
<script src="assets/js/auth.js"></script>
<script>
// ---- Accordion ----
document.querySelectorAll('.faq-question').forEach(q => {
  q.addEventListener('click', () => {
    const item = q.closest('.faq-item');
    const answer = item.querySelector('.faq-answer');
    const isOpen = item.classList.contains('open');

    // Close all
    document.querySelectorAll('.faq-item.open').forEach(i => {
      i.classList.remove('open');
      i.querySelector('.faq-answer').classList.remove('show');
    });

    // Toggle clicked
    if (!isOpen) {
      item.classList.add('open');
      answer.classList.add('show');
    }
  });
});

// ---- Category filter ----
const catBtns = document.querySelectorAll('.faq-cat-btn');
const groups = document.querySelectorAll('.faq-group-title');

function filterByCategory(cat) {
  const items = document.querySelectorAll('.faq-item');
  items.forEach(item => {
    if (cat === 'all' || item.dataset.cat === cat) {
      item.classList.remove('hidden');
    } else {
      item.classList.add('hidden');
    }
  });
  // Show/hide group titles
  groups.forEach(g => {
    const groupCat = g.dataset.group;
    g.style.display = (cat === 'all' || cat === groupCat) ? '' : 'none';
  });
  checkNoResults();
}

catBtns.forEach(btn => {
  btn.addEventListener('click', () => {
    catBtns.forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('faqSearch').value = '';
    clearHighlights();
    filterByCategory(btn.dataset.cat);
  });
});

// ---- Search ----
function escapeRegex(str) {
  return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

function clearHighlights() {
  document.querySelectorAll('.faq-item').forEach(item => {
    const qText = item.querySelector('.faq-question-text');
    const ans = item.querySelector('.faq-answer');
    qText.innerHTML = qText.textContent;
    ans.innerHTML = ans.textContent;
    // Restore anchor tags — we'll just reload from data-original
  });
  // Simpler: just restore inner text
  document.querySelectorAll('[data-original-q]').forEach(el => {
    el.innerHTML = el.dataset.originalQ;
    delete el.dataset.originalQ;
  });
  document.querySelectorAll('[data-original-a]').forEach(el => {
    el.innerHTML = el.dataset.originalA;
    delete el.dataset.originalA;
  });
}

// Store originals once
document.querySelectorAll('.faq-item').forEach(item => {
  item.querySelector('.faq-question-text').dataset.originalQ = item.querySelector('.faq-question-text').innerHTML;
  item.querySelector('.faq-answer').dataset.originalA = item.querySelector('.faq-answer').innerHTML;
});

function highlight(text, query) {
  if (!query) return text;
  const re = new RegExp(`(${escapeRegex(query)})`, 'gi');
  return text.replace(re, '<mark>$1</mark>');
}

document.getElementById('faqSearch').addEventListener('input', function() {
  const query = this.value.trim().toLowerCase();

  // Reset category filter visually
  catBtns.forEach(b => b.classList.remove('active'));
  document.querySelector('[data-cat="all"]').classList.add('active');
  groups.forEach(g => g.style.display = '');

  if (!query) {
    document.querySelectorAll('.faq-item').forEach(item => {
      item.classList.remove('hidden');
      item.querySelector('.faq-question-text').innerHTML = item.querySelector('.faq-question-text').dataset.originalQ;
      item.querySelector('.faq-answer').innerHTML = item.querySelector('.faq-answer').dataset.originalA;
    });
    checkNoResults();
    return;
  }

  document.querySelectorAll('.faq-item').forEach(item => {
    const qEl = item.querySelector('.faq-question-text');
    const aEl = item.querySelector('.faq-answer');
    const qText = qEl.dataset.originalQ || qEl.textContent;
    const aText = aEl.dataset.originalA || aEl.innerHTML;

    const combined = (qEl.textContent + ' ' + aEl.textContent).toLowerCase();
    if (combined.includes(query)) {
      item.classList.remove('hidden');
      // Highlight in question text only (plain text)
      qEl.innerHTML = highlight(qEl.dataset.originalQ, query);
      // For answer, highlight visible text only (avoid breaking HTML)
    } else {
      item.classList.add('hidden');
    }
  });

  checkNoResults();
});

function checkNoResults() {
  const visible = document.querySelectorAll('.faq-item:not(.hidden)').length;
  document.getElementById('faqNoResults').style.display = visible === 0 ? 'block' : 'none';
}
</script>
</body>
</html>