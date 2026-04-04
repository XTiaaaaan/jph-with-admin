/* JPH Admin Panel – admin.js */

document.addEventListener('DOMContentLoaded', function () {

  // ── Sidebar toggle ──
  const toggleBtn = document.getElementById('sidebarToggle');
  const sidebar   = document.getElementById('adminSidebar');
  const overlay   = document.getElementById('sidebarOverlay');
  const body      = document.body;

  function isMobile() { return window.innerWidth < 992; }

  if (toggleBtn) {
    toggleBtn.addEventListener('click', function () {
      if (isMobile()) {
        sidebar.classList.toggle('mobile-open');
        overlay.classList.toggle('show');
      } else {
        body.classList.toggle('sidebar-collapsed');
        localStorage.setItem('adminSidebarCollapsed', body.classList.contains('sidebar-collapsed'));
      }
    });
  }

  if (overlay) {
    overlay.addEventListener('click', function () {
      sidebar.classList.remove('mobile-open');
      overlay.classList.remove('show');
    });
  }

  // Restore sidebar state on desktop
  if (!isMobile() && localStorage.getItem('adminSidebarCollapsed') === 'true') {
    body.classList.add('sidebar-collapsed');
  }

  // ── Auto-dismiss alerts ──
  document.querySelectorAll('.admin-alert[data-dismiss]').forEach(function (el) {
    setTimeout(function () { el.style.display = 'none'; }, 4000);
  });

  // ── Search filter for tables ──
  document.querySelectorAll('[data-search-target]').forEach(function (input) {
    input.addEventListener('input', function () {
      const target = document.querySelector(this.dataset.searchTarget);
      if (!target) return;
      const q = this.value.toLowerCase();
      target.querySelectorAll('tbody tr').forEach(function (row) {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
      });
    });
  });

  // ── Client-side pagination ──
  document.querySelectorAll('[data-paginate]').forEach(function (tableWrap) {
    const tbody    = tableWrap.querySelector('tbody');
    if (!tbody) return;
    const perPage  = parseInt(tableWrap.dataset.perPage || 10);
    const paginEl  = document.querySelector(tableWrap.dataset.paginate);
    if (!paginEl) return;

    function renderPage(page) {
      const rows = Array.from(tbody.querySelectorAll('tr'));
      const visibleRows = rows.filter(r => r.style.display !== 'none');
      const totalPages = Math.max(1, Math.ceil(visibleRows.length / perPage));
      page = Math.min(page, totalPages);

      rows.forEach(r => r.setAttribute('data-paged', 'hidden'));
      visibleRows.forEach(function (r, i) {
        const startIdx = (page - 1) * perPage;
        r.setAttribute('data-paged', (i >= startIdx && i < startIdx + perPage) ? 'visible' : 'hidden');
      });
      tbody.querySelectorAll('[data-paged="hidden"]').forEach(r => r.style.display = 'none');
      tbody.querySelectorAll('[data-paged="visible"]').forEach(r => r.style.display = '');

      // Update pagination control
      paginEl.innerHTML = '';
      const infoEl = paginEl.closest('.admin-pagination')?.querySelector('.paging-info');
      if (infoEl) {
        const start = visibleRows.length ? (page - 1) * perPage + 1 : 0;
        const end   = Math.min(page * perPage, visibleRows.length);
        infoEl.textContent = `Showing ${start}–${end} of ${visibleRows.length}`;
      }

      // Prev
      const prev = document.createElement('button');
      prev.className = 'paging-btn';
      prev.innerHTML = '<i class="bi bi-chevron-left"></i>';
      prev.disabled = page === 1;
      prev.addEventListener('click', () => renderPage(page - 1));
      paginEl.appendChild(prev);

      // Page numbers
      for (let p = 1; p <= totalPages; p++) {
        if (totalPages > 7 && Math.abs(p - page) > 2 && p !== 1 && p !== totalPages) {
          if (p === 2 || p === totalPages - 1) {
            const dots = document.createElement('button');
            dots.className = 'paging-btn'; dots.textContent = '…'; dots.disabled = true;
            paginEl.appendChild(dots);
          }
          continue;
        }
        const btn = document.createElement('button');
        btn.className = 'paging-btn' + (p === page ? ' active' : '');
        btn.textContent = p;
        btn.addEventListener('click', (function(pp){ return () => renderPage(pp); })(p));
        paginEl.appendChild(btn);
      }

      // Next
      const next = document.createElement('button');
      next.className = 'paging-btn';
      next.innerHTML = '<i class="bi bi-chevron-right"></i>';
      next.disabled = page === totalPages;
      next.addEventListener('click', () => renderPage(page + 1));
      paginEl.appendChild(next);
    }

    renderPage(1);

    // Re-render on search
    const searchInput = document.querySelector(`[data-search-target]`);
    if (searchInput) {
      searchInput.addEventListener('input', () => setTimeout(() => renderPage(1), 50));
    }
  });

  // ── Confirm delete ──
  document.querySelectorAll('[data-confirm-delete]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      if (!confirm('Are you sure you want to delete this? This action cannot be undone.')) {
        e.preventDefault();
      }
    });
  });

  // ── Toggle password visibility ──
  document.querySelectorAll('[data-pw-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const target = document.getElementById(this.dataset.pwToggle);
      if (!target) return;
      const isText = target.type === 'text';
      target.type = isText ? 'password' : 'text';
      this.innerHTML = isText ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
    });
  });

  // ── Image preview modal ──
  window.previewImage = function(src, caption) {
    const modal = document.getElementById('imgPreviewModal');
    if (!modal) return;
    modal.querySelector('#previewImg').src = src;
    modal.querySelector('#previewCaption').textContent = caption || '';
    new bootstrap.Modal(modal).show();
  };

});
