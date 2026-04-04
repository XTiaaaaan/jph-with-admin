<?php
$page_title = 'Admin Accounts';
$active_nav = 'admins';
require_once __DIR__ . '/includes/admin_auth.php';
require_admin();
$db         = db();
$_me        = current_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        require_super_admin();
        $username  = trim($_POST['username']  ?? '');
        $full_name = trim($_POST['full_name'] ?? '');
        $email     = trim($_POST['email']     ?? '');
        $password  = $_POST['password']       ?? '';
        $role      = in_array($_POST['role'], ['admin','super_admin']) ? $_POST['role'] : 'admin';
        $is_active = (int)($_POST['is_active'] ?? 1);

        if ($username === '' || $password === '') {
            $_SESSION['admin_flash'] = ['type'=>'error','msg'=>'Username and password are required.'];
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $db->prepare("INSERT INTO admins (username, full_name, email, password_hash, role, is_active) VALUES (?,?,?,?,?,?)");
            $stmt->bind_param('sssssi', $username, $full_name, $email, $hash, $role, $is_active);
            if ($stmt->execute()) { $_SESSION['admin_flash'] = ['type'=>'success','msg'=>'Admin account created.']; }
            else { $_SESSION['admin_flash'] = ['type'=>'error','msg'=>'Error: '.$db->error.' (username may be taken)']; }
            $stmt->close();
        }

    } elseif ($action === 'edit') {
        $id        = (int)$_POST['id'];
        $full_name = trim($_POST['full_name'] ?? '');
        $email     = trim($_POST['email']     ?? '');
        $role      = in_array($_POST['role'], ['admin','super_admin']) ? $_POST['role'] : 'admin';
        $is_active = (int)($_POST['is_active'] ?? 1);
        $new_pw    = $_POST['new_password']   ?? '';

        if ($new_pw !== '') {
            $hash = password_hash($new_pw, PASSWORD_BCRYPT);
            $stmt = $db->prepare("UPDATE admins SET full_name=?, email=?, role=?, is_active=?, password_hash=? WHERE id=?");
            $stmt->bind_param('sssisi', $full_name, $email, $role, $is_active, $hash, $id);
        } else {
            $stmt = $db->prepare("UPDATE admins SET full_name=?, email=?, role=?, is_active=? WHERE id=?");
            $stmt->bind_param('sssii', $full_name, $email, $role, $is_active, $id);
        }
        if ($stmt->execute()) { $_SESSION['admin_flash'] = ['type'=>'success','msg'=>'Admin updated.']; }
        else { $_SESSION['admin_flash'] = ['type'=>'error','msg'=>$db->error]; }
        $stmt->close();

    } elseif ($action === 'delete') {
        require_super_admin();
        $id = (int)$_POST['id'];
        if ($id === (int)$_me['id']) {
            $_SESSION['admin_flash'] = ['type'=>'error','msg'=>'You cannot delete your own account.'];
        } else {
            $db->prepare("DELETE FROM admins WHERE id=?")->execute([$id]);
            $_SESSION['admin_flash'] = ['type'=>'success','msg'=>'Admin deleted.'];
        }
    }

    header('Location: admins.php');
    exit;
}

$admins = $db->query("SELECT * FROM admins ORDER BY role DESC, created_at ASC");
include __DIR__ . '/includes/layout_head.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
  <div>
    <h5 class="fw-700 mb-0">Admin Accounts</h5>
    <div class="text-muted-custom" style="font-size:0.82rem;">Manage admin users and their roles</div>
  </div>
  <?php if ($_me['role'] === 'super_admin'): ?>
  <button class="btn-admin-primary" data-bs-toggle="modal" data-bs-target="#addAdminModal">
    <i class="bi bi-person-plus"></i> Add Admin
  </button>
  <?php endif; ?>
</div>

