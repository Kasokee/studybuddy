<?php
/**
 * API endpoint for waitlist management
 * Handles student waitlist requests when no tutors available
 */

require_once dirname(__DIR__, 4) . '/studybuddy/app/helpers/bootstrap.php';

// Only allow authenticated users
if (!Auth::check()) {
    http_response_code(401);
    die(json_encode(['error' => 'Unauthorized']));
}

$waitlistModel = new WaitlistModel();
$userId = Auth::id();

$action = $_GET['action'] ?? 'get';

header('Content-Type: application/json');

switch ($action) {
    case 'add':
        // Add to waitlist
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
        }
        
        $subject = isset($_POST['subject']) ? trim($_POST['subject']) : '';
        $preferredDate = isset($_POST['preferred_date']) ? $_POST['preferred_date'] : null;
        $preferredStartTime = isset($_POST['preferred_start_time']) ? $_POST['preferred_start_time'] : null;
        $preferredEndTime = isset($_POST['preferred_end_time']) ? $_POST['preferred_end_time'] : null;
        $mode = isset($_POST['mode']) ? $_POST['mode'] : 'Online';
        $notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';
        
        if (empty($subject)) {
            http_response_code(400);
            echo json_encode(['error' => 'Subject required']);
            break;
        }
        
        // Check if already on waitlist for this subject
        if ($waitlistModel->isDuplicate($userId, $subject)) {
            http_response_code(409);
            echo json_encode(['error' => 'Already on waitlist for this subject']);
            break;
        }
        
        $waitlistId = $waitlistModel->add(
            $userId,
            $subject,
            $preferredDate,
            $preferredStartTime,
            $preferredEndTime,
            $mode,
            $notes
        );
        
        echo json_encode(['success' => true, 'waitlist_id' => $waitlistId]);
        break;

    case 'get_my_entries':
        // Get user's waitlist entries
        $entries = $waitlistModel->getByStudent($userId);
        echo json_encode(['success' => true, 'entries' => $entries]);
        break;

    case 'cancel':
        // Cancel a waitlist entry
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
        }
        
        $waitlistId = isset($_POST['waitlist_id']) ? intval($_POST['waitlist_id']) : null;
        
        if (!$waitlistId) {
            http_response_code(400);
            echo json_encode(['error' => 'waitlist_id required']);
            break;
        }
        
        // Verify ownership
        $entry = $waitlistModel->findById($waitlistId);
        if (!$entry || $entry['student_id'] !== $userId) {
            http_response_code(403);
            echo json_encode(['error' => 'Forbidden']);
            break;
        }
        
        $success = $waitlistModel->cancel($waitlistId);
        echo json_encode(['success' => $success]);
        break;

    case 'get_count_by_subject':
        // Get waitlist count for a subject
        if (!isset($_GET['subject'])) {
            http_response_code(400);
            echo json_encode(['error' => 'subject required']);
            break;
        }
        
        $subject = $_GET['subject'];
        $count = $waitlistModel->getCountBySubject($subject);
        
        echo json_encode(['success' => true, 'waitlist_count' => $count]);
        break;

    case 'update':
        // Update a waitlist entry
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
        }
        
        $waitlistId = isset($_POST['waitlist_id']) ? intval($_POST['waitlist_id']) : null;
        $subject = isset($_POST['subject']) ? trim($_POST['subject']) : '';
        $preferredDate = isset($_POST['preferred_date']) ? $_POST['preferred_date'] : null;
        $preferredStartTime = isset($_POST['preferred_start_time']) ? $_POST['preferred_start_time'] : null;
        $preferredEndTime = isset($_POST['preferred_end_time']) ? $_POST['preferred_end_time'] : null;
        $notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';
        
        if (!$waitlistId || empty($subject)) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid parameters']);
            break;
        }
        
        // Verify ownership
        $entry = $waitlistModel->findById($waitlistId);
        if (!$entry || $entry['student_id'] !== $userId) {
            http_response_code(403);
            echo json_encode(['error' => 'Forbidden']);
            break;
        }
        
        $success = $waitlistModel->update(
            $waitlistId,
            $subject,
            $preferredDate,
            $preferredStartTime,
            $preferredEndTime,
            $notes
        );
        
        echo json_encode(['success' => $success]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
}
