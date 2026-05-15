<?php
/**
 * API endpoint for notifications
 * Handles fetching notifications for the current user
 */

require_once dirname(__DIR__, 4) . '/studybuddy/app/helpers/bootstrap.php';

// Only allow authenticated users
if (!Auth::check()) {
    http_response_code(401);
    die(json_encode(['error' => 'Unauthorized']));
}

$notificationModel = new NotificationModel();
$userId = Auth::id();

$action = $_GET['action'] ?? 'get';

header('Content-Type: application/json');

switch ($action) {
    case 'get':
        // Get all notifications for the user
        $unreadOnly = isset($_GET['unread']) && $_GET['unread'] === '1';
        $notifications = $notificationModel->getForUser($userId, $unreadOnly);
        echo json_encode(['success' => true, 'notifications' => $notifications]);
        break;

    case 'count':
        // Get unread notification count
        $count = $notificationModel->getUnreadCount($userId);
        echo json_encode(['success' => true, 'unread_count' => $count]);
        break;

    case 'mark_read':
        // Mark a notification as read
        if (!isset($_POST['notification_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'notification_id required']);
            break;
        }
        
        $notificationId = intval($_POST['notification_id']);
        $success = $notificationModel->markAsRead($notificationId);
        echo json_encode(['success' => $success]);
        break;

    case 'mark_all_read':
        // Mark all notifications as read
        $success = $notificationModel->markAllAsRead($userId);
        echo json_encode(['success' => $success]);
        break;

    case 'delete':
        // Delete a notification
        if (!isset($_POST['notification_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'notification_id required']);
            break;
        }
        
        $notificationId = intval($_POST['notification_id']);
        $success = $notificationModel->delete($notificationId);
        echo json_encode(['success' => $success]);
        break;

    case 'get_by_type':
        // Get notifications by type
        if (!isset($_GET['type'])) {
            http_response_code(400);
            echo json_encode(['error' => 'type required']);
            break;
        }
        
        $type = $_GET['type'];
        $notifications = $notificationModel->getByType($userId, $type);
        echo json_encode(['success' => true, 'notifications' => $notifications]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
}
