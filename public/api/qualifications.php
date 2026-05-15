<?php
/**
 * API endpoint for tutor qualifications and verification
 * Admin manages tutor qualifications and verification status
 */

require_once dirname(__DIR__, 4) . '/studybuddy/app/helpers/bootstrap.php';

// Tutors can submit, admins can verify
Auth::require('tutor|admin');

$qualificationModel = new TutorQualificationModel();
$tutorModel = new TutorModel();
$notificationModel = new NotificationModel();
$userId = Auth::id();

$action = $_GET['action'] ?? 'get';

header('Content-Type: application/json');

$userModel = new UserModel();
$user = $userModel->findById($userId);
$isAdmin = $user['role'] === 'admin';

switch ($action) {
    case 'add':
        // Add a qualification (tutor action)
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
        }
        
        Auth::require('tutor');
        
        $qualification = isset($_POST['qualification']) ? trim($_POST['qualification']) : '';
        $description = isset($_POST['description']) ? trim($_POST['description']) : '';
        
        if (empty($qualification)) {
            http_response_code(400);
            echo json_encode(['error' => 'Qualification required']);
            break;
        }
        
        // Get tutor record
        $tutor = $tutorModel->findByUserId($userId);
        if (!$tutor) {
            http_response_code(403);
            echo json_encode(['error' => 'Tutor record not found']);
            break;
        }
        
        $qualId = $qualificationModel->add($tutor['id'], $qualification, $description);
        
        // Notify admin
        $admins = $userModel->getAll('admin');
        foreach ($admins as $admin) {
            $notificationModel->create(
                $admin['id'],
                'qualification_submitted',
                'New Tutor Qualification',
                'A tutor has submitted a new qualification for verification.',
                null,
                url('pages/admin/tutors.php')
            );
        }
        
        echo json_encode(['success' => true, 'qualification_id' => $qualId]);
        break;

    case 'get_tutor_qualifications':
        // Get all qualifications for a tutor
        if (!isset($_GET['tutor_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'tutor_id required']);
            break;
        }
        
        $tutorId = intval($_GET['tutor_id']);
        $qualifications = $qualificationModel->getByTutor($tutorId);
        
        echo json_encode(['success' => true, 'qualifications' => $qualifications]);
        break;

    case 'get_verified':
        // Get verified qualifications for a tutor (public display)
        if (!isset($_GET['tutor_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'tutor_id required']);
            break;
        }
        
        $tutorId = intval($_GET['tutor_id']);
        $qualifications = $qualificationModel->getVerified($tutorId);
        
        echo json_encode(['success' => true, 'qualifications' => $qualifications]);
        break;

    case 'get_pending':
        // Get pending qualifications for admin review
        Auth::require('admin');
        
        $pending = $qualificationModel->getPending();
        echo json_encode(['success' => true, 'pending' => $pending]);
        break;

    case 'verify':
        // Verify a qualification (admin only)
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
        }
        
        Auth::require('admin');
        
        $qualificationId = isset($_POST['qualification_id']) ? intval($_POST['qualification_id']) : null;
        
        if (!$qualificationId) {
            http_response_code(400);
            echo json_encode(['error' => 'qualification_id required']);
            break;
        }
        
        $success = $qualificationModel->verify($qualificationId, Auth::id());
        
        if ($success) {
            $qual = $qualificationModel->findById($qualificationId);
            $tutor = $tutorModel->findById($qual['tutor_id']);
            
            // Notify tutor
            $notificationModel->create(
                $tutor['user_id'],
                'qualification_verified',
                'Qualification Verified',
                'Your qualification "' . $qual['qualification'] . '" has been verified.',
                null,
                url('pages/tutor/schedule.php')
            );
        }
        
        echo json_encode(['success' => $success]);
        break;

    case 'reject':
        // Reject a qualification (admin only)
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
        }
        
        Auth::require('admin');
        
        $qualificationId = isset($_POST['qualification_id']) ? intval($_POST['qualification_id']) : null;
        
        if (!$qualificationId) {
            http_response_code(400);
            echo json_encode(['error' => 'qualification_id required']);
            break;
        }
        
        $qual = $qualificationModel->findById($qualificationId);
        $tutor = $tutorModel->findById($qual['tutor_id']);
        
        $success = $qualificationModel->reject($qualificationId);
        
        if ($success) {
            // Notify tutor
            $notificationModel->create(
                $tutor['user_id'],
                'qualification_rejected',
                'Qualification Rejected',
                'Your qualification submission could not be verified at this time.',
                null,
                url('pages/tutor/schedule.php')
            );
        }
        
        echo json_encode(['success' => $success]);
        break;

    case 'update':
        // Update a qualification
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
        }
        
        $qualificationId = isset($_POST['qualification_id']) ? intval($_POST['qualification_id']) : null;
        $qualification = isset($_POST['qualification']) ? trim($_POST['qualification']) : '';
        $description = isset($_POST['description']) ? trim($_POST['description']) : '';
        
        if (!$qualificationId || empty($qualification)) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid parameters']);
            break;
        }
        
        $qual = $qualificationModel->findById($qualificationId);
        $tutor = $tutorModel->findById($qual['tutor_id']);
        
        // Verify ownership (tutor can only edit own qualifications)
        if ($user['role'] === 'tutor' && $tutor['user_id'] !== $userId) {
            http_response_code(403);
            echo json_encode(['error' => 'Forbidden']);
            break;
        }
        
        $success = $qualificationModel->update($qualificationId, $qualification, $description);
        echo json_encode(['success' => $success]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
}
