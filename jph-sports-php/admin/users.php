<?php
$page_title = 'User Management';
$active_nav = 'users';
require_once __DIR__ . '/includes/admin_auth.php';
require_admin();
$db = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'verify_student') {
        $id  = (int)$_POST['id'];
        $val = (int)$_POST['verified'];
        $db->query("UPDATE users SET student_verified=$val WHERE id=$id");
        $_SESSION['admin_flash'] = ['type'=>'success','msg'=>'Student verification updated.'];

    } elseif ($action === 'toggle_email_verified') {
        // Toggle email_verified status (Admin & Superadmin can do this)
        $id  = (int)$_POST['id'];
        $val = (int)$_POST['email_verified'];
        $stmt = $db->prepare("UPDATE users SET email_verified = ? WHERE id = ?");
        $stmt->bind_param('ii', $val, $id);
        $stmt->execute();
        $stmt->close();
        $label = $val ? 'Account marked as verified.' : 'Account marked as not valid.';
        $_SESSION['admin_flash'] = ['type'=>'success','msg'=> $label];

    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $stmt = $db->prepare("DELETE FROM users WHERE id=?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $_SESSION['admin_flash'] = ['type'=>'success','msg'=>'User deleted.'];

    } elseif ($action === 'edit') {
        $id         = (int)$_POST['id'];
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name  = trim($_POST['last_name']  ?? '');
        $email      = trim($_POST['email']      ?? '');
        $phone      = trim($_POST['phone']      ?? '');
        $stmt = $db->prepare("UPDATE users SET first_name=?, last_name=?, email=?, phone=? WHERE id=?");
        $stmt->bind_param('ssssi', $first_name, $last_name, $email, $phone, $id);
        if ($stmt->execute()) { $_SESSION['admin_flash'] = ['type'=>'success','msg'=>'User updated.']; }
        else { $_SESSION['admin_flash'] = ['type'=>'error','msg'=>$db->error]; }
        $stmt->close();
    }

    header('Location: users.php');
    exit;
}

// Filters
$f_student       = $_GET['student'] ?? '';
$f_email_verified = $_GET['email_verified'] ?? '';
$where  = '1=1';
$params = []; $types = '';
if ($f_student !== '') { $where .= ' AND is_student=?'; $params[] = (int)$f_student; $types .= 'i'; }
if ($f_email_verified !== '') { $where .= ' AND email_verified=?'; $params[] = (int)$f_email_verified; $types .= 'i'; }

