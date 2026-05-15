<?php
/**
 * API endpoint for messages
 * Handles direct messaging between students and tutors
 */

require_once dirname(__DIR__, 4) . '/studybuddy/app/helpers/bootstrap.php';

// Only allow authenticated users
if (!Auth::check()) {
    http_response_code(401);
    die(json_encode(['error' => 'Unauthorized']));
}

$messageModel = new MessageModel();
$userId = Auth::id();

$action = $_GET['action'] ?? 'get';

header('Content-Type: application/json');

switch ($action) {
    case 'get_contacts':
        // Get list of contacts (distinct users messaged with)
        $contacts = $messageModel->getContacts($userId);
        echo json_encode(['success' => true, 'contacts' => $contacts]);
        break;

    case 'get_conversation':
        // Get conversation between two users
        if (!isset($_GET['other_user_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'other_user_id required']);
            break;
        }
        
        $otherUserId = intval($_GET['other_user_id']);
        $bookingId = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : null;
        
        $messages = $messageModel->getConversation($userId, $otherUserId, $bookingId);
        echo json_encode(['success' => true, 'messages' => $messages]);
        break;

    case 'send':
        // Send a message
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
        }
        
        $toUserId = isset($_POST['to_user_id']) ? intval($_POST['to_user_id']) : null;
        $message = isset($_POST['message']) ? trim($_POST['message']) : '';
        $subject = isset($_POST['subject']) ? trim($_POST['subject']) : '';
        $bookingId = isset($_POST['booking_id']) ? intval($_POST['booking_id']) : null;
        
        if (!$toUserId || empty($message)) {
            http_response_code(400);
            echo json_encode(['error' => 'to_user_id and message required']);
            break;
        }
        
        $messageId = $messageModel->send($userId, $toUserId, $message, $subject, $bookingId);
        echo json_encode(['success' => true, 'message_id' => $messageId]);
        break;

    case 'mark_read':
        // Mark a message as read
        if (!isset($_POST['message_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'message_id required']);
            break;
        }
        
        $messageId = intval($_POST['message_id']);
        $success = $messageModel->markAsRead($messageId);
        echo json_encode(['success' => $success]);
        break;

    case 'mark_conversation_read':
        // Mark all messages in conversation as read
        if (!isset($_POST['other_user_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'other_user_id required']);
            break;
        }
        
        $otherUserId = intval($_POST['other_user_id']);
        $success = $messageModel->markConversationAsRead($userId, $otherUserId);
        echo json_encode(['success' => $success]);
        break;

    case 'unread_count':
        // Get unread message count
        $count = $messageModel->getUnreadCount($userId);
        echo json_encode(['success' => true, 'unread_count' => $count]);
        break;

    case 'delete':
        // Delete a message
        if (!isset($_POST['message_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'message_id required']);
            break;
        }
        
        $messageId = intval($_POST['message_id']);
        $success = $messageModel->delete($messageId);
        echo json_encode(['success' => $success]);
        break;

    case 'get_by_booking':
        // Get all messages for a booking
        if (!isset($_GET['booking_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'booking_id required']);
            break;
        }
        
        $bookingId = intval($_GET['booking_id']);
        $messages = $messageModel->getByBooking($bookingId);
        echo json_encode(['success' => true, 'messages' => $messages]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
}
