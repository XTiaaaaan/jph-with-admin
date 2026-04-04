<?php // admin/includes/layout_foot.php ?>
</main><!-- /#adminMain -->

<!-- Image Preview Modal -->
<div class="modal fade admin-modal" id="imgPreviewModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-image me-2"></i>Proof of Payment</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body text-center p-3">
        <img id="previewImg" src="" alt="Proof" style="max-width:100%;max-height:70vh;border-radius:10px;object-fit:contain;">
        <p id="previewCaption" class="mt-2 mb-0 text-muted" style="font-size:0.82rem;"></p>
      </div>
    </div>
  </div>
</div>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Admin JS -->
<script src="<?= $asset_prefix ?? '' ?>assets/js/admin.js"></script>
</body>
</html>
