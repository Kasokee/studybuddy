<?php
require_once dirname(__DIR__, 4) . '/studybuddy/app/helpers/bootstrap.php';
Auth::require('admin');

$userModel  = new UserModel();
$tutorModel = new TutorModel();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $uid = intval($_POST['user_id'] ?? 0);
        if ($uid === Auth::id()) {
            setFlash('error', 'You cannot delete your own account.');
        } else {
            $userModel->delete($uid);
            setFlash('success', 'User removed successfully.');
        }

    } elseif ($action === 'add_tutor') {
        $name    = trim($_POST['name']    ?? '');
        $email   = trim($_POST['email']   ?? '');
        $pass    = $_POST['password']     ?? '';
        $subject = trim($_POST['subject'] ?? '');
        $bio     = trim($_POST['bio']     ?? '');

        if (!$name || !$email || !$pass || !$subject) {
            setFlash('error', 'Please fill in all required fields.');
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setFlash('error', 'Invalid email address.');
        } elseif (strlen($pass) < 6) {
            setFlash('error', 'Password must be at least 6 characters.');
        } elseif ($userModel->emailExists($email)) {
            setFlash('error', 'That email is already registered.');
        } else {
            $db = Database::getInstance();
            $db->beginTransaction();
            try {
                $uid = $userModel->create($name, $email, $pass, 'tutor');
                $tutorModel->create($uid, $subject, $bio);
                $db->commit();
                setFlash('success', "Tutor account created for $name.");
            } catch (Exception $e) {
                $db->rollback();
                setFlash('error', 'Failed to create account. Please try again.');
            }
        }
    }

    Auth::redirect(BASE_URL . '/pages/admin/users.php' . ($_GET['role'] ? '?role=' . urlencode($_GET['role']) : ''));
}

$roleFilter = $_GET['role'] ?? '';
$validRoles = ['student', 'tutor', 'admin'];
$users      = $userModel->getAll(in_array($roleFilter, $validRoles, true) ? $roleFilter : null);

$roleTabs = ['' => 'All', 'student' => 'Students', 'tutor' => 'Tutors', 'admin' => 'Admins'];

$pageTitle = 'User Management';
$activeNav = 'users';
require VIEW_PATH . '/layouts/main.php';
?>

<?php renderFlash(); ?>

<div class="flex-between mb-3">
  <div>
    <div class="card-title" style="font-size:16px">Users</div>
    <div class="text-muted text-sm">Manage all students, tutors, and admins</div>
  </div>
  <div class="actions">
    <?php foreach ($roleTabs as $val => $label): ?>
      <a href="?role=<?= $val ?>"
         class="btn btn-sm <?= $roleFilter === $val ? 'btn-primary' : 'btn-ghost' ?>">
        <?= $label ?>
      </a>
    <?php endforeach; ?>
    <button class="btn btn-primary btn-sm" onclick="openModal('addTutorModal')">+ Add Tutor</button>
  </div>
</div>

<div class="card" style="padding:0">
  <div class="table-wrap" style="border:none">
    <table>
      <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Subject</th><th>Joined</th><th>Action</th></tr></thead>
      <tbody>
        <?php if (empty($users)): ?>
          <tr><td colspan="7">
            <div class="empty"><div class="empty-icon">👥</div><h3>No users found</h3></div>
          </td></tr>
        <?php endif; ?>
        <?php foreach ($users as $u): ?>
        <tr>
          <td class="text-muted text-sm"><?= $u['id'] ?></td>
          <td>
            <div style="display:flex;align-items:center;gap:8px">
              <div class="avatar <?= avatarClass($u['role']) ?>"
                   style="width:28px;height:28px;font-size:11px">
                <?= initials($u['name']) ?>
              </div>
              <span class="fw-600"><?= e($u['name']) ?></span>
            </div>
          </td>
          <td class="text-muted"><?= e($u['email']) ?></td>
          <td><?= badge($u['role']) ?></td>
          <td><?= $u['subject'] ? e($u['subject']) : '<span class="text-muted">—</span>' ?></td>
          <td class="text-muted text-sm"><?= fDate($u['created_at']) ?></td>
          <td>
            <?php if ($u['role'] !== 'admin'): ?>
              <form method="POST">
                <input type="hidden" name="action"  value="delete">
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                <button class="btn btn-danger btn-sm"
                        onclick="return confirm('Remove <?= e($u['name']) ?>? This cannot be undone.')">
                  🗑️ Remove
                </button>
              </form>
            <?php else: ?>
              <span class="text-muted text-sm">—</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add Tutor Modal -->
<div class="modal-overlay" id="addTutorModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">👨‍🏫 Add New Tutor</div>
      <button class="modal-close" onclick="closeModal('addTutorModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add_tutor">
      <div class="form-group">
        <label>Full Name <span style="color:var(--danger)">*</span></label>
        <input type="text" name="name" class="form-control" placeholder="Tutor full name" required>
      </div>
      <div class="form-group">
        <label>Email <span style="color:var(--danger)">*</span></label>
        <input type="email" name="email" class="form-control" placeholder="tutor@school.edu" required>
      </div>
      <div class="form-group">
        <label>Password <span style="color:var(--danger)">*</span></label>
        <input type="password" name="password" class="form-control" placeholder="Min. 6 characters" required>
      </div>
      <div class="form-group">
        <label>Subject / Specialization <span style="color:var(--danger)">*</span></label>
        <input type="text" name="subject" class="form-control" placeholder="e.g. Mathematics, Biology" required>
      </div>
      <div class="form-group">
        <label>Bio <span class="text-muted">(optional)</span></label>
        <textarea name="bio" class="form-control" placeholder="Short bio for students…"></textarea>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('addTutorModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Create Tutor</button>
      </div>
    </form>
  </div>
</div>

<?php require VIEW_PATH . '/layouts/main_end.php'; ?>