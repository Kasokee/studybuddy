<?php
require_once dirname(__DIR__, 4) . '/studybuddy/app/helpers/bootstrap.php';
Auth::require('student');

$studentId     = Auth::id();
$tutorModel    = new TutorModel();
$bookingModel  = new BookingModel();
$availModel    = new AvailabilityModel();

$stats = [
    'tutors'    => $tutorModel->total(),
    'open_slots'=> $availModel->totalOpen(),
    'bookings'  => $bookingModel->countByStudent($studentId),
    'upcoming'  => $bookingModel->upcomingByStudent($studentId),
];

$recentBookings = $bookingModel->getByStudent($studentId);
$recentBookings = array_slice($recentBookings, 0, 5);

$firstName  = explode(' ', Auth::user()['name'])[0];
$pageTitle  = 'Dashboard';
$activeNav  = 'dashboard';
require VIEW_PATH . '/layouts/main.php';
?>

<?php renderFlash(); ?>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon blue"><i class="fa fa-user"></i></div>
    <div><div class="stat-val"><?= $stats['tutors'] ?></div><div class="stat-label">Available Tutors</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green"><i class="fa fa-calendar" aria-hidden="true"></i></div>
    <div><div class="stat-val"><?= $stats['open_slots'] ?></div><div class="stat-label">Open Slots</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon amber"><i class="fa fa-book" aria-hidden="true"></i></div>
    <div><div class="stat-val"><?= $stats['bookings'] ?></div><div class="stat-label">My Bookings</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon blue"><i class="fa fa-clock-o" aria-hidden="true"></i></div>
    <div><div class="stat-val"><?= $stats['upcoming'] ?></div><div class="stat-label">Upcoming Sessions</div></div>
  </div>
</div>

<div class="grid-2">
  <!-- Recent Bookings -->
  <div class="card">
    <div class="card-header">
      <div>
        <div class="card-title">Recent Bookings</div>
        <div class="card-sub">Your latest tutoring sessions</div>
      </div>
      <a href="<?= url('pages/student/bookings.php') ?>" class="btn btn-ghost btn-sm">View all</a>
    </div>

    <?php if (empty($recentBookings)): ?>
      <div class="empty">
        <div class="empty-icon">📭</div>
        <h3>No bookings yet</h3>
        <p>Browse tutors and book your first session!</p>
        <a href="<?= url('pages/student/tutors.php') ?>" class="btn btn-primary mt-2">Find Tutors</a>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>Tutor</th><th>Date</th><th>Time</th><th>Mode</th><th>Status</th></tr>
          </thead>
          <tbody>
            <?php foreach ($recentBookings as $b): ?>
            <tr>
              <td>
                <div class="fw-600"><?= e($b['tutor_name']) ?></div>
                <div class="text-muted text-sm"><?= e($b['subject']) ?></div>
              </td>
              <td><?= fDate($b['date']) ?></td>
              <td><?= fTime($b['start_time']) ?></td>
              <td><?= badge($b['mode']) ?></td>
              <td><?= badge($b['status']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <!-- Quick Actions -->
  <div class="card">
    <div class="card-title" style="margin-bottom:14px">Welcome back, <?= e($firstName) ?>! 👋</div>
    <p class="text-muted" style="font-size:13px;line-height:1.7;margin-bottom:18px">
      Find a tutor, pick a schedule that works for you, and book your session — all in one place.
    </p>
    <div style="display:flex;flex-direction:column;gap:10px">
      <a href="<?= url('pages/student/tutors.php') ?>" class="btn btn-primary" style="justify-content:center;padding:13px"><i class="fa fa-user" aria-hidden="true"></i> Browse Tutors</a>
      <a href="<?= url('pages/student/book.php') ?>"   class="btn btn-success" style="justify-content:center;padding:13px"><i class="fa fa-calendar" aria-hidden="true"></i> Book a Session</a>
      <a href="<?= url('pages/student/bookings.php') ?>" class="btn btn-ghost" style="justify-content:center;padding:13px"><i class="fa fa-book" aria-hidden="true"></i> View My Bookings</a>
    </div>
  </div>
</div>

<?php require VIEW_PATH . '/layouts/main_end.php'; ?>