<?php if ($_me['role'] !== 'super_admin'): ?>
<div class="admin-alert info mb-4">
  <i class="bi bi-info-circle-fill"></i>
  Only Super Admins can add or delete admin accounts. You may edit your own profile details.
</div>
<?php endif; ?>

<!-- Search -->
<div class="admin-card mb-4">
  <div class="admin-card-body py-3">
    <div class="search-input-wrap" style="max-width:400px;">
      <i class="bi bi-search"></i>
      <input type="text" class="admin-form-control" placeholder="Search admins..."
             data-search-target="#adminsTable">
    </div>
  </div>
</div>

<div class="admin-card">
  <div class="table-wrapper" data-paginate="#adminsPaging" data-per-page="10">
    <table class="admin-table" id="adminsTable">
      <thead>
        <tr>
          <th>#</th>
          <th>Admin</th>
          <th>Username</th>
          <th>Email</th>
          <th>Role</th>
          <th>Last Login</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $admins->fetch_assoc()): ?>
        <tr>
          <td style="color:var(--text-muted-custom);font-size:0.78rem;"><?= $row['id'] ?></td>
          <td>
            <div class="d-flex align-items-center gap-2">
              <div class="user-avatar" style="background:<?= $row['role']==='super_admin' ? 'var(--yellow)' : 'var(--dark)' ?>;color:<?= $row['role']==='super_admin' ? 'var(--dark)' : '#fff' ?>">
                <?= admin_avatar_initials($row['full_name']) ?>
              </div>
              <div>
                <div style="font-weight:600;font-size:0.85rem;">
                  <?= htmlspecialchars($row['full_name']) ?>
                  <?php if ($row['id'] == $_me['id']): ?>
                  <span style="font-size:0.65rem;background:rgba(237,185,0,0.15);color:#b38b00;padding:1px 7px;border-radius:10px;margin-left:4px;">You</span>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </td>
          <td><code style="font-size:0.82rem;background:var(--admin-bg);padding:2px 8px;border-radius:4px;"><?= htmlspecialchars($row['username']) ?></code></td>
          <td style="font-size:0.83rem;"><?= htmlspecialchars($row['email'] ?? '—') ?></td>
          <td>
            <span class="badge-status <?= $row['role']==='super_admin' ? 'badge-super' : 'badge-basic' ?>">
              <?= $row['role'] === 'super_admin' ? '<i class="bi bi-shield-fill me-1"></i>Super Admin' : 'Admin' ?>
            </span>
          </td>
          <td style="font-size:0.82rem;">
            <?= $row['last_login'] ? date('M d, Y g:i A', strtotime($row['last_login'])) : '<span style="color:var(--text-muted-custom);">Never</span>' ?>
          </td>
          <td>
            <span class="badge-status <?= $row['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
              <?= $row['is_active'] ? 'Active' : 'Inactive' ?>
            </span>
          </td>
          <td>
            <div class="d-flex gap-1">
              <?php if ($_me['role'] === 'super_admin' || $row['id'] == $_me['id']): ?>
              <button class="btn-icon btn-icon-edit" onclick="openEditAdmin(<?= htmlspecialchars(json_encode($row)) ?>)" title="Edit">
                <i class="bi bi-pencil"></i>
              </button>
              <?php endif; ?>
              <?php if ($_me['role'] === 'super_admin' && $row['id'] != $_me['id']): ?>
              <form method="POST" style="display:inline;">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                <button type="submit" class="btn-icon btn-icon-delete" data-confirm-delete title="Delete">
                  <i class="bi bi-trash3"></i>
                </button>
              </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
  <div class="admin-pagination">
    <span class="paging-info"></span>
    <div class="paging-btns" id="adminsPaging"></div>
  </div>
</div>

