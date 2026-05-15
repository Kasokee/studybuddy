<?php
require_once dirname(__DIR__, 4) . '/studybuddy/app/helpers/bootstrap.php';
Auth::require('admin');

$userModel     = new UserModel();
$tutorModel    = new TutorModel();
$bookingModel  = new BookingModel();
$ratingModel   = new RatingModel();
$attendanceModel = new AttendanceModel();
$waitlistModel = new WaitlistModel();
$messageModel  = new MessageModel();
$qualificationModel = new TutorQualificationModel();

// Core Statistics
$stats = [
    'students'         => $userModel->countByRole('student'),
    'tutors'           => $userModel->countByRole('tutor'),
    'tutors_pending'   => $userModel->countByRole('tutor', 'pending'),
    'tutors_approved'  => $userModel->countByRole('tutor', 'approved'),
    'tutors_rejected'  => $userModel->countByRole('tutor', 'rejected'),
    'bookings'         => $bookingModel->total(),
    'bookings_pending' => $bookingModel->total('pending'),
    'bookings_approved' => $bookingModel->total('approved'),
    'bookings_completed' => $bookingModel->total('completed'),
    'bookings_cancelled' => $bookingModel->total('cancelled'),
    'today'            => $bookingModel->todayCount(),
];

// Enhanced Metrics
$pendingTutors = $userModel->getAll('tutor', 'pending');
$pendingQualifications = $qualificationModel->getPending();
$topTutors = $ratingModel->getTopTutors(5);
$unreliableTutors = $attendanceModel->getUnreliableTutors(20); // >20% absence rate
$waitlistCount = count($waitlistModel->getActive());
$unreadMessages = 0; // Could be aggregated per admin

$recentBookings = $bookingModel->getAll();
$recentBookings = array_slice($recentBookings, 0, 8);

// Get booking completion rate
$completedBookings = $bookingModel->total('completed');
$completionRate = $stats['bookings'] > 0 ? round(($completedBookings / $stats['bookings']) * 100, 2) : 0;

// Get tutor approval rate
$totalTutors = $stats['tutors_pending'] + $stats['tutors_approved'] + $stats['tutors_rejected'];
$approvalRate = $totalTutors > 0 ? round(($stats['tutors_approved'] / $totalTutors) * 100, 2) : 0;

$pageTitle = 'Admin Dashboard';
$activeNav = 'dashboard';
require VIEW_PATH . '/layouts/main.php';
?>

<?php renderFlash(); ?>

<!-- Enhanced Statistics Grid -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fa fa-graduation-cap" aria-hidden="true"></i></div>
        <div>
            <div class="stat-val"><?= $stats['students'] ?></div>
            <div class="stat-label">Total Students</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fa fa-chalkboard-user" aria-hidden="true"></i></div>
        <div>
            <div class="stat-val"><?= $stats['tutors_approved'] ?></div>
            <div class="stat-label">Active Tutors</div>
            <div class="text-sm text-muted"><?= $stats['tutors_pending'] ?> pending</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon amber"><i class="fa fa-list" aria-hidden="true"></i></div>
        <div>
            <div class="stat-val"><?= $stats['bookings'] ?></div>
            <div class="stat-label">Total Bookings</div>
            <div class="text-sm text-muted"><?= $completionRate ?>% completed</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fa fa-calendar" aria-hidden="true"></i></div>
        <div>
            <div class="stat-val"><?= $stats['today'] ?></div>
            <div class="stat-label">Sessions Today</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="fa fa-star" aria-hidden="true"></i></div>
        <div>
            <div class="stat-val"><?= count($topTutors) ?></div>
            <div class="stat-label">Top Rated Tutors</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red"><i class="fa fa-hourglass-end" aria-hidden="true"></i></div>
        <div>
            <div class="stat-val"><?= $waitlistCount ?></div>
            <div class="stat-label">Waitlist Entries</div>
        </div>
    </div>
</div>