$stmt = $db->prepare("
  SELECT u.*,
    (SELECT COUNT(*) FROM bookings b WHERE b.user_id = u.id) AS booking_count,
    (SELECT COUNT(*) FROM bookings b WHERE b.user_id = u.id AND b.status='completed') AS completed_count,
    (SELECT MAX(b.created_at) FROM bookings b WHERE b.user_id = u.id) AS last_booking
  FROM users u
  WHERE $where
  ORDER BY u.created_at DESC
");
if ($types) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$users = $stmt->get_result();
$stmt->close();

include __DIR__ . '/includes/layout_head.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
  <div>
    <h5 class="fw-700 mb-0">User Management</h5>
    <div class="text-muted-custom" style="font-size:0.82rem;">View registered users, email verification status, and student verification</div>
  </div>
</div>

<!-- Filters -->
<div class="admin-card mb-4">
  <div class="admin-card-body py-3">
    <form method="GET" class="filter-bar">
      <div class="search-input-wrap">
        <i class="bi bi-search"></i>
        <input type="text" class="admin-form-control" placeholder="Search by name, email, phone..."
               data-search-target="#usersTable">
      </div>
      <select name="student" class="admin-form-control admin-form-select" style="max-width:160px;">
        <option value="">All Users</option>
        <option value="1" <?= $f_student==='1'?'selected':'' ?>>Students Only</option>
        <option value="0" <?= $f_student==='0'?'selected':'' ?>>Non-Students</option>
      </select>
      <select name="email_verified" class="admin-form-control admin-form-select" style="max-width:180px;">
        <option value="">All Statuses</option>
        <option value="1" <?= $f_email_verified==='1'?'selected':'' ?>>Email Verified</option>
        <option value="0" <?= $f_email_verified==='0'?'selected':'' ?>>Not Verified</option>
      </select>
      <button type="submit" class="btn-admin-primary"><i class="bi bi-funnel"></i> Filter</button>
      <a href="users.php" class="btn-admin-outline">Clear</a>
    </form>
  </div>
</div>

<div class="admin-card">
  <div class="table-wrapper" data-paginate="#usersPaging" data-per-page="12">
    <table class="admin-table" id="usersTable">
      <thead>
        <tr>
          <th>#</th>
          <th>User</th>
          <th>Contact</th>
          <th>Email Status</th>
          <th>Student</th>
          <th>Bookings</th>
          <th>Last Booking</th>
          <th>Joined</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $users->fetch_assoc()): ?>
        <tr>
          <td style="color:var(--text-muted-custom);font-size:0.78rem;"><?= $row['id'] ?></td>
          <td>
            <div class="d-flex align-items-center gap-2">
              <div class="user-avatar"><?= strtoupper(substr($row['first_name'],0,1)) ?></div>
              <div>
                <div style="font-weight:600;font-size:0.85rem;"><?= htmlspecialchars($row['first_name'].' '.$row['last_name']) ?></div>
                <div style="font-size:0.72rem;color:var(--text-muted-custom);"><?= htmlspecialchars($row['email']) ?></div>
              </div>
            </div>
          </td>
          <td style="font-size:0.83rem;"><?= $row['phone'] ? htmlspecialchars($row['phone']) : '<span style="color:var(--text-muted-custom);">—</span>' ?></td>

          <!-- Email Verified Column with toggle -->
          <td>
            <div class="d-flex align-items-center gap-1 flex-wrap">
              <?php if ($row['email_verified']): ?>
                <span class="badge-status badge-confirmed">
                  <i class="bi bi-patch-check-fill"></i> Verified
                </span>
              <?php else: ?>
                <span class="badge-status badge-cancelled">
                  <i class="bi bi-x-circle"></i> Not Valid
                </span>
              <?php endif; ?>
              <!-- Toggle button — both admin & superadmin can use this -->
              <form method="POST" style="display:inline;" title="<?= $row['email_verified'] ? 'Mark as Not Valid' : 'Mark as Verified' ?>">
                <input type="hidden" name="action" value="toggle_email_verified">
                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                <input type="hidden" name="email_verified" value="<?= $row['email_verified'] ? 0 : 1 ?>">
                <button type="submit" class="btn-icon btn-icon-toggle" style="width:26px;height:26px;font-size:0.75rem;"
                        title="<?= $row['email_verified'] ? 'Revoke verification' : 'Mark as verified' ?>">
                  <i class="bi bi-arrow-left-right"></i>
                </button>
              </form>
            </div>
          </td>

          <td>
            <?php if ($row['is_student']): ?>
              <div class="d-flex align-items-center gap-1 flex-wrap">
                <span class="badge-status <?= $row['student_verified'] ? 'badge-confirmed' : 'badge-pending' ?>">
                  <?= $row['student_verified'] ? 'Verified' : 'Unverified' ?>
                </span>
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="action" value="verify_student">
                  <input type="hidden" name="id" value="<?= $row['id'] ?>">
                  <input type="hidden" name="verified" value="<?= $row['student_verified'] ? 0 : 1 ?>">
                  <button type="submit" class="btn-icon btn-icon-toggle" style="width:26px;height:26px;font-size:0.75rem;" title="Toggle verification">
                    <i class="bi bi-arrow-left-right"></i>
                  </button>
                </form>
              </div>
              <?php if ($row['school_name']): ?>
              <div style="font-size:0.7rem;color:var(--text-muted-custom);margin-top:2px;"><?= htmlspecialchars($row['school_name']) ?></div>
              <?php endif; ?>
            <?php else: ?>
              <span style="color:var(--text-muted-custom);font-size:0.8rem;">No</span>
            <?php endif; ?>
          </td>
          <td>
            <div style="font-weight:700;font-size:0.9rem;"><?= $row['booking_count'] ?></div>
            <div style="font-size:0.72rem;color:var(--text-muted-custom);"><?= $row['completed_count'] ?> completed</div>
          </td>
          <td style="font-size:0.82rem;">
            <?= $row['last_booking'] ? date('M d, Y', strtotime($row['last_booking'])) : '<span style="color:var(--text-muted-custom);">Never</span>' ?>
          </td>
          <td style="font-size:0.82rem;"><?= date('M d, Y', strtotime($row['created_at'])) ?></td>
          <td>
            <div class="d-flex gap-1">
              <a href="bookings.php?user_id=<?= $row['id'] ?>" class="btn-icon btn-icon-view" title="View bookings">
                <i class="bi bi-eye"></i>
              </a>
              <button class="btn-icon btn-icon-edit" onclick="openEditUser(<?= htmlspecialchars(json_encode($row)) ?>)" title="Edit user">
                <i class="bi bi-pencil"></i>
              </button>
              <form method="POST" style="display:inline;">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                <button type="submit" class="btn-icon btn-icon-delete" data-confirm-delete title="Delete user">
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
    <div class="paging-btns" id="usersPaging"></div>
  </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade admin-modal" id="editUserModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-person-gear me-2"></i>Edit User</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" id="edit_user_id">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-6">
              <label class="admin-form-label">First Name</label>
              <input type="text" name="first_name" id="edit_user_fname" class="admin-form-control" required>
            </div>
            <div class="col-6">
              <label class="admin-form-label">Last Name</label>
              <input type="text" name="last_name" id="edit_user_lname" class="admin-form-control" required>
            </div>
            <div class="col-12">
              <label class="admin-form-label">Email</label>
              <input type="email" name="email" id="edit_user_email" class="admin-form-control" required>
            </div>
            <div class="col-12">
              <label class="admin-form-label">Phone</label>
              <input type="text" name="phone" id="edit_user_phone" class="admin-form-control">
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
function openEditUser(u) {
  document.getElementById('edit_user_id').value    = u.id;
  document.getElementById('edit_user_fname').value = u.first_name;
  document.getElementById('edit_user_lname').value = u.last_name;
  document.getElementById('edit_user_email').value = u.email;
  document.getElementById('edit_user_phone').value = u.phone || '';
  new bootstrap.Modal(document.getElementById('editUserModal')).show();
}
</script>
<?php include __DIR__ . '/includes/layout_foot.php'; ?>