<!-- Add Admin Modal (Super Admin only) -->
<?php if ($_me['role'] === 'super_admin'): ?>
<div class="modal fade admin-modal" id="addAdminModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-person-plus me-2"></i>Add Admin Account</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="admin-form-label">Full Name</label>
              <input type="text" name="full_name" class="admin-form-control" placeholder="e.g. Juan dela Cruz" required>
            </div>
            <div class="col-md-6">
              <label class="admin-form-label">Username <span class="text-danger">*</span></label>
              <input type="text" name="username" class="admin-form-control" placeholder="e.g. admin_juan" required>
            </div>
            <div class="col-md-6">
              <label class="admin-form-label">Email</label>
              <input type="email" name="email" class="admin-form-control" placeholder="admin@jph.com">
            </div>
            <div class="col-md-6">
              <label class="admin-form-label">Password <span class="text-danger">*</span></label>
              <div class="pw-wrap position-relative">
                <input type="password" name="password" id="add_admin_pw" class="admin-form-control" required>
                <button type="button" class="pw-toggle position-absolute" style="right:0;top:0;height:100%;width:40px;background:none;border:none;color:#888;cursor:pointer;" data-pw-toggle="add_admin_pw">
                  <i class="bi bi-eye"></i>
                </button>
              </div>
            </div>
            <div class="col-md-6">
              <label class="admin-form-label">Role</label>
              <select name="role" class="admin-form-control admin-form-select">
                <option value="admin">Admin</option>
                <option value="super_admin">Super Admin</option>
              </select>
            </div>
            <div class="col-12">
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
          <button type="submit" class="btn-admin-primary"><i class="bi bi-person-plus"></i> Create Admin</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Edit Admin Modal -->
<div class="modal fade admin-modal" id="editAdminModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit Admin</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" id="edit_adm_id">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="admin-form-label">Full Name</label>
              <input type="text" name="full_name" id="edit_adm_fname" class="admin-form-control" required>
            </div>
            <div class="col-12">
              <label class="admin-form-label">Email</label>
              <input type="email" name="email" id="edit_adm_email" class="admin-form-control">
            </div>
            <?php if ($_me['role'] === 'super_admin'): ?>
            <div class="col-md-6">
              <label class="admin-form-label">Role</label>
              <select name="role" id="edit_adm_role" class="admin-form-control admin-form-select">
                <option value="admin">Admin</option>
                <option value="super_admin">Super Admin</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="admin-form-label">Status</label>
              <select name="is_active" id="edit_adm_active" class="admin-form-control admin-form-select">
                <option value="1">Active</option>
                <option value="0">Inactive</option>
              </select>
            </div>
            <?php else: ?>
            <input type="hidden" name="role" id="edit_adm_role">
            <input type="hidden" name="is_active" id="edit_adm_active">
            <?php endif; ?>
            <div class="col-12">
              <label class="admin-form-label">New Password <span style="color:var(--text-muted-custom);font-weight:400;">(leave blank to keep current)</span></label>
              <div class="position-relative">
                <input type="password" name="new_password" id="edit_adm_pw" class="admin-form-control">
                <button type="button" class="position-absolute" style="right:0;top:0;height:100%;width:40px;background:none;border:none;color:#888;cursor:pointer;" data-pw-toggle="edit_adm_pw">
                  <i class="bi bi-eye"></i>
                </button>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-admin-outline" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-admin-primary"><i class="bi bi-check-lg"></i> Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openEditAdmin(a) {
  document.getElementById('edit_adm_id').value    = a.id;
  document.getElementById('edit_adm_fname').value = a.full_name;
  document.getElementById('edit_adm_email').value = a.email || '';
  document.getElementById('edit_adm_role').value  = a.role;
  document.getElementById('edit_adm_active').value = a.is_active;
  document.getElementById('edit_adm_pw').value    = '';
  new bootstrap.Modal(document.getElementById('editAdminModal')).show();
}

if (new URLSearchParams(location.search).get('action') === 'add') {
  const m = document.getElementById('addAdminModal');
  if (m) new bootstrap.Modal(m).show();
}
</script>
<?php include __DIR__ . '/includes/layout_foot.php'; ?>
