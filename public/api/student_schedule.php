<?php
/**
 * API endpoint for student schedules
 * Students manage their class schedules to avoid conflicts
 */

require_once dirname(__DIR__, 4) . '/studybuddy/app/helpers/bootstrap.php';

Auth::require('student');

$scheduleModel = new StudentScheduleModel();
$userId = Auth::id();

$action = $_GET['action'] ?? 'get';

header('Content-Type: application/json');

switch ($action) {
    case 'add':
        // Add a class to schedule
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
        }
        
        $className = isset($_POST['class_name']) ? trim($_POST['class_name']) : '';
        $dayOfWeek = isset($_POST['day_of_week']) ? $_POST['day_of_week'] : '';
        $startTime = isset($_POST['start_time']) ? $_POST['start_time'] : '';
        $endTime = isset($_POST['end_time']) ? $_POST['end_time'] : '';
        
        $validDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        
        if (empty($className) || !in_array($dayOfWeek, $validDays) || empty($startTime) || empty($endTime)) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid parameters']);
            break;
        }
        
        if (strtotime($startTime) >= strtotime($endTime)) {
            http_response_code(400);
            echo json_encode(['error' => 'Start time must be before end time']);
            break;
        }
        
        $scheduleId = $scheduleModel->add($userId, $className, $dayOfWeek, $startTime, $endTime);
        
        echo json_encode(['success' => true, 'schedule_id' => $scheduleId]);
        break;

    case 'get':
        // Get all classes for the student
        $schedules = $scheduleModel->getByStudent($userId);
        echo json_encode(['success' => true, 'schedules' => $schedules]);
        break;

    case 'check_conflict':
        // Check if there's a conflict with a specific time slot
        if (!isset($_GET['day_of_week']) || !isset($_GET['start_time']) || !isset($_GET['end_time'])) {
            http_response_code(400);
            echo json_encode(['error' => 'day_of_week, start_time, end_time required']);
            break;
        }
        
        $dayOfWeek = $_GET['day_of_week'];
        $startTime = $_GET['start_time'];
        $endTime = $_GET['end_time'];
        
        $hasConflict = $scheduleModel->hasConflict($userId, $dayOfWeek, $startTime, $endTime);
        $conflicts = $hasConflict ? $scheduleModel->getConflicts($userId, $dayOfWeek, $startTime, $endTime) : [];
        
        echo json_encode([
            'success' => true,
            'has_conflict' => $hasConflict,
            'conflicts' => $conflicts
        ]);
        break;

    case 'update':
        // Update a schedule entry
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
        }
        
        $scheduleId = isset($_POST['schedule_id']) ? intval($_POST['schedule_id']) : null;
        $className = isset($_POST['class_name']) ? trim($_POST['class_name']) : '';
        $dayOfWeek = isset($_POST['day_of_week']) ? $_POST['day_of_week'] : '';
        $startTime = isset($_POST['start_time']) ? $_POST['start_time'] : '';
        $endTime = isset($_POST['end_time']) ? $_POST['end_time'] : '';
        
        $validDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        
        if (!$scheduleId || empty($className) || !in_array($dayOfWeek, $validDays) || empty($startTime) || empty($endTime)) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid parameters']);
            break;
        }
        
        // Verify ownership
        $schedule = $scheduleModel->findById($scheduleId);
        if (!$schedule || $schedule['student_id'] !== $userId) {
            http_response_code(403);
            echo json_encode(['error' => 'Forbidden']);
            break;
        }
        
        if (strtotime($startTime) >= strtotime($endTime)) {
            http_response_code(400);
            echo json_encode(['error' => 'Start time must be before end time']);
            break;
        }
        
        $success = $scheduleModel->update($scheduleId, $className, $dayOfWeek, $startTime, $endTime);
        echo json_encode(['success' => $success]);
        break;

    case 'delete':
        // Delete a schedule entry
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
        }
        
        $scheduleId = isset($_POST['schedule_id']) ? intval($_POST['schedule_id']) : null;
        
        if (!$scheduleId) {
            http_response_code(400);
            echo json_encode(['error' => 'schedule_id required']);
            break;
        }
        
        // Verify ownership
        $schedule = $scheduleModel->findById($scheduleId);
        if (!$schedule || $schedule['student_id'] !== $userId) {
            http_response_code(403);
            echo json_encode(['error' => 'Forbidden']);
            break;
        }
        
        $success = $scheduleModel->delete($scheduleId);
        echo json_encode(['success' => $success]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
}
