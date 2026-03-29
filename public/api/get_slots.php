<?php
/**
 * API: GET /api/get_slots.php?tutor_id=N
 * Returns JSON array of open availability slots for a tutor.
 * Used by the booking form's dynamic slot loader.
 */

require_once dirname(__DIR__, 2) . '/studybuddy/app/helpers/bootstrap.php';

header('Content-Type: application/json');

// Must be authenticated
if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$tutorId = intval($_GET['tutor_id'] ?? 0);
if (!$tutorId) {
    echo json_encode([]);
    exit;
}

$availModel = new AvailabilityModel();
$slots      = $availModel->getOpenByTutor($tutorId);

$result = array_map(fn($s) => [
    'id'    => $s['id'],
    'label' => fDate($s['date']) . ' (' . fDay($s['date']) . ')'
             . ' · ' . fTime($s['start_time']) . '–' . fTime($s['end_time'])
             . ' · ' . $s['mode'],
], $slots);

echo json_encode($result);