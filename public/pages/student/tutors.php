<?php
require_once dirname(__DIR__, 4) . '/studybuddy/app/helpers/bootstrap.php';
Auth::require(['student', 'admin']);

$tutorModel  = new TutorModel();
$availModel  = new AvailabilityModel();

$search = trim($_GET['q'] ?? '');
$tutors = $tutorModel->getAll($search ?: null);

// View schedule modal
$viewId   = intval($_GET['view'] ?? 0);
$viewData = null;
if ($viewId) {
    $db         = Database::getInstance();
    $viewTutor  = $db->fetchOne(
        "SELECT u.name, t.subject, t.bio FROM tutors t JOIN users u ON t.user_id=u.id WHERE t.id=$viewId"
    );
    $schedule   = $availModel->getScheduleByTutor($viewId);
    if ($viewTutor) $viewData = ['tutor' => $viewTutor, 'schedule' => $schedule];
}

$pageTitle = 'Find Tutors';
$activeNav = 'tutors';
require VIEW_PATH . '/layouts/main.php';
?>

<div class="flex-between mb-3">
  <div>
    <div class="card-title" style="font-size:16px">Tutor Directory</div>
    <div class="text-muted text-sm">Browse available peer tutors</div>
  </div>
  <form method="GET" style="display:flex;gap:8px;align-items:center">
    <input type="text" name="q" class="form-control" placeholder="Search name or subject…"
           value="<?= e($search) ?>" style="width:220px">
    <button class="btn btn-primary btn-sm">Search</button>
    <?php if ($search): ?>
      <a href="<?= url('pages/student/tutors.php') ?>" class="btn btn-ghost btn-sm">Clear</a>
    <?php endif; ?>
  </form>
</div>

<?php if (empty($tutors)): ?>
  <div class="card">
    <div class="empty">
      <div class="empty-icon"><i class="fa fa-search" aria-hidden="true"></i></div>
      <h3>No tutors found</h3>
      <p>Try a different search term.</p>
    </div>
  </div>
<?php else: ?>
  <div class="grid-3" style="align-items:start">
    <?php foreach ($tutors as $t): ?>
    <div class="card" style="padding:20px">
      <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px">
        <div class="avatar green" style="width:42px;height:42px;font-size:16px">
          <?= initials($t['name']) ?>
        </div>
        <div>
          <div class="fw-600" style="font-size:14px"><?= e($t['name']) ?></div>
          <div class="text-muted text-sm"><?= e($t['subject']) ?></div>
        </div>
      </div>

      <?php if ($t['bio']): ?>
        <p style="font-size:12.5px;color:var(--text-2);margin-bottom:12px;line-height:1.6">
          <?= e(truncate($t['bio'], 100)) ?>
        </p>
      <?php endif; ?>

      <div class="flex-between" style="margin-bottom:14px">
        <?= badge($t['open_slots'] > 0 ? 'open' : 'reserved') ?>
        <span class="text-muted text-sm"><?= $t['open_slots'] ?> open slot<?= $t['open_slots'] != 1 ? 's' : '' ?></span>
      </div>

      <div class="actions">
        <a href="?<?= $search ? 'q=' . urlencode($search) . '&' : '' ?>view=<?= $t['tutor_id'] ?>"
           class="btn btn-ghost btn-sm" style="flex:1;justify-content:center"><i class="fa fa-calendar" aria-hidden="true"></i> Schedule</a>
        <?php if (Auth::role() === 'student'): ?>
          <a href="<?= url('pages/student/book.php?tutor=' . $t['tutor_id']) ?>"
             class="btn btn-primary btn-sm" style="flex:1;justify-content:center">Book</a>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($viewData): ?>
<!-- Schedule Modal (auto-open) -->
<div class="modal-overlay open" id="schedModal">
  <div class="modal" style="max-width:600px">
    <div class="modal-header">
      <div>
        <div class="modal-title"><i class="fa fa-calendar" aria-hidden="true"></i> <?= e($viewData['tutor']['name']) ?>'s Schedule</div>
        <div class="text-muted text-sm"><?= e($viewData['tutor']['subject']) ?></div>
      </div>
      <a href="<?= url('pages/student/tutors.php' . ($search ? '?q=' . urlencode($search) : '')) ?>"
         class="modal-close"><i class="fa fa-times" aria-hidden="true"></i></a>
    </div>

    <?php if (empty($viewData['schedule'])): ?>
      <div class="empty">
        <div class="empty-icon"><i class="fa fa-inbox" aria-hidden="true"></i></div>
        <h3>No upcoming slots</h3>
        <p>This tutor has no availability right now.</p>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Date</th><th>Time</th><th>Mode</th><th>Status</th><th>Action</th></tr></thead>
          <tbody>
            <?php foreach ($viewData['schedule'] as $sl): ?>
            <tr>
              <td><?= fDate($sl['date']) ?><br><span class="text-muted text-sm"><?= fDay($sl['date']) ?></span></td>
              <td><?= fTime($sl['start_time']) ?> – <?= fTime($sl['end_time']) ?></td>
              <td><?= badge($sl['mode']) ?></td>
              <td><?= badge($sl['status']) ?></td>
              <td>
                <?php if ($sl['status'] === 'open' && Auth::role() === 'student'): ?>
                  <a href="<?= url("pages/student/book.php?tutor=$viewId&slot={$sl['id']}") ?>"
                     class="btn btn-primary btn-sm">Book</a>
                <?php else: ?>
                  <span class="text-muted text-sm">—</span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<?php require VIEW_PATH . '/layouts/main_end.php'; ?>