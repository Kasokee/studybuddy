<?php
/**
 * API endpoint for booking rescheduling
 * Handles rescheduling requests between students and tutors
 */

require_once dirname(__DIR__, 4) . '/studybuddy/app/helpers/bootstrap.php';

Auth::require('student|tutor');

$rescheduleModel = new BookingRescheduleModel();
$bookingModel = new BookingModel();
$notificationModel = new NotificationModel();
$userId = Auth::id();

$action = $_GET['action'] ?? 'get';

header('Content-Type: application/json');

switch ($action) {
    case 'request':
        // Request to reschedule a booking
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
        }
        
        $bookingId = isset($_POST['booking_id']) ? intval($_POST['booking_id']) : null;
        $newAvailabilityId = isset($_POST['new_availability_id']) ? intval($_POST['new_availability_id']) : null;
        $reason = isset($_POST['reason']) ? trim($_POST['reason']) : '';
        
        if (!$bookingId) {
            http_response_code(400);
            echo json_encode(['error' => 'booking_id required']);
            break;
        }
        
        $booking = $bookingModel->findById($bookingId);
        if (!$booking) {
            http_response_code(404);
            echo json_encode(['error' => 'Booking not found']);
            break;
        }
        
        // Verify user owns this booking
        $userModel = new UserModel();
        $user = $userModel->findById($userId);
        $isStudent = $user['role'] === 'student' && $booking['student_id'] === $userId;
        $isTutor = $user['role'] === 'tutor' && $booking['tutor_id'] === $userId;
        
        if (!$isStudent && !$isTutor) {
            http_response_code(403);
            echo json_encode(['error' => 'Forbidden']);
            break;
        }
        
        $rescheduleId = $rescheduleModel->request(
            $bookingId,
            $newAvailabilityId,
            $userId,
            $reason,
            $booking['availability_id']
        );
        
        // Send notification to the other party
        $otherUserId = $isStudent ? $booking['tutor_id'] : $booking['student_id'];
        $notificationModel->create(
            $otherUserId,
            'reschedule_request',
            'Rescheduling Request',
            'A rescheduling request has been made for your tutoring session.',
            $bookingId,
            url('pages/admin/bookings.php')
        );
        
        echo json_encode(['success' => true, 'reschedule_id' => $rescheduleId]);
        break;

    case 'get_pending':
        // Get pending reschedule requests (admin only)
        Auth::require('admin');
        
        $pending = $rescheduleModel->getPending();
        echo json_encode(['success' => true, 'pending' => $pending]);
        break;

    case 'approve':
        // Approve a reschedule request (admin only)
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
        }
        
        Auth::require('admin');
        
        $rescheduleId = isset($_POST['reschedule_id']) ? intval($_POST['reschedule_id']) : null;
        
        if (!$rescheduleId) {
            http_response_code(400);
            echo json_encode(['error' => 'reschedule_id required']);
            break;
        }
        
        $success = $rescheduleModel->approve($rescheduleId);
        
        if ($success) {
            // Send notifications
            $rescue = $rescheduleModel->findById($rescheduleId);
            $booking = $bookingModel->findById($rescue['booking_id']);
            
            $notificationModel->create(
                $booking['student_id'],
                'reschedule_approved',
                'Rescheduling Approved',
                'Your rescheduling request has been approved.',
                $rescue['booking_id']
            );
            
            $notificationModel->create(
                $booking['tutor_id'],
                'reschedule_approved',
                'Rescheduling Approved',
                'A rescheduling request has been approved.',
                $rescue['booking_id']
            );
        }
        
        echo json_encode(['success' => $success]);
        break;

    case 'reject':
        // Reject a reschedule request (admin only)
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
        }
        
        Auth::require('admin');
        
        $rescheduleId = isset($_POST['reschedule_id']) ? intval($_POST['reschedule_id']) : null;
        
        if (!$rescheduleId) {
            http_response_code(400);
            echo json_encode(['error' => 'reschedule_id required']);
            break;
        }
        
        $success = $rescheduleModel->reject($rescheduleId);
        
        if ($success) {
            $rescue = $rescheduleModel->findById($rescheduleId);
            $booking = $bookingModel->findById($rescue['booking_id']);
            
            $notificationModel->create(
                $booking['student_id'],
                'reschedule_rejected',
                'Rescheduling Rejected',
                'Your rescheduling request has been rejected.',
                $rescue['booking_id']
            );
        }
        
        echo json_encode(['success' => $success]);
        break;

    case 'get_history':
        // Get reschedule history for a booking
        if (!isset($_GET['booking_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'booking_id required']);
            break;
        }
        
        $bookingId = intval($_GET['booking_id']);
        $history = $rescheduleModel->getHistory($bookingId);
        
        echo json_encode(['success' => true, 'history' => $history]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
}
