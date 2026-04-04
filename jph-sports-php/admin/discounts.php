<?php
$page_title = 'Discount Codes';
$active_nav = 'discounts';
require_once __DIR__ . '/includes/admin_auth.php';
require_admin();
$db = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $code         = strtoupper(trim($_POST['code'] ?? ''));
        $disc_type    = $_POST['discount_type'] ?? 'percentage';
        $disc_value   = (float)($_POST['discount_value'] ?? 0);
        $min_amount   = (float)($_POST['min_amount'] ?? 0);
        $max_uses      = (int)($_POST['max_uses'] ?? 0);
        $expires_at    = $_POST['expires_at'] ?: null;
        $is_active     = (int)($_POST['is_active'] ?? 1);
        $description   = trim($_POST['description'] ?? '');

        $stmt = $db->prepare("INSERT INTO discount_codes (code, discount_type, discount_value, min_order_amount, max_uses, expires_at, is_active, description) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->bind_param('ssddisis', $code, $disc_type, $disc_value, $min_amount, $max_uses, $expires_at, $is_active, $description);
        if ($stmt->execute()) { $_SESSION['admin_flash'] = ['type'=>'success','msg'=>'Discount code created!']; }
        else { $_SESSION['admin_flash'] = ['type'=>'error','msg'=>'Error: '.$db->error]; }
        $stmt->close();

    } elseif ($action === 'edit') {
        $id           = (int)$_POST['id'];
        $disc_type    = $_POST['discount_type'] ?? 'percentage';
        $disc_value   = (float)($_POST['discount_value'] ?? 0);
        $min_amount   = (float)($_POST['min_amount'] ?? 0);
        $max_uses      = (int)($_POST['max_uses'] ?? 0);
        $expires_at    = $_POST['expires_at'] ?: null;
        $is_active     = (int)($_POST['is_active'] ?? 1);
        $description   = trim($_POST['description'] ?? '');

        $stmt = $db->prepare("UPDATE discount_codes SET discount_type=?, discount_value=?, min_order_amount=?, max_uses=?, expires_at=?, is_active=?, description=? WHERE id=?");
        $stmt->bind_param('sddisisi', $disc_type, $disc_value, $min_amount, $max_uses, $expires_at, $is_active, $description, $id);
        if ($stmt->execute()) { $_SESSION['admin_flash'] = ['type'=>'success','msg'=>'Code updated.']; }
        else { $_SESSION['admin_flash'] = ['type'=>'error','msg'=>$db->error]; }
        $stmt->close();

    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $db->prepare("DELETE FROM discount_codes WHERE id=?")->execute([$id]);
        $_SESSION['admin_flash'] = ['type'=>'success','msg'=>'Code deleted.'];

    } elseif ($action === 'toggle') {
        $id  = (int)$_POST['id'];
        $val = (int)$_POST['is_active'];
        $db->query("UPDATE discount_codes SET is_active=$val WHERE id=$id");
        $_SESSION['admin_flash'] = ['type'=>'success','msg'=>'Status updated.'];
    }

    header('Location: discounts.php');
    exit;
}

$codes = $db->query("SELECT * FROM discount_codes ORDER BY created_at DESC");

include __DIR__ . '/includes/layout_head.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
  <div>
    <h5 class="fw-700 mb-0">Discount Codes</h5>
    <div class="text-muted-custom" style="font-size:0.82rem;">Manage promotional and discount codes</div>
  </div>
  <button class="btn-admin-primary" data-bs-toggle="modal" data-bs-target="#addDiscModal">
    <i class="bi bi-plus-lg"></i> Create Code
  </button>
</div>

<!-- Search -->
<div class="admin-card mb-4">
  <div class="admin-card-body py-3">
    <div class="filter-bar">
      <div class="search-input-wrap">
        <i class="bi bi-search"></i>
        <input type="text" class="admin-form-control" placeholder="Search codes..."
               data-search-target="#discTable">
      </div>
    </div>
  </div>
</div>

