<?php
require_once dirname(__DIR__, 4) . '/studybuddy/app/helpers/bootstrap.php';
Auth::require('admin');

$tutorModel = new TutorModel();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action']   ?? '';
    $tutorId = intval($_POST['tutor_id'] ?? 0);

    if ($action === 'edit') {
        $subject = trim($_POST['subject'] ?? '');
        $bio     = trim($_POST['bio']     ?? '');
        if (!$subject) {
            setFlash('error', 'Subject is required.');
        } else {
            $ok = $tutorModel->update($tutorId, $subject, $bio);
            setFlash($ok ? 'success' : 'error', $ok ? 'Tutor profile updated.' : 'Update failed.');
        }
    }
    Auth::redirect(BASE_URL . '/pages/admin/tutors.php');
}

$tutors = $tutorModel->getAllWithStats();

$pageTitle = 'Tutor Profiles';
$activeNav = 'tutors';
require VIEW_PATH . '/layouts/main.php';
?>

<?php renderFlash(); ?>

<div class="flex-between mb-3">
  <div>
    <div class="card-title" style="font-size:16px">Tutor Profiles</div>
    <div class="text-muted text-sm">View and edit tutor subjects and bios</div>
  </div>
  <a href="<?= url('pages/admin/users.php') ?>" class="btn btn-primary btn-sm">+ Add Tutor</a>
</div>

<div class="card" style="padding:0">
  <div class="table-wrap" style="border:none">
    <table>
      <thead><tr><th>Tutor</th><th>Email</th><th>Subject</th><th>Open Slots</th><th>Total Bookings</th><th>Joined</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if (empty($tutors)): ?>
          <tr><td colspan="7">
            <div class="empty"><div class="empty-icon"><i class="fa fa-chalkboard-user" aria-hidden="true"></i></div><h3>No tutors yet</h3></div>
          </td></tr>
        <?php endif; ?>
        <?php foreach ($tutors as $t): ?>
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:8px">
              <div class="avatar green" style="width:30px;height:30px;font-size:12px">
                <?= initials($t['name']) ?>
              </div>
              <span class="fw-600"><?= e($t['name']) ?></span>
            </div>
          </td>
          <td class="text-muted text-sm"><?= e($t['email']) ?></td>
          <td><?= e($t['subject']) ?></td>
          <td>
            <span class="badge open"><?= $t['open_slots'] ?> open</span>
            <span class="text-muted text-sm"> / <?= $t['total_slots'] ?> total</span>
          </td>
          <td><?= $t['total_bookings'] ?></td>
          <td class="text-muted text-sm"><?= fDate($t['created_at']) ?></td>
          <td>
            <button class="btn btn-ghost btn-sm"
                    onclick='openEditModal(<?= json_encode(['id'=>$t['id'],'subject'=>$t['subject'],'bio'=>$t['bio'] ?? '']) ?>)'>
              <i class="fa fa-pencil" aria-hidden="true"></i> Edit
            </button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Edit Modal -->
<div class="modal-overlay" id="editTutorModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title"><i class="fa fa-pencil" aria-hidden="true"></i> Edit Tutor Profile</div>
      <button class="modal-close" onclick="closeModal('editTutorModal')"><i class="fa fa-times" aria-hidden="true"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="action"   value="edit">
      <input type="hidden" name="tutor_id" id="editTutorId">
      <div class="form-group">
        <label>Subject / Specialization</label>
        <input type="text" name="subject" id="editSubject" class="form-control" required>
      </div>
      <div class="form-group">
        <label>Bio</label>
        <textarea name="bio" id="editBio" class="form-control" rows="4"
                  placeholder="Short description for students…"></textarea>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('editTutorModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<script>
function openEditModal(t) {
  document.getElementById('editTutorId').value = t.id;
  document.getElementById('editSubject').value = t.subject;
  document.getElementById('editBio').value     = t.bio || '';
  openModal('editTutorModal');
}
</script>

<?php require VIEW_PATH . '/layouts/main_end.php'; ?>