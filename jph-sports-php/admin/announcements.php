<?php
$page_title = 'Announcements';
$active_nav = 'announcements';
require_once __DIR__ . '/includes/admin_auth.php';
require_admin();
$db = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $title      = trim($_POST['title']      ?? '');
        $body       = trim($_POST['body']       ?? '');
        $badge_type = trim($_POST['badge_type'] ?? 'Important');
        $badge_color= trim($_POST['badge_color']?? 'bg-yellow text-dark');
        $icon       = trim($_POST['icon']       ?? 'bi-megaphone-fill');
        $post_date  = $_POST['post_date']       ?? date('Y-m-d');
        $is_active  = (int)($_POST['is_active'] ?? 1);

        $stmt = $db->prepare("INSERT INTO announcements (title, body, badge_type, badge_color, icon, post_date, is_active) VALUES (?,?,?,?,?,?,?)");
        $stmt->bind_param('ssssssi', $title, $body, $badge_type, $badge_color, $icon, $post_date, $is_active);
        if ($stmt->execute()) { $_SESSION['admin_flash'] = ['type'=>'success','msg'=>'Announcement posted.']; }
        else { $_SESSION['admin_flash'] = ['type'=>'error','msg'=>$db->error]; }
        $stmt->close();

    } elseif ($action === 'edit') {
        $id         = (int)$_POST['id'];
        $title      = trim($_POST['title']      ?? '');
        $body       = trim($_POST['body']       ?? '');
        $badge_type = trim($_POST['badge_type'] ?? '');
        $badge_color= trim($_POST['badge_color']?? '');
        $icon       = trim($_POST['icon']       ?? '');
        $post_date  = $_POST['post_date']       ?? date('Y-m-d');
        $is_active  = (int)($_POST['is_active'] ?? 1);

        $stmt = $db->prepare("UPDATE announcements SET title=?, body=?, badge_type=?, badge_color=?, icon=?, post_date=?, is_active=? WHERE id=?");
        $stmt->bind_param('ssssssii', $title, $body, $badge_type, $badge_color, $icon, $post_date, $is_active, $id);
        if ($stmt->execute()) { $_SESSION['admin_flash'] = ['type'=>'success','msg'=>'Announcement updated.']; }
        else { $_SESSION['admin_flash'] = ['type'=>'error','msg'=>$db->error]; }
        $stmt->close();

    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $db->prepare("DELETE FROM announcements WHERE id=?")->execute([$id]);
        $_SESSION['admin_flash'] = ['type'=>'success','msg'=>'Announcement deleted.'];

    } elseif ($action === 'toggle') {
        $id  = (int)$_POST['id'];
        $val = (int)$_POST['is_active'];
        $db->query("UPDATE announcements SET is_active=$val WHERE id=$id");
        $_SESSION['admin_flash'] = ['type'=>'success','msg'=>'Status updated.'];
    }

    header('Location: announcements.php');
    exit;
}

$announcements = $db->query("SELECT * FROM announcements ORDER BY post_date DESC, id DESC");
include __DIR__ . '/includes/layout_head.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
  <div>
    <h5 class="fw-700 mb-0">Announcements</h5>
    <div class="text-muted-custom" style="font-size:0.82rem;">Manage homepage announcements visible to users</div>
  </div>
  <button class="btn-admin-primary" data-bs-toggle="modal" data-bs-target="#addAnnModal">
    <i class="bi bi-plus-lg"></i> New Announcement
  </button>
</div>

<div class="admin-card mb-4">
  <div class="admin-card-body py-3">
    <div class="search-input-wrap" style="max-width:420px;">
      <i class="bi bi-search"></i>
      <input type="text" class="admin-form-control" placeholder="Search announcements..."
             data-search-target="#annTable">
    </div>
  </div>
</div>

<div class="admin-card">
  <div class="table-wrapper" data-paginate="#annPaging" data-per-page="10">
    <table class="admin-table" id="annTable">
      <thead>
        <tr>
          <th>#</th>
          <th>Title</th>
          <th>Badge</th>
          <th>Post Date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $announcements->fetch_assoc()): ?>
        <tr>
          <td style="color:var(--text-muted-custom);font-size:0.78rem;"><?= $row['id'] ?></td>
          <td>
            <div style="font-weight:600;font-size:0.85rem;"><?= htmlspecialchars($row['title']) ?></div>
            <div style="font-size:0.75rem;color:var(--text-muted-custom);max-width:320px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
              <?= htmlspecialchars($row['body']) ?>
            </div>
          </td>
          <td>
            <span class="badge <?= htmlspecialchars($row['badge_color']) ?>" style="font-size:0.72rem;">
              <i class="<?= htmlspecialchars($row['icon']) ?> me-1"></i><?= htmlspecialchars($row['badge_type']) ?>
            </span>
          </td>
          <td style="font-size:0.83rem;"><?= date('M d, Y', strtotime($row['post_date'])) ?></td>
          <td>
            <span class="badge-status <?= $row['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
              <?= $row['is_active'] ? 'Published' : 'Hidden' ?>
            </span>
          </td>
          <td>
            <div class="d-flex gap-1">
              <form method="POST" style="display:inline;">
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                <input type="hidden" name="is_active" value="<?= $row['is_active'] ? 0 : 1 ?>">
                <button type="submit" class="btn-icon btn-icon-toggle" title="Toggle visibility">
                  <i class="bi bi-eye<?= $row['is_active'] ? '-slash' : '' ?>"></i>
                </button>
              </form>
              <button class="btn-icon btn-icon-edit" onclick="openEditAnn(<?= htmlspecialchars(json_encode($row)) ?>)">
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
    <div class="paging-btns" id="annPaging"></div>
  </div>