<div class="admin-card">
  <div class="table-wrapper" data-paginate="#discPaging" data-per-page="10">
    <table class="admin-table" id="discTable">
      <thead>
        <tr>
          <th>Code</th>
          <th>Type</th>
          <th>Value</th>
          <th>Min Order</th>
          <th>Uses</th>
          <th>Expires</th>
          <th>Description</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $codes->fetch_assoc()): ?>
        <tr>
          <td><span class="disc-code"><?= htmlspecialchars($row['code']) ?></span></td>
          <td style="text-transform:capitalize;font-size:0.83rem;"><?= htmlspecialchars($row['discount_type']) ?></td>
          <td style="font-weight:700;font-size:0.88rem;">
            <?php if ($row['discount_type'] === 'percentage'): ?>
              <?= $row['discount_value'] ?>%
            <?php else: ?>
              ₱<?= number_format($row['discount_value'],2) ?>
            <?php endif; ?>
          </td>
          <td style="font-size:0.83rem;">
            <?= $row['min_order_amount'] > 0 ? '₱'.number_format($row['min_order_amount'],2) : '—' ?>
          </td>
          <td style="font-size:0.83rem;">
            <?= $row['used_count'] ?><?= $row['max_uses'] > 0 ? ' / '.$row['max_uses'] : '' ?>
          </td>
          <td style="font-size:0.82rem;">
            <?php if ($row['expires_at']): ?>
            <?php $exp = strtotime($row['expires_at']); ?>
            <span style="color:<?= $exp < time() ? 'var(--red)' : 'inherit' ?>">
              <?= date('M d, Y', $exp) ?>
            </span>
            <?php else: echo '<span style="color:var(--text-muted-custom);">Never</span>'; endif; ?>
          </td>
          <td style="font-size:0.8rem;max-width:160px;"><?= htmlspecialchars($row['description'] ?? '') ?></td>
          <td>
            <span class="badge-status badge-<?= $row['is_active'] ? 'active' : 'inactive' ?>">
              <?= $row['is_active'] ? 'Active' : 'Inactive' ?>
            </span>
          </td>
          <td>
            <div class="d-flex gap-1">
              <form method="POST" style="display:inline;">
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                <input type="hidden" name="is_active" value="<?= $row['is_active'] ? 0 : 1 ?>">
                <button type="submit" class="btn-icon btn-icon-toggle" title="Toggle">
                  <i class="bi bi-power"></i>
                </button>
              </form>
              <button class="btn-icon btn-icon-edit" onclick="openEditDisc(<?= htmlspecialchars(json_encode($row)) ?>)">
                <i class="bi bi-pencil"></i>
              </button>
              <form method="POST" style="display:inline;">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                <button type="submit" class="btn-icon btn-icon-delete" data-confirm-delete>
                  <i class="bi bi-trash3"></i>
                </button>
              </form>
            </div>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
  <div class="admin-pagination">
    <span class="paging-info"></span>
    <div class="paging-btns" id="discPaging"></div>
  </div>
</div>

