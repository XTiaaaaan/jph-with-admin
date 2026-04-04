<?php
$page_title = 'Schedule Management';
$active_nav = 'schedules';
require_once __DIR__ . '/includes/admin_auth.php';
require_admin();
$db = db();

$msg = '';
$msg_type = 'success';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $court_id   = trim($_POST['court_id'] ?? '');
        $court_name = trim($_POST['court_name'] ?? '');
        $sport      = trim($_POST['sport'] ?? '');
        $slot_date  = $_POST['slot_date'] ?? '';
        $time_slot  = trim($_POST['time_slot'] ?? '');
        $hour_index = (int)($_POST['hour_index'] ?? 0);
        $is_occupied = (int)($_POST['is_occupied'] ?? 0); // default 0 = Available

        $stmt = $db->prepare("INSERT INTO schedules (court_id, court_name, sport, slot_date, time_slot, hour_index, is_occupied) VALUES (?,?,?,?,?,?,?)");
        $stmt->bind_param('sssssii', $court_id, $court_name, $sport, $slot_date, $time_slot, $hour_index, $is_occupied);
        if ($stmt->execute()) { $msg = 'Schedule added successfully.'; }
        else { $msg = 'Error: ' . $db->error; $msg_type = 'error'; }
        $stmt->close();

    } elseif ($action === 'edit') {
        $id         = (int)$_POST['id'];
        $court_name = trim($_POST['court_name'] ?? '');
        $sport      = trim($_POST['sport'] ?? '');
        $slot_date  = $_POST['slot_date'] ?? '';
        $time_slot  = trim($_POST['time_slot'] ?? '');
        $is_occupied = (int)($_POST['is_occupied'] ?? 0);

        $stmt = $db->prepare("UPDATE schedules SET court_name=?, sport=?, slot_date=?, time_slot=?, is_occupied=? WHERE id=?");
        $stmt->bind_param('ssssii', $court_name, $sport, $slot_date, $time_slot, $is_occupied, $id);
        if ($stmt->execute()) { $msg = 'Schedule updated.'; }
        else { $msg = 'Update error: ' . $db->error; $msg_type = 'error'; }
        $stmt->close();

    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $stmt = $db->prepare("DELETE FROM schedules WHERE id=?");
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) { $msg = 'Schedule deleted.'; }
        else { $msg = 'Delete error: ' . $db->error; $msg_type = 'error'; }
        $stmt->close();

    } elseif ($action === 'toggle') {
        $id  = (int)$_POST['id'];
        $val = (int)$_POST['is_occupied'];
        $db->query("UPDATE schedules SET is_occupied=$val WHERE id=$id");
        $msg = 'Status updated.';
    }

    $_SESSION['admin_flash'] = ['type' => $msg_type, 'msg' => $msg];
    header('Location: schedules.php');
    exit;
}

// Filters
$f_sport = $_GET['sport'] ?? '';
$f_date  = $_GET['date']  ?? '';

$where = '1=1';
$params = [];
$types  = '';
if ($f_sport) { $where .= ' AND sport = ?'; $params[] = $f_sport; $types .= 's'; }
if ($f_date)  { $where .= ' AND slot_date = ?'; $params[] = $f_date; $types .= 's'; }

$stmt = $db->prepare("SELECT * FROM schedules WHERE $where ORDER BY slot_date DESC, hour_index ASC");
if ($types) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$schedules = $stmt->get_result();
$stmt->close();

$sports_list = ['basketball','badminton','tennis','volleyball'];

include __DIR__ . '/includes/layout_head.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
  <div>
    <h5 class="fw-700 mb-0">Schedule Management</h5>
    <div class="text-muted-custom" style="font-size:0.82rem;">Manage court slots and availability</div>
  </div>
  <button class="btn-admin-primary" data-bs-toggle="modal" data-bs-target="#addScheduleModal">
    <i class="bi bi-plus-lg"></i> Add Schedule
  </button>
</div>

<!-- Filters -->
<div class="admin-card mb-4">
  <div class="admin-card-body py-3">
    <form method="GET" class="filter-bar">
      <div class="search-input-wrap">
        <i class="bi bi-search"></i>
        <input type="text" class="admin-form-control" placeholder="Search schedules..."
               data-search-target="#schedTable" id="schedSearch">
      </div>
      <select name="sport" class="admin-form-control admin-form-select" style="max-width:160px;">
        <option value="">All Sports</option>
        <?php foreach ($sports_list as $s): ?>
        <option value="<?= $s ?>" <?= $f_sport===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
        <?php endforeach; ?>
      </select>
      <input type="date" name="date" class="admin-form-control" style="max-width:170px;" value="<?= $f_date ?>">
      <button type="submit" class="btn-admin-primary" style="white-space:nowrap;">
        <i class="bi bi-funnel"></i> Filter
      </button>
      <a href="schedules.php" class="btn-admin-outline" style="white-space:nowrap;">Clear</a>
    </form>
  </div>
</div>