</div>

<!-- Add Announcement Modal -->
<div class="modal fade admin-modal" id="addAnnModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-megaphone me-2"></i>New Announcement</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="admin-form-label">Title <span class="text-danger">*</span></label>
              <input type="text" name="title" class="admin-form-control" required placeholder="Announcement title">
            </div>
            <div class="col-12">
              <label class="admin-form-label">Message <span class="text-danger">*</span></label>
              <textarea name="body" class="admin-form-control" rows="4" required placeholder="Announcement message body..."></textarea>
            </div>
            <div class="col-md-4">
              <label class="admin-form-label">Badge Label</label>
              <input type="text" name="badge_type" class="admin-form-control" value="Important" placeholder="e.g. Event, Notice">
            </div>
            <div class="col-md-4">
              <label class="admin-form-label">Badge Color</label>
              <select name="badge_color" class="admin-form-control admin-form-select">
                <option value="bg-yellow text-dark">Yellow (Default)</option>
                <option value="bg-success">Green</option>
                <option value="bg-danger">Red</option>
                <option value="bg-primary">Blue</option>
                <option value="bg-dark">Dark</option>
                <option value="bg-info text-dark">Teal</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="admin-form-label">Icon (Bootstrap Icons)</label>
              <input type="text" name="icon" class="admin-form-control" value="bi-megaphone-fill" placeholder="e.g. bi-star-fill">
            </div>
            <div class="col-md-6">
              <label class="admin-form-label">Post Date</label>
              <input type="date" name="post_date" class="admin-form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-md-6">
              <label class="admin-form-label">Status</label>
              <select name="is_active" class="admin-form-control admin-form-select">
                <option value="1">Published</option>
                <option value="0">Hidden</option>
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-admin-outline" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-admin-primary"><i class="bi bi-megaphone"></i> Post Announcement</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Announcement Modal -->
<div class="modal fade admin-modal" id="editAnnModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit Announcement</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" id="edit_ann_id">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="admin-form-label">Title</label>
              <input type="text" name="title" id="edit_ann_title" class="admin-form-control" required>
            </div>
            <div class="col-12">
              <label class="admin-form-label">Message</label>
              <textarea name="body" id="edit_ann_body" class="admin-form-control" rows="4" required></textarea>
            </div>
            <div class="col-md-4">
              <label class="admin-form-label">Badge Label</label>
              <input type="text" name="badge_type" id="edit_ann_badge" class="admin-form-control">
            </div>
            <div class="col-md-4">
              <label class="admin-form-label">Badge Color</label>
              <select name="badge_color" id="edit_ann_color" class="admin-form-control admin-form-select">
                <option value="bg-yellow text-dark">Yellow</option>
                <option value="bg-success">Green</option>
                <option value="bg-danger">Red</option>
                <option value="bg-primary">Blue</option>
                <option value="bg-dark">Dark</option>
                <option value="bg-info text-dark">Teal</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="admin-form-label">Icon</label>
              <input type="text" name="icon" id="edit_ann_icon" class="admin-form-control">
            </div>
            <div class="col-md-6">
              <label class="admin-form-label">Post Date</label>
              <input type="date" name="post_date" id="edit_ann_date" class="admin-form-control">
            </div>
            <div class="col-md-6">
              <label class="admin-form-label">Status</label>
              <select name="is_active" id="edit_ann_active" class="admin-form-control admin-form-select">
                <option value="1">Published</option>
                <option value="0">Hidden</option>
              </select>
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
function openEditAnn(a) {
  document.getElementById('edit_ann_id').value    = a.id;
  document.getElementById('edit_ann_title').value = a.title;
  document.getElementById('edit_ann_body').value  = a.body;
  document.getElementById('edit_ann_badge').value = a.badge_type;
  document.getElementById('edit_ann_color').value = a.badge_color;
  document.getElementById('edit_ann_icon').value  = a.icon;
  document.getElementById('edit_ann_date').value  = a.post_date;
  document.getElementById('edit_ann_active').value = a.is_active;
  new bootstrap.Modal(document.getElementById('editAnnModal')).show();
}
</script>
<?php include __DIR__ . '/includes/layout_foot.php'; ?>
