<?php
require_once dirname(__DIR__, 4) . '/studybuddy/app/helpers/bootstrap.php';
Auth::require('student');

$studentId    = Auth::id();
$bookingModel = new BookingModel();
$availModel   = new AvailabilityModel();

// Handle cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $bookingId = intval($_POST['booking_id'] ?? 0);
    $availId   = $bookingModel->cancelByStudent($bookingId, $studentId);
    if ($availId) {
        $availModel->markOpen($availId);
        setFlash('success', 'Booking cancelled successfully.');
    } else {
        setFlash('error', 'Could not cancel this booking.');
    }
    Auth::redirect(BASE_URL . '/pages/student/bookings.php' . ($_GET['status'] ? '?status=' . $_GET['status'] : ''));
}

$statusFilter = $_GET['status'] ?? '';
$validStatuses = ['pending', 'approved', 'completed', 'cancelled'];
$filter        = in_array($statusFilter, $validStatuses, true) ? $statusFilter : null;
$bookings      = $bookingModel->getByStudent($studentId, $filter);

$statusTabs = ['' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];

$pageTitle = 'My Bookings';
$activeNav = 'bookings';
require VIEW_PATH . '/layouts/main.php';
?>

<?php renderFlash(); ?>

<div class="flex-between mb-3">
  <div>
    <div class="card-title" style="font-size:16px">My Bookings</div>
    <div class="text-muted text-sm">Track all your tutoring sessions</div>
  </div>
  <div class="actions">
    <?php foreach ($statusTabs as $val => $label): ?>
      <a href="?status=<?= $val ?>"
         class="btn btn-sm <?= $statusFilter === $val ? 'btn-primary' : 'btn-ghost' ?>">
        <?= $label ?>
      </a>
    <?php endforeach; ?>
  </div>
</div>

<div class="card" style="padding:0">
  <div class="table-wrap" style="border:none">
    <table>
      <thead>
        <tr><th>Tutor</th><th>Subject</th><th>Date</th><th>Time</th><th>Mode</th><th>Notes</th><th>Status</th><th>Action</th></tr>
      </thead>
      <tbody>
        <?php if (empty($bookings)): ?>
          <tr><td colspan="8">
            <div class="empty">
              <div class="empty-icon"><i class="fa fa-envelope" aria-hidden="true"></i></div>
              <h3>No bookings found</h3>
              <p>
                <a href="<?= url('pages/student/book.php') ?>" class="btn btn-primary mt-2">Book a Session</a>
              </p>
            </div>
          </td></tr>
        <?php endif; ?>
        <?php foreach ($bookings as $b): ?>
        <tr>
          <td><div class="fw-600"><?= e($b['tutor_name']) ?></div></td>
          <td><div class="text-muted text-sm"><?= e($b['subject']) ?></div></td>
          <td>
            <?= fDate($b['date']) ?><br>
            <span class="text-muted text-sm"><?= fDay($b['date']) ?></span>
          </td>
          <td>
            <?= fTime($b['start_time']) ?><br>
            <span class="text-muted text-sm">to <?= fTime($b['end_time']) ?></span>
          </td>
          <td><?= badge($b['mode']) ?></td>
          <td style="max-width:140px;font-size:12px;color:var(--text-2)">
            <?= $b['notes'] ? e(truncate($b['notes'], 60)) : '—' ?>
          </td>
          <td><?= badge($b['status']) ?></td>
          <td>
            <?php if (in_array($b['status'], ['pending', 'approved'], true)): ?>
              <form method="POST">
                <input type="hidden" name="action"     value="cancel">
                <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                <button class="btn btn-danger btn-sm"
                        onclick="return confirm('Cancel this booking?')">
                  ✕ Cancel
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

<?php require VIEW_PATH . '/layouts/main_end.php'; ?>