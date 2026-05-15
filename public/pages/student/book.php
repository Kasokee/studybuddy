<?php
require_once dirname(__DIR__, 4) . '/studybuddy/app/helpers/bootstrap.php';
Auth::require('student');

$studentId    = Auth::id();
$tutorModel   = new TutorModel();
$availModel   = new AvailabilityModel();
$bookingModel = new BookingModel();

$preTutor = intval($_GET['tutor'] ?? 0);
$preSlot  = intval($_GET['slot']  ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tutorId  = intval($_POST['tutor_id']        ?? 0);
    $slotId   = intval($_POST['availability_id'] ?? 0);
    $notes    = trim($_POST['notes']             ?? '');

    if (!$tutorId || !$slotId) {
        setFlash('error', 'Please select a tutor and a time slot.');
    } else {
        $slot = $availModel->findById($slotId);

        if (!$slot || $slot['status'] !== 'open' || strtotime($slot['date']) < strtotime('today')) {
            setFlash('error', 'This slot is no longer available. Please choose another.');
        } elseif ($bookingModel->isDuplicate($studentId, $slotId)) {
            setFlash('error', 'You already have an active booking for this slot.');
        } else {
            $db = Database::getInstance();
            $db->beginTransaction();
            try {
                $bookingModel->create($studentId, $tutorId, $slotId, $notes);
                $availModel->markReserved($slotId);
                $db->commit();
                setFlash('success', 'Booking submitted! Waiting for tutor approval.');
                Auth::redirect(BASE_URL . '/pages/student/bookings.php');
            } catch (Exception $e) {
                $db->rollback();
                setFlash('error', 'Booking failed. Please try again.');
            }
        }
    }
    Auth::redirect(BASE_URL . '/pages/student/book.php' . ($preTutor ? "?tutor=$preTutor" : ''));
}

$allTutors = $tutorModel->getAll();
$preSlots  = $preTutor ? $availModel->getOpenByTutor($preTutor) : [];

$pageTitle = 'Book a Session';
$activeNav = 'book';
require VIEW_PATH . '/layouts/main.php';
?>

<?php renderFlash(); ?>

<div class="grid-2" style="align-items:start">
  <div class="card">
    <div class="card-title" style="margin-bottom:18px"><i class="fa fa-calendar" aria-hidden="true"></i> Book a Tutoring Session</div>

    <form method="POST" id="bookForm">
      <div class="form-group">
        <label for="tutor_id">Select Tutor <span style="color:var(--danger)">*</span></label>
        <select id="tutor_id" name="tutor_id" class="form-control"
                onchange="loadSlots(this.value)" required>
          <option value="">— Choose a tutor —</option>
          <?php foreach ($allTutors as $t): ?>
          <option value="<?= $t['tutor_id'] ?>"
                  <?= $preTutor == $t['tutor_id'] ? 'selected' : '' ?>>
            <?= e($t['name']) ?> · <?= e($t['subject']) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="availability_id">Time Slot <span style="color:var(--danger)">*</span></label>
        <select id="availability_id" name="availability_id" class="form-control" required>
          <?php if ($preSlots): ?>
            <option value="">— Choose a time slot —</option>
            <?php foreach ($preSlots as $sl): ?>
            <option value="<?= $sl['id'] ?>" <?= $preSlot == $sl['id'] ? 'selected' : '' ?>>
              <?= fDate($sl['date']) ?> (<?= fDay($sl['date']) ?>)
              · <?= fTime($sl['start_time']) ?>–<?= fTime($sl['end_time']) ?>
              · <?= e($sl['mode']) ?>
            </option>
            <?php endforeach; ?>
          <?php else: ?>
            <option value="">— Select a tutor first —</option>
          <?php endif; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="notes">Notes / Topics <span class="text-muted">(optional)</span></label>
        <textarea id="notes" name="notes" class="form-control"
                  placeholder="e.g. Need help with quadratic equations, Chapter 5 review…"></textarea>
      </div>

      <button type="submit" class="btn btn-primary"
              style="width:100%;justify-content:center;padding:12px">
        <i class="fa fa-calendar" aria-hidden="true"></i> Confirm Booking
      </button>
    </form>
  </div>

  <div style="display:flex;flex-direction:column;gap:16px">
    <div class="card">
      <div class="card-title" style="margin-bottom:12px"><i class="fa fa-info-circle" aria-hidden="true"></i> How It Works</div>
      <ol style="padding-left:18px;font-size:13px;color:var(--text-2);line-height:2.2">
        <li>Choose a tutor from the list</li>
        <li>Pick an available time slot</li>
        <li>Add notes about what you need help with</li>
        <li>Submit — the tutor will approve your request</li>
        <li>Attend your session and ace those exams! 🎉</li>
      </ol>
    </div>
    <div class="card">
      <div class="card-title" style="margin-bottom:8px"><i class="fa fa-search" aria-hidden="true"></i> Browse First?</div>
      <p class="text-muted text-sm" style="margin-bottom:12px">
        Check profiles and full schedules before booking.
      </p>
      <a href="<?= url('pages/student/tutors.php') ?>"
         class="btn btn-ghost" style="width:100%;justify-content:center">
        View Tutor Directory
      </a>
    </div>
  </div>
</div>

<script>
const BASE = '<?= url('api/get_slots.php') ?>';
function loadSlots(tutorId) {
  const sel = document.getElementById('availability_id');
  if (!tutorId) { sel.innerHTML = '<option value="">— Select a tutor first —</option>'; return; }
  sel.innerHTML = '<option>Loading…</option>';
  fetch(BASE + '?tutor_id=' + tutorId)
    .then(r => r.json())
    .then(data => {
      sel.innerHTML = data.length
        ? '<option value="">— Choose a time slot —</option>' +
          data.map(s => `<option value="${s.id}">${s.label}</option>`).join('')
        : '<option value="">No open slots for this tutor</option>';
    })
    .catch(() => { sel.innerHTML = '<option value="">Error — please refresh</option>'; });
}
</script>

<?php require VIEW_PATH . '/layouts/main_end.php'; ?>