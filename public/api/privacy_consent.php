<?php
/**
 * API endpoint for privacy consent management
 * Aligned with National Privacy Commission (NPC) requirements
 */

require_once dirname(__DIR__, 4) . '/studybuddy/app/helpers/bootstrap.php';

$action = $_GET['action'] ?? 'get';

header('Content-Type: application/json');

if ($action === 'record' || $action === 'get' || $action === 'export' || $action === 'revoke') {
    // User-authenticated actions
    if (!Auth::check()) {
        http_response_code(401);
        die(json_encode(['error' => 'Unauthorized']));
    }
}

$privacyModel = new PrivacyConsentModel();
$userId = Auth::id();

switch ($action) {
    case 'record':
        // Record user consent
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
        }
        
        $consentType = isset($_POST['consent_type']) ? trim($_POST['consent_type']) : '';
        $consentGiven = isset($_POST['consent_given']) && $_POST['consent_given'] == '1';
        
        if (empty($consentType)) {
            http_response_code(400);
            echo json_encode(['error' => 'consent_type required']);
            break;
        }
        
        // Get IP and User-Agent for audit trail
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        
        $consentId = $privacyModel->recordConsent($userId, $consentType, $consentGiven, $ipAddress, $userAgent);
        
        echo json_encode(['success' => true, 'consent_id' => $consentId]);
        break;

    case 'get':
        // Get user's consent status
        $consents = $privacyModel->getByUser($userId);
        echo json_encode(['success' => true, 'consents' => $consents]);
        break;

    case 'check':
        // Check if user has consent for a specific type
        if (!isset($_GET['consent_type'])) {
            http_response_code(400);
            echo json_encode(['error' => 'consent_type required']);
            break;
        }
        
        $consentType = $_GET['consent_type'];
        $hasConsent = $privacyModel->hasConsent($userId, $consentType);
        
        echo json_encode([
            'success' => true,
            'consent_type' => $consentType,
            'has_consent' => $hasConsent
        ]);
        break;

    case 'check_all':
        // Check if user has all required consents
        if (!isset($_GET['required']) || empty($_GET['required'])) {
            http_response_code(400);
            echo json_encode(['error' => 'required parameter needed']);
            break;
        }
        
        $requiredTypes = explode(',', $_GET['required']);
        $hasAll = $privacyModel->hasAllRequiredConsents($userId, $requiredTypes);
        
        echo json_encode([
            'success' => true,
            'has_all_required' => $hasAll
        ]);
        break;

    case 'export':
        // Export user's consent records (GDPR/NPC compliance)
        $consents = $privacyModel->exportUserConsents($userId);
        
        // Send as downloadable JSON
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="privacy_consents_' . date('Y-m-d') . '.json"');
        
        echo json_encode([
            'user_id' => $userId,
            'exported_at' => date('Y-m-d H:i:s'),
            'consents' => $consents
        ], JSON_PRETTY_PRINT);
        break;

    case 'revoke':
        // Revoke consent for a specific type
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
        }
        
        $consentType = isset($_POST['consent_type']) ? trim($_POST['consent_type']) : '';
        
        if (empty($consentType)) {
            http_response_code(400);
            echo json_encode(['error' => 'consent_type required']);
            break;
        }
        
        $success = $privacyModel->revokeConsent($userId, $consentType);
        echo json_encode(['success' => $success]);
        break;

    case 'get_stats':
        // Get consent statistics (admin only)
        Auth::require('admin');
        
        $stats = $privacyModel->getConsentStats();
        echo json_encode(['success' => true, 'stats' => $stats]);
        break;

    case 'get_noncompliant':
        // Get users who haven't given required consent (admin only)
        Auth::require('admin');
        
        if (!isset($_GET['consent_type'])) {
            http_response_code(400);
            echo json_encode(['error' => 'consent_type required']);
            break;
        }
        
        $consentType = $_GET['consent_type'];
        $users = $privacyModel->getNoncompliantUsers($consentType);
        
        echo json_encode(['success' => true, 'noncompliant_users' => $users]);
        break;

    case 'audit_log':
        // Get audit log for a user (admin only)
        Auth::require('admin');
        
        if (!isset($_GET['user_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'user_id required']);
            break;
        }
        
        $targetUserId = intval($_GET['user_id']);
        $auditLog = $privacyModel->getAuditLog($targetUserId);
        
        echo json_encode(['success' => true, 'audit_log' => $auditLog]);
        break;

    case 'delete_consents':
        // Delete all consent records for a user (admin only - for GDPR/NPC data deletion)
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
        }
        
        Auth::require('admin');
        
        $targetUserId = isset($_POST['user_id']) ? intval($_POST['user_id']) : null;
        
        if (!$targetUserId) {
            http_response_code(400);
            echo json_encode(['error' => 'user_id required']);
            break;
        }
        
        $success = $privacyModel->deleteConsents($targetUserId);
        echo json_encode(['success' => $success]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
}
