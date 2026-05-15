<?php
/**
 * API endpoint for attendance logging
 * Admin logs student and tutor attendance
 */

require_once dirname(__DIR__, 4) . '/studybuddy/app/helpers/bootstrap.php';

Auth::require('admin');

$attendanceModel = new AttendanceModel();
$bookingModel = new BookingModel();
$notificationModel = new NotificationModel();

$action = $_GET['action'] ?? 'get';

header('Content-Type: application/json');

switch ($action) {
    case 'log':
        // Log attendance for a booking
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
        }
        
        $bookingId = isset($_POST['booking_id']) ? intval($_POST['booking_id']) : null;
        $status = isset($_POST['status']) ? $_POST['status'] : '';
        $notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';
        
        if (!$bookingId || !in_array($status, ['attended', 'absent', 'rescheduled'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid parameters']);
            break;
        }
        
        // Check if already logged
        if ($attendanceModel->isLogged($bookingId)) {
            http_response_code(409);
            echo json_encode(['error' => 'Attendance already logged for this booking']);
            break;
        }
        
        $booking = $bookingModel->findById($bookingId);
        if (!$booking) {
            http_response_code(404);
            echo json_encode(['error' => 'Booking not found']);
            break;
        }
        
        $attendanceId = $attendanceModel->logAttendance($bookingId, Auth::id(), $status, $notes);
        
        // Send notification to student
        $notificationModel->create(
            $booking['student_id'],
            'attendance',
            'Session Attendance Recorded',
            'Your tutoring session attendance has been logged.',
            $bookingId,
            url('pages/student/bookings.php')
        );
        
        echo json_encode(['success' => true, 'attendance_id' => $attendanceId]);
        break;

    case 'get_pending':
        // Get bookings awaiting attendance logging
        $bookings = $bookingModel->getAwaitingAttendanceLogging();
        echo json_encode(['success' => true, 'pending' => $bookings]);
        break;

    case 'get_by_booking':
        // Get attendance record for a booking
        if (!isset($_GET['booking_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'booking_id required']);
            break;
        }
        
        $bookingId = intval($_GET['booking_id']);
        $record = $attendanceModel->getByBooking($bookingId);
        
        echo json_encode(['success' => true, 'attendance' => $record]);
        break;

    case 'get_tutor_stats':
        // Get attendance statistics for a tutor
        if (!isset($_GET['tutor_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'tutor_id required']);
            break;
        }
        
        $tutorId = intval($_GET['tutor_id']);
        $stats = $attendanceModel->getTutorStats($tutorId);
        
        echo json_encode(['success' => true, 'stats' => $stats]);
        break;

    case 'get_student_stats':
        // Get attendance statistics for a student
        if (!isset($_GET['student_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'student_id required']);
            break;
        }
        
        $studentId = intval($_GET['student_id']);
        $stats = $attendanceModel->getStudentStats($studentId);
        
        echo json_encode(['success' => true, 'stats' => $stats]);
        break;

    case 'update':
        // Update an attendance record
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
        }
        
        $attendanceId = isset($_POST['attendance_id']) ? intval($_POST['attendance_id']) : null;
        $status = isset($_POST['status']) ? $_POST['status'] : '';
        $notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';
        
        if (!$attendanceId || !in_array($status, ['attended', 'absent', 'rescheduled'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid parameters']);
            break;
        }
        
        $success = $attendanceModel->update($attendanceId, $status, $notes);
        echo json_encode(['success' => $success]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
}
