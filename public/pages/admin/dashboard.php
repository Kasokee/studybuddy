<?php
require_once dirname(__DIR__, 4) . '/studybuddy/app/helpers/bootstrap.php';
Auth::require('admin');

$userModel    = new UserModel();
$tutorModel   = new TutorModel();
$bookingModel = new BookingModel();

$stats = [
    'students' => $userModel->countByRole('student'),
    'tutors'   => $userModel->countByRole('tutor'),
    'bookings' => $bookingModel->total(),
    'today'    => $bookingModel->todayCount(),
];

$recentBookings = $bookingModel->getAll();
$recentBookings = array_slice($recentBookings, 0, 8);

$pageTitle = 'Admin Dashboard';
$activeNav = 'dashboard';
require VIEW_PATH . '/layouts/main.php';
?>

<?php renderFlash(); ?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon blue">🎓</div>
        <div>
            <div class="stat-val"><?= $stats['students'] ?></div>
            <div class="stat-label">Total Students</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green">👨‍🏫</div>
        <div>
            <div class="stat-val"><?= $stats['tutors'] ?></div>
            <div class="stat-label">Total Tutors</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon amber">📋</div>
        <div>
            <div class="stat-val"><?= $stats['bookings'] ?></div>
            <div class="stat-label">Total Bookings</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue">📅</div>
        <div>
            <div class="stat-val"><?= $stats['today'] ?></div>
            <div class="stat-label">Sessions Today</div>
        </div>
    </div>
</div>

<div class="flex-between mb-3">
    <div>
        <div class="card-title" style="font-size:16px">Recent Bookings</div>
        <div class="text-muted text-sm">Latest activity across the platform</div>
    </div>
    <div class="actions">
        <a href="<?= url('pages/admin/bookings.php') ?>" class="btn btn-ghost btn-sm">All bookings</a>
        <a href="<?= url('pages/admin/users.php') ?>" class="btn btn-primary btn-sm">Manage users</a>
    </div>
</div>

<div class="card" style="padding:0">
    <div class="table-wrap" style="border:none">
        <table>
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Tutor</th>
                    <th>Subject</th>
                    <th>Date & Time</th>
                    <th>Mode</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentBookings)): ?>
                    <tr>
                        <td colspan="7">
                            <div class="empty">
                                <div class="empty-icon">📭</div>
                                <h3>No bookings yet</h3>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($recentBookings as $b): ?>
                    <tr>
                        <td class="fw-600"><?= e($b['student_name']) ?></td>
                        <td><?= e($b['tutor_name']) ?></td>
                        <td class="text-muted"><?= e($b['subject']) ?></td>
                        <td>
                            <?= fDate($b['date']) ?><br>
                            <span class="text-muted text-sm"><?= fTime($b['start_time']) ?></span>
                        </td>
                        <td><?= badge($b['mode']) ?></td>
                        <td><?= badge($b['status']) ?></td>
                        <td>
                            <?php if ($b['status'] !== 'cancelled' && $b['status'] !== 'completed'): ?>
                                <form method="POST" action="<?= url('pages/admin/bookings.php') ?>">
                                    <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                    <input type="hidden" name="action" value="cancel">
                                    <button class="btn btn-warn btn-sm"
                                        onclick="return confirm('Cancel this booking?')">✕ Cancel</button>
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

<?php require VIEW_PATH . '/layouts/main_end.php'; ?>