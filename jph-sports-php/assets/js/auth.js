// JPH Sports Complex - auth.js (PHP session version)
// Authentication is handled server-side via PHP sessions.
// This file handles only UI effects (navbar scroll, etc.)

document.addEventListener('DOMContentLoaded', () => {
  // Navbar scroll effect
  const nav = document.getElementById('mainNav');
  if (nav) {
    window.addEventListener('scroll', () => {
      if (window.scrollY > 40) nav.classList.add('scrolled');
      else nav.classList.remove('scrolled');
    });
  }

  // Logout link (fallback for any page still using id="logoutBtn")
  const logoutBtn = document.getElementById('logoutBtn');
  if (logoutBtn && logoutBtn.getAttribute('href') === '#') {
    logoutBtn.addEventListener('click', (e) => {
      e.preventDefault();
      window.location.href = 'logout.php';
    });
  }
});