<!-- Add Discount Modal -->
<div class="modal fade admin-modal" id="addDiscModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-tag me-2"></i>Create Discount Code</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="admin-form-label">Code <span class="text-danger">*</span></label>
              <div class="d-flex gap-2">
                <input type="text" name="code" id="add_code" class="admin-form-control" placeholder="e.g. SUMMER25" required style="text-transform:uppercase;">
                <button type="button" class="btn-admin-outline" onclick="generateCode()" style="white-space:nowrap;">Generate</button>
              </div>
            </div>
            <div class="col-md-3">
              <label class="admin-form-label">Discount Type <span class="text-danger">*</span></label>
              <select name="discount_type" class="admin-form-control admin-form-select" required>
                <option value="percentage">Percentage (%)</option>
                <option value="fixed">Fixed Amount (₱)</option>
              </select>
            </div>
            <div class="col-md-3">
              <label class="admin-form-label">Value <span class="text-danger">*</span></label>
              <input type="number" name="discount_value" class="admin-form-control" step="0.01" min="0" required placeholder="e.g. 20">
            </div>
            <div class="col-md-4">
              <label class="admin-form-label">Min Order Amount (₱)</label>
              <input type="number" name="min_amount" class="admin-form-control" step="0.01" min="0" value="0" placeholder="0 = no minimum">
            </div>
            <div class="col-md-4">
              <label class="admin-form-label">Max Uses (0 = unlimited)</label>
              <input type="number" name="max_uses" class="admin-form-control" min="0" value="0">
            </div>
            <div class="col-md-4">
              <label class="admin-form-label">Expiration Date</label>
              <input type="date" name="expires_at" class="admin-form-control">
            </div>
            <div class="col-md-8">
              <label class="admin-form-label">Description</label>
              <input type="text" name="description" class="admin-form-control" placeholder="Optional note about this code">
            </div>
            <div class="col-md-4">
              <label class="admin-form-label">Status</label>
              <select name="is_active" class="admin-form-control admin-form-select">
                <option value="1">Active</option>
                <option value="0">Inactive</option>
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-admin-outline" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-admin-primary"><i class="bi bi-plus-lg"></i> Create Code</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Discount Modal -->
<div class="modal fade admin-modal" id="editDiscModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit Discount Code</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" id="edit_disc_id">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="admin-form-label">Code</label>
              <input type="text" id="edit_disc_code_display" class="admin-form-control" disabled style="background:var(--admin-bg);">
            </div>
            <div class="col-md-4">
              <label class="admin-form-label">Discount Type</label>
              <select name="discount_type" id="edit_disc_type" class="admin-form-control admin-form-select">
                <option value="percentage">Percentage (%)</option>
                <option value="fixed">Fixed Amount (₱)</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="admin-form-label">Value</label>
              <input type="number" name="discount_value" id="edit_disc_val" class="admin-form-control" step="0.01" min="0" required>
            </div>
            <div class="col-md-4">
              <label class="admin-form-label">Min Order Amount</label>
              <input type="number" name="min_amount" id="edit_disc_min" class="admin-form-control" step="0.01" min="0">
            </div>
            <div class="col-md-4">
              <label class="admin-form-label">Max Uses (0 = unlimited)</label>
              <input type="number" name="max_uses" id="edit_disc_maxuses" class="admin-form-control" min="0">
            </div>
            <div class="col-md-4">
              <label class="admin-form-label">Expiration Date</label>
              <input type="date" name="expires_at" id="edit_disc_exp" class="admin-form-control">
            </div>
            <div class="col-md-4">
              <label class="admin-form-label">Status</label>
              <select name="is_active" id="edit_disc_active" class="admin-form-control admin-form-select">
                <option value="1">Active</option>
                <option value="0">Inactive</option>
              </select>
            </div>
            <div class="col-12">
              <label class="admin-form-label">Description</label>
              <input type="text" name="description" id="edit_disc_desc" class="admin-form-control">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-admin-outline" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-admin-primary"><i class="bi bi-check-lg"></i> Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function generateCode() {
  const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
  let code = '';
  for (let i = 0; i < 8; i++) code += chars[Math.floor(Math.random() * chars.length)];
  document.getElementById('add_code').value = code;
}

function openEditDisc(d) {
  document.getElementById('edit_disc_id').value           = d.id;
  document.getElementById('edit_disc_code_display').value = d.code;
  document.getElementById('edit_disc_type').value         = d.discount_type;
  document.getElementById('edit_disc_val').value          = d.discount_value;
  document.getElementById('edit_disc_min').value          = d.min_order_amount;
  document.getElementById('edit_disc_maxuses').value      = d.max_uses;
  document.getElementById('edit_disc_exp').value          = d.expires_at ? d.expires_at.split(' ')[0] : '';
  document.getElementById('edit_disc_active').value       = d.is_active;
  document.getElementById('edit_disc_desc').value         = d.description || '';
  new bootstrap.Modal(document.getElementById('editDiscModal')).show();
}

if (new URLSearchParams(location.search).get('action') === 'add') {
  new bootstrap.Modal(document.getElementById('addDiscModal')).show();
}
</script>
<?php include __DIR__ . '/includes/layout_foot.php'; ?>
