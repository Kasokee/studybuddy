<?php
require_once dirname(__DIR__, 4) . '/studybuddy/app/helpers/bootstrap.php';
Auth::require('tutor');

$userId      = Auth::id();
$tutorModel  = new TutorModel();
$availModel  = new AvailabilityModel();
$bookingModel= new BookingModel();

$tutor   = $tutorModel->findByUserId($userId);
if (!$tutor) { Auth::redirect(BASE_URL . '/pages/tutor/dashboard.php'); }
$tutorId = (int) $tutor['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookingId = intval($_POST['booking_id'] ?? 0);
    $action    = $_POST['action'] ?? '';

    if ($action === 'approve') {
        $bookingModel->updateStatus($bookingId, 'approved');
        setFlash('success', 'Booking approved!');

    } elseif ($action === 'reject') {
        $availId = $bookingModel->rejectByTutor($bookingId, $tutorId);
        if ($availId) {
            $availModel->markOpen($availId);
            setFlash('success', 'Booking rejected and slot reopened.');
        } else {
            setFlash('error', 'Could not reject this booking.');
        }

    } elseif ($action === 'complete') {
        $bookingModel->updateStatus($bookingId, 'completed');
        setFlash('success', 'Session marked as completed! 🏁');
    }

    $qs = $_GET['status'] ? '?status=' . urlencode($_GET['status']) : '';
    Auth::redirect(BASE_URL . '/pages/tutor/sessions.php' . $qs);
}

$statusFilter  = $_GET['status'] ?? '';
$validStatuses = ['pending', 'approved', 'completed', 'cancelled'];
$filter        = in_array($statusFilter, $validStatuses, true) ? $statusFilter : null;
$bookings      = $bookingModel->getByTutor($tutorId, $filter);

$statusTabs = ['' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];

$pageTitle = 'Sessions';
$activeNav = 'sessions';
require VIEW_PATH . '/layouts/main.php';
?>

<?php renderFlash(); ?>

<div class="flex-between mb-3">
  <div>
    <div class="card-title" style="font-size:16px">Session Requests</div>
    <div class="text-muted text-sm">Manage student booking requests</div>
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
        <tr><th>Student</th><th>Email</th><th>Date</th><th>Time</th><th>Mode</th><th>Notes</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if (empty($bookings)): ?>
          <tr><td colspan="8">
            <div class="empty">
              <div class="empty-icon"><i class="fa fa-inbox" aria-hidden="true"></i></div>
              <h3>No sessions found</h3>
              <p>Add availability slots to receive booking requests.</p>
            </div>
          </td></tr>
        <?php endif; ?>
        <?php foreach ($bookings as $b): ?>
        <tr>
          <td class="fw-600"><?= e($b['student_name']) ?></td>
          <td class="text-muted text-sm"><?= e($b['student_email']) ?></td>
          <td>
            <?= fDate($b['date']) ?><br>
            <span class="text-muted text-sm"><?= fDay($b['date']) ?></span>
          </td>
          <td>
            <?= fTime($b['start_time']) ?><br>
            <span class="text-muted text-sm">to <?= fTime($b['end_time']) ?></span>
          </td>
          <td><?= badge($b['mode']) ?></td>
          <td style="max-width:130px;font-size:12px;color:var(--text-2)">
            <?= $b['notes'] ? e(truncate($b['notes'], 60)) : '—' ?>
          </td>
          <td><?= badge($b['status']) ?></td>
          <td>
            <div class="actions">
              <?php if ($b['status'] === 'pending'): ?>
                <form method="POST">
                  <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                  <input type="hidden" name="action"     value="approve">
                  <button class="btn btn-success btn-sm"><i class="fa fa-check" aria-hidden="true"></i> Approve</button>
                </form>
                <form method="POST">
                  <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                  <input type="hidden" name="action"     value="reject">
                  <button class="btn btn-danger btn-sm"
                          onclick="return confirm('Reject this booking?')"><i class="fa fa-times" aria-hidden="true"></i> Reject</button>
                </form>
              <?php elseif ($b['status'] === 'approved'): ?>
                <form method="POST">
                  <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                  <input type="hidden" name="action"     value="complete">
                  <button class="btn btn-primary btn-sm"><i class="fa fa-flag" aria-hidden="true"></i> Complete</button>
                </form>
              <?php else: ?>
                <span class="text-muted text-sm">—</span>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require VIEW_PATH . '/layouts/main_end.php'; ?>