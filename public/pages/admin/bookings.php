<?php
require_once dirname(__DIR__, 4) . '/studybuddy/app/helpers/bootstrap.php';
Auth::require('admin');

$bookingModel = new BookingModel();
$availModel   = new AvailabilityModel();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookingId = intval($_POST['booking_id'] ?? 0);
    $action    = $_POST['action'] ?? '';

    if ($action === 'cancel') {
        $availId = $bookingModel->cancelByAdmin($bookingId);
        if ($availId) {
            $availModel->markOpen($availId);
            setFlash('success', 'Booking cancelled and slot reopened.');
        } else {
            setFlash('error', 'Could not cancel this booking.');
        }

    } elseif ($action === 'delete') {
        $row = $bookingModel->delete($bookingId);
        if ($row) {
            if ($row['status'] !== 'completed') {
                $availModel->markOpen((int) $row['availability_id']);
            }
            setFlash('success', 'Booking permanently deleted.');
        } else {
            setFlash('error', 'Booking not found.');
        }
    }

    $qs = $_GET['status'] ? '?status=' . urlencode($_GET['status']) : '';
    Auth::redirect(BASE_URL . '/pages/admin/bookings.php' . $qs);
}

$statusFilter  = $_GET['status'] ?? '';
$validStatuses = ['pending', 'approved', 'completed', 'cancelled'];
$filter        = in_array($statusFilter, $validStatuses, true) ? $statusFilter : null;
$bookings      = $bookingModel->getAll($filter);

$statusTabs = ['' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];

$pageTitle = 'All Bookings';
$activeNav = 'bookings';
require VIEW_PATH . '/layouts/main.php';
?>

<?php renderFlash(); ?>

<div class="flex-between mb-3">
  <div>
    <div class="card-title" style="font-size:16px">All Bookings</div>
    <div class="text-muted text-sm">Monitor and manage every tutoring session platform-wide</div>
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
        <tr><th>#</th><th>Student</th><th>Tutor</th><th>Subject</th><th>Date & Time</th><th>Mode</th><th>Notes</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if (empty($bookings)): ?>
          <tr><td colspan="9">
            <div class="empty"><div class="empty-icon">📭</div><h3>No bookings found</h3></div>
          </td></tr>
        <?php endif; ?>
        <?php foreach ($bookings as $b): ?>
        <tr>
          <td class="text-muted text-sm"><?= $b['id'] ?></td>
          <td class="fw-600"><?= e($b['student_name']) ?></td>
          <td><?= e($b['tutor_name']) ?></td>
          <td class="text-muted"><?= e($b['subject']) ?></td>
          <td>
            <?= fDate($b['date']) ?><br>
            <span class="text-muted text-sm"><?= fTime($b['start_time']) ?> – <?= fTime($b['end_time']) ?></span>
          </td>
          <td><?= badge($b['mode']) ?></td>
          <td style="max-width:110px;font-size:12px;color:var(--text-2)">
            <?= $b['notes'] ? e(truncate($b['notes'], 50)) : '—' ?>
          </td>
          <td><?= badge($b['status']) ?></td>
          <td>
            <div class="actions">
              <?php if (!in_array($b['status'], ['cancelled', 'completed'], true)): ?>
                <form method="POST">
                  <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                  <input type="hidden" name="action"     value="cancel">
                  <button class="btn btn-warn btn-sm"
                          onclick="return confirm('Cancel this booking?')">✕ Cancel</button>
                </form>
              <?php endif; ?>
              <form method="POST">
                <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                <input type="hidden" name="action"     value="delete">
                <button class="btn btn-danger btn-sm"
                        onclick="return confirm('Permanently delete this booking?')">🗑️</button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require VIEW_PATH . '/layouts/main_end.php'; ?>