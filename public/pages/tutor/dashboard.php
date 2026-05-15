<?php
require_once dirname(__DIR__, 4) . '/studybuddy/app/helpers/bootstrap.php';
Auth::require('tutor');

$userId      = Auth::id();
$tutorModel  = new TutorModel();
$availModel  = new AvailabilityModel();
$bookingModel= new BookingModel();

// Ensure tutor profile exists
$tutor = $tutorModel->findByUserId($userId);
if (!$tutor) {
    $tutorModel->create($userId, 'General', '');
    $tutor = $tutorModel->findByUserId($userId);
}
$tutorId = (int) $tutor['id'];

$stats = [
    'total_slots'  => count($availModel->getByTutor($tutorId)),
    'open_slots'   => count($availModel->getOpenByTutor($tutorId)),
    'pending'      => $bookingModel->pendingByTutor($tutorId),
    'completed'    => $bookingModel->completedByTutor($tutorId),
];

$pendingBookings = $bookingModel->getByTutor($tutorId, 'pending');
$pendingBookings = array_slice($pendingBookings, 0, 5);

$pageTitle = 'Tutor Dashboard';
$activeNav = 'dashboard';
require VIEW_PATH . '/layouts/main.php';
?>

<?php renderFlash(); ?>

<div class="stats-grid">
  <div class="stat-card"><div class="stat-icon blue"><i class="fa fa-calendar" aria-hidden="true"></i></div><div><div class="stat-val"><?= $stats['total_slots'] ?></div><div class="stat-label">Total Slots</div></div></div>
  <div class="stat-card"><div class="stat-icon green"><i class="fa fa-check" aria-hidden="true"></i></div><div><div class="stat-val"><?= $stats['open_slots'] ?></div><div class="stat-label">Open Slots</div></div></div>
  <div class="stat-card"><div class="stat-icon amber"><i class="fa fa-hourglass-end" aria-hidden="true"></i></div><div><div class="stat-val"><?= $stats['pending'] ?></div><div class="stat-label">Pending Requests</div></div></div>
  <div class="stat-card"><div class="stat-icon blue"><i class="fa fa-trophy" aria-hidden="true"></i></div><div><div class="stat-val"><?= $stats['completed'] ?></div><div class="stat-label">Completed Sessions</div></div></div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-header">
      <div>
        <div class="card-title">Pending Requests</div>
        <div class="card-sub">Students waiting for your approval</div>
      </div>
      <a href="<?= url('pages/tutor/sessions.php') ?>" class="btn btn-ghost btn-sm">All sessions</a>
    </div>

    <?php if (empty($pendingBookings)): ?>
      <div class="empty">
        <div class="empty-icon"><i class="fa fa-check-circle" style="color:green;" aria-hidden="true"></i></div>
        <h3>All caught up!</h3>
        <p>No pending requests. Add more availability to get bookings.</p>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Student</th><th>Date</th><th>Time</th><th>Mode</th><th>Actions</th></tr></thead>
          <tbody>
            <?php foreach ($pendingBookings as $b): ?>
            <tr>
              <td class="fw-600"><?= e($b['student_name']) ?></td>
              <td><?= fDate($b['date']) ?></td>
              <td><?= fTime($b['start_time']) ?> – <?= fTime($b['end_time']) ?></td>
              <td><?= badge($b['mode']) ?></td>
              <td>
                <div class="actions">
                  <form method="POST" action="<?= url('pages/tutor/sessions.php') ?>">
                    <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                    <input type="hidden" name="action"     value="approve">
                    <button class="btn btn-success btn-sm"><i class="fa fa-check" aria-hidden="true"></i> Approve</button>
                  </form>
                  <form method="POST" action="<?= url('pages/tutor/sessions.php') ?>">
                    <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                    <input type="hidden" name="action"     value="reject">
                    <button class="btn btn-danger btn-sm"><i class="fa fa-times" aria-hidden="true"></i> Reject</button>
                  </form>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <div class="card-title" style="margin-bottom:14px">Quick Actions</div>
    <div style="display:flex;flex-direction:column;gap:10px">
      <a href="<?= url('pages/tutor/schedule.php') ?>" class="btn btn-primary" style="justify-content:center;padding:13px"><i class="fa fa-calendar" aria-hidden="true"></i> Manage Schedule</a>
      <a href="<?= url('pages/tutor/sessions.php') ?>"  class="btn btn-ghost"   style="justify-content:center;padding:13px"><i class="fa fa-list" aria-hidden="true"></i> View All Sessions</a>
    </div>
  </div>
</div>

<?php require VIEW_PATH . '/layouts/main_end.php'; ?>