<div class="admin-card">
  <div class="table-wrapper" data-paginate="#schedPaging" data-per-page="12" id="schedTableWrap">
    <table class="admin-table" id="schedTable">
      <thead>
        <tr>
          <th>#</th>
          <th>Court ID</th>
          <th>Court Name</th>
          <th>Sport</th>
          <th>Date</th>
          <th>Time Slot</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $schedules->fetch_assoc()): ?>
        <tr>
          <td style="color:var(--text-muted-custom);font-size:0.78rem;"><?= $row['id'] ?></td>
          <td><code style="font-size:0.78rem;background:var(--admin-bg);padding:2px 6px;border-radius:4px;"><?= htmlspecialchars($row['court_id']) ?></code></td>
          <td style="font-weight:500;font-size:0.85rem;"><?= htmlspecialchars($row['court_name']) ?></td>
          <td><span style="text-transform:capitalize;font-size:0.83rem;"><?= htmlspecialchars($row['sport']) ?></span></td>
          <td style="font-size:0.83rem;"><?= date('M d, Y', strtotime($row['slot_date'])) ?></td>
          <td style="font-size:0.83rem;"><?= htmlspecialchars($row['time_slot']) ?></td>
          <td>
            <span class="badge-status badge-<?= $row['is_occupied'] ? 'occupied' : 'available' ?>">
              <?= $row['is_occupied'] ? 'Occupied' : 'Available' ?>
            </span>
          </td>
          <td>
            <div class="d-flex gap-1">
              <form method="POST" style="display:inline;">
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                <input type="hidden" name="is_occupied" value="<?= $row['is_occupied'] ? 0 : 1 ?>">
                <button type="submit" class="btn-icon btn-icon-toggle" title="Toggle status">
                  <i class="bi bi-arrow-left-right"></i>
                </button>
              </form>
              <button class="btn-icon btn-icon-edit" onclick="openEditSched(<?= htmlspecialchars(json_encode($row)) ?>)" title="Edit">
                <i class="bi bi-pencil"></i>
              </button>
              <form method="POST" style="display:inline;">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                <button type="submit" class="btn-icon btn-icon-delete" data-confirm-delete title="Delete">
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
    <div class="paging-btns" id="schedPaging"></div>
  </div>
</div>

<!-- Add Schedule Modal -->
<div class="modal fade admin-modal" id="addScheduleModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-calendar-plus me-2"></i>Add Schedule</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-6">
              <label class="admin-form-label">Court ID <span class="text-danger">*</span></label>
              <input type="text" name="court_id" class="admin-form-control" placeholder="e.g. bball1" required>
            </div>
            <div class="col-6">
              <label class="admin-form-label">Sport <span class="text-danger">*</span></label>
              <select name="sport" class="admin-form-control admin-form-select" required>
                <option value="">Select sport</option>
                <?php foreach ($sports_list as $s): ?>
                <option value="<?= $s ?>"><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="admin-form-label">Court Name <span class="text-danger">*</span></label>
              <input type="text" name="court_name" class="admin-form-control" placeholder="e.g. Basketball Court #1" required>
            </div>
            <div class="col-6">
              <label class="admin-form-label">Date <span class="text-danger">*</span></label>
              <input type="date" name="slot_date" class="admin-form-control" required>
            </div>
            <div class="col-6">
              <label class="admin-form-label">Hour Index (0–15)</label>
              <input type="number" name="hour_index" class="admin-form-control" min="0" max="15" value="0">
            </div>
            <div class="col-12">
              <label class="admin-form-label">Time Slot <span class="text-danger">*</span></label>
              <input type="text" name="time_slot" class="admin-form-control" placeholder="e.g. 9:00 AM – 10:00 AM" required>
            </div>
            <div class="col-12">
              <label class="admin-form-label">Initial Status</label>
              <select name="is_occupied" class="admin-form-control admin-form-select">
                <option value="0" selected>Available</option>
                <option value="1">Occupied</option>
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-admin-outline" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-admin-primary"><i class="bi bi-plus-lg"></i> Add Schedule</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Schedule Modal -->
<div class="modal fade admin-modal" id="editScheduleModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit Schedule</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" id="edit_sched_id">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-6">
              <label class="admin-form-label">Sport</label>
              <select name="sport" id="edit_sched_sport" class="admin-form-control admin-form-select">
                <?php foreach ($sports_list as $s): ?>
                <option value="<?= $s ?>"><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-6">
              <label class="admin-form-label">Status</label>
              <select name="is_occupied" id="edit_sched_occ" class="admin-form-control admin-form-select">
                <option value="0">Available</option>
                <option value="1">Occupied</option>
              </select>
            </div>
            <div class="col-12">
              <label class="admin-form-label">Court Name</label>
              <input type="text" name="court_name" id="edit_sched_court" class="admin-form-control" required>
            </div>
            <div class="col-6">
              <label class="admin-form-label">Date</label>
              <input type="date" name="slot_date" id="edit_sched_date" class="admin-form-control" required>
            </div>
            <div class="col-6">
              <label class="admin-form-label">Time Slot</label>
              <input type="text" name="time_slot" id="edit_sched_time" class="admin-form-control" required>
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
function openEditSched(data) {
  document.getElementById('edit_sched_id').value   = data.id;
  document.getElementById('edit_sched_court').value = data.court_name;
  document.getElementById('edit_sched_sport').value = data.sport;
  document.getElementById('edit_sched_date').value  = data.slot_date;
  document.getElementById('edit_sched_time').value  = data.time_slot;
  document.getElementById('edit_sched_occ').value   = data.is_occupied;
  new bootstrap.Modal(document.getElementById('editScheduleModal')).show();
}

// Open add modal if ?action=add in URL
if (new URLSearchParams(location.search).get('action') === 'add') {
  new bootstrap.Modal(document.getElementById('addScheduleModal')).show();
}
</script>
<?php include __DIR__ . '/includes/layout_foot.php'; ?>