<!-- System Health & Alerts -->
<div class="card">
    <div class="card-title"><i class="fa fa-bell" aria-hidden="true"></i> System Alerts & Pending Items</div>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px;">
        <?php if ($stats['tutors_pending'] > 0): ?>
            <div style="padding: 12px; border: 1px solid #ffc107; border-radius: 4px; background: #fffbeb;">
                <div style="font-weight: 600; color: #d97706;"><?= $stats['tutors_pending'] ?> Tutor Approvals Pending</div>
                <a href="<?= url('pages/admin/tutors.php') ?>" style="color: #3b82f6; text-decoration: none; font-size: 12px;">Review Now <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($pendingQualifications)): ?>
            <div style="padding: 12px; border: 1px solid #3b82f6; border-radius: 4px; background: #eff6ff;">
                <div style="font-weight: 600; color: #1e40af;"><?= count($pendingQualifications) ?> Qualifications to Verify</div>
                <a href="<?= url('pages/admin/tutors.php?filter=qualifications') ?>" style="color: #3b82f6; text-decoration: none; font-size: 12px;">Verify Now <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
            </div>
        <?php endif; ?>
        
        <?php if ($waitlistCount > 0): ?>
            <div style="padding: 12px; border: 1px solid #8b5cf6; border-radius: 4px; background: #faf5ff;">
                <div style="font-weight: 600; color: #6d28d9;"><?= $waitlistCount ?> Students on Waitlist</div>
                <p style="font-size: 12px; color: #666; margin: 4px 0 0 0;">Match with available tutors</p>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($unreliableTutors)): ?>
            <div style="padding: 12px; border: 1px solid #ef4444; border-radius: 4px; background: #fef2f2;">
                <div style="font-weight: 600; color: #991b1b;"><?= count($unreliableTutors) ?> Tutors - Low Attendance</div>
                <p style="font-size: 12px; color: #666; margin: 4px 0 0 0;">High absence rates detected</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Booking Status Distribution -->
<div class="grid-2" style="margin-top: 20px; gap: 20px;">
    <div class="card">
        <div class="card-title">Booking Status Distribution</div>
        <div style="display: flex; flex-direction: column; gap: 10px;">
            <div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                    <span>Approved</span>
                    <span style="font-weight: 600;"><?= $stats['bookings_approved'] ?></span>
                </div>
                <div style="background: #e5e7eb; height: 8px; border-radius: 4px; overflow: hidden;">
                    <div style="background: #10b981; height: 100%; width: <?= ($stats['bookings_approved'] / max($stats['bookings'], 1)) * 100 ?>%;"></div>
                </div>
            </div>
            <div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                    <span>Completed</span>
                    <span style="font-weight: 600;"><?= $stats['bookings_completed'] ?></span>
                </div>
                <div style="background: #e5e7eb; height: 8px; border-radius: 4px; overflow: hidden;">
                    <div style="background: #06b6d4; height: 100%; width: <?= ($stats['bookings_completed'] / max($stats['bookings'], 1)) * 100 ?>%;"></div>
                </div>
            </div>
            <div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                    <span>Pending</span>
                    <span style="font-weight: 600;"><?= $stats['bookings_pending'] ?></span>
                </div>
                <div style="background: #e5e7eb; height: 8px; border-radius: 4px; overflow: hidden;">
                    <div style="background: #f59e0b; height: 100%; width: <?= ($stats['bookings_pending'] / max($stats['bookings'], 1)) * 100 ?>%;"></div>
                </div>
            </div>
            <div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                    <span>Cancelled</span>
                    <span style="font-weight: 600;"><?= $stats['bookings_cancelled'] ?></span>
                </div>
                <div style="background: #e5e7eb; height: 8px; border-radius: 4px; overflow: hidden;">
                    <div style="background: #ef4444; height: 100%; width: <?= ($stats['bookings_cancelled'] / max($stats['bookings'], 1)) * 100 ?>%;"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-title">Key Metrics</div>
        <div style="display: flex; flex-direction: column; gap: 12px;">
            <div style="padding: 8px; background: #f3f4f6; border-radius: 4px;">
                <div style="font-size: 12px; color: #666;">Booking Completion Rate</div>
                <div style="font-size: 24px; font-weight: bold; color: #1f2937;"><?= $completionRate ?>%</div>
            </div>
            <div style="padding: 8px; background: #f3f4f6; border-radius: 4px;">
                <div style="font-size: 12px; color: #666;">Tutor Approval Rate</div>
                <div style="font-size: 24px; font-weight: bold; color: #1f2937;"><?= $approvalRate ?>%</div>
            </div>
            <div style="padding: 8px; background: #f3f4f6; border-radius: 4px;">
                <div style="font-size: 12px; color: #666;">System Load</div>
                <div style="font-size: 24px; font-weight: bold; color: #1f2937;">Normal <i class="fa fa-check" style="color: #22c88a;" aria-hidden="true"></i></div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Bookings -->
<div class="flex-between mb-3" style="margin-top: 20px;">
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
                                <div class="empty-icon"><i class="fa fa-inbox" aria-hidden="true"></i></div>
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
                                        onclick="return confirm('Cancel this booking?')"><i class="fa fa-times" aria-hidden="true"></i> Cancel</button>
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