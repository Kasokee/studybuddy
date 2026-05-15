<?php
require_once dirname(__DIR__, 4) . '/studybuddy/app/helpers/bootstrap.php';
Auth::require('tutor');

$userId     = Auth::id();
$tutorModel = new TutorModel();
$availModel = new AvailabilityModel();

$tutor = $tutorModel->findByUserId($userId);
if (!$tutor) {
    $tutorModel->create($userId, 'General', '');
    $tutor = $tutorModel->findByUserId($userId);
}
$tutorId = (int) $tutor['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $date  = $_POST['date']       ?? '';
        $start = $_POST['start_time'] ?? '';
        $end   = $_POST['end_time']   ?? '';
        $mode  = $_POST['mode']       ?? 'Online';

        if (!$date || !$start || !$end) {
            setFlash('error', 'Please fill in all fields.');
        } elseif ($start >= $end) {
            setFlash('error', 'End time must be after start time.');
        } elseif (strtotime($date) < strtotime('today')) {
            setFlash('error', 'Date cannot be in the past.');
        } elseif (!in_array($mode, ['Online', 'Face-to-face'], true)) {
            setFlash('error', 'Invalid session mode.');
        } else {
            $availModel->create($tutorId, $date, $start, $end, $mode);
            setFlash('success', 'Availability slot added!');
        }

    } elseif ($action === 'edit') {
        $id    = intval($_POST['slot_id']    ?? 0);
        $date  = $_POST['date']              ?? '';
        $start = $_POST['start_time']        ?? '';
        $end   = $_POST['end_time']          ?? '';
        $mode  = $_POST['mode']              ?? 'Online';

        if (!$date || !$start || !$end) {
            setFlash('error', 'Please fill in all fields.');
        } elseif ($start >= $end) {
            setFlash('error', 'End time must be after start time.');
        } else {
            $ok = $availModel->update($id, $tutorId, $date, $start, $end, $mode);
            setFlash($ok ? 'success' : 'error', $ok ? 'Slot updated!' : 'Update failed or slot is reserved.');
        }

    } elseif ($action === 'delete') {
        $id = intval($_POST['slot_id'] ?? 0);
        $ok = $availModel->delete($id, $tutorId);
        setFlash($ok ? 'success' : 'error', $ok ? 'Slot removed.' : 'Cannot delete a reserved slot.');
    }

    Auth::redirect(BASE_URL . '/pages/tutor/schedule.php');
}

$slots = $availModel->getByTutor($tutorId);

$pageTitle = 'My Schedule';
$activeNav = 'schedule';
require VIEW_PATH . '/layouts/main.php';
?>

<?php renderFlash(); ?>

<div class="flex-between mb-3">
  <div>
    <div class="card-title" style="font-size:16px">My Availability</div>
    <div class="text-muted text-sm">Add, edit, or remove your tutoring time slots</div>
  </div>
  <button class="btn btn-primary" onclick="openModal('addModal')">+ Add Slot</button>
</div>

<div class="card" style="padding:0">
  <div class="table-wrap" style="border:none">
    <table>
      <thead>
        <tr><th>Date</th><th>Day</th><th>Start</th><th>End</th><th>Mode</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if (empty($slots)): ?>
          <tr><td colspan="7">
            <div class="empty">
              <div class="empty-icon"><i class="fa fa-inbox" aria-hidden="true"></i></div>
              <h3>No slots yet</h3>
              <p>Add your first availability slot so students can book you!</p>
            </div>
          </td></tr>
        <?php endif; ?>
        <?php foreach ($slots as $s): ?>
        <tr>
          <td class="fw-600"><?= fDate($s['date']) ?></td>
          <td class="text-muted"><?= fDay($s['date']) ?></td>
          <td><?= fTime($s['start_time']) ?></td>
          <td><?= fTime($s['end_time']) ?></td>
          <td><?= badge($s['mode']) ?></td>
          <td><?= badge($s['status']) ?></td>
          <td>
            <div class="actions">
              <?php if ($s['status'] === 'open'): ?>
                <button class="btn btn-ghost btn-sm"
                        onclick='openEditModal(<?= json_encode($s) ?>)'><i class="fa fa-pencil" aria-hidden="true"></i> Edit</button>
                <form method="POST">
                  <input type="hidden" name="action"  value="delete">
                  <input type="hidden" name="slot_id" value="<?= $s['id'] ?>">
                  <button class="btn btn-danger btn-sm"
                          onclick="return confirm('Delete this slot?')"><i class="fa fa-trash" aria-hidden="true"></i></button>
                </form>
              <?php else: ?>
                <span class="text-muted text-sm">Reserved</span>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ── Add Modal ── -->
<div class="modal-overlay" id="addModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title"><i class="fa fa-plus" aria-hidden="true"></i> Add Availability Slot</div>
      <button class="modal-close" onclick="closeModal('addModal')"><i class="fa fa-times" aria-hidden="true"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="form-group">
        <label>Date</label>
        <input type="date" name="date" class="form-control"
               min="<?= date('Y-m-d') ?>" required>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Start Time</label>
          <input type="time" name="start_time" class="form-control" required>
        </div>
        <div class="form-group">
          <label>End Time</label>
          <input type="time" name="end_time" class="form-control" required>
        </div>
      </div>
      <div class="form-group">
        <label>Mode</label>
        <select name="mode" class="form-control">
          <option value="Online">🌐 Online</option>
          <option value="Face-to-face">🏫 Face-to-face</option>
        </select>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('addModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Add Slot</button>
      </div>
    </form>
  </div>
</div>

<!-- ── Edit Modal ── -->
<div class="modal-overlay" id="editModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title"><i class="fa fa-pencil" aria-hidden="true"></i> Edit Slot</div>
      <button class="modal-close" onclick="closeModal('editModal')"><i class="fa fa-times" aria-hidden="true"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="action"  value="edit">
      <input type="hidden" name="slot_id" id="editId">
      <div class="form-group">
        <label>Date</label>
        <input type="date" name="date" id="editDate" class="form-control" required>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Start Time</label>
          <input type="time" name="start_time" id="editStart" class="form-control" required>
        </div>
        <div class="form-group">
          <label>End Time</label>
          <input type="time" name="end_time" id="editEnd" class="form-control" required>
        </div>
      </div>
      <div class="form-group">
        <label>Mode</label>
        <select name="mode" id="editMode" class="form-control">
          <option value="Online">🌐 Online</option>
          <option value="Face-to-face">🏫 Face-to-face</option>
        </select>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('editModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<script>
function openEditModal(s) {
  document.getElementById('editId').value    = s.id;
  document.getElementById('editDate').value  = s.date;
  document.getElementById('editStart').value = s.start_time;
  document.getElementById('editEnd').value   = s.end_time;
  document.getElementById('editMode').value  = s.mode;
  openModal('editModal');
}
</script>

<?php require VIEW_PATH . '/layouts/main_end.php'; ?>