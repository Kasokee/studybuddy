<?php
/**
 * PrivacyConsentModel – privacy_consent table operations
 * Track user privacy consent and data handling agreements aligned with NPC
 */

class PrivacyConsentModel
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Record consent for a user
     */
    public function recordConsent(
        int $userId,
        string $consentType,
        bool $consentGiven,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): int {
        $consentType = $this->db->escape($consentType);
        $ipAddress = $ipAddress ? $this->db->escape($ipAddress) : 'NULL';
        $userAgent = $userAgent ? $this->db->escape($userAgent) : 'NULL';
        
        // Delete existing consent of same type first (to keep it updated)
        $this->db->query(
            "DELETE FROM privacy_consent WHERE user_id = $userId AND consent_type = '$consentType'"
        );
        
        $ipClause = $ipAddress !== 'NULL' ? "'" . substr($ipAddress, 1, -1) . "'" : 'NULL';
        $agentClause = $userAgent !== 'NULL' ? "'" . substr($userAgent, 1, -1) . "'" : 'NULL';
        
        $this->db->query(
            "INSERT INTO privacy_consent (user_id, consent_type, consent_given, ip_address, user_agent)
             VALUES ($userId, '$consentType', " . ($consentGiven ? '1' : '0') . ", $ipClause, $agentClause)"
        );
        return (int) $this->db->insert_id;
    }

    /**
     * Get consent status for a user
     */
    public function getByUser(int $userId): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM privacy_consent 
             WHERE user_id = $userId
             ORDER BY consented_at DESC"
        );
    }

    /**
     * Check if user has given consent for a specific type
     */
    public function hasConsent(int $userId, string $consentType): bool
    {
        $consentType = $this->db->escape($consentType);
        
        $result = $this->db->fetchOne(
            "SELECT consent_given FROM privacy_consent 
             WHERE user_id = $userId AND consent_type = '$consentType'"
        );
        
        return $result ? (bool) $result['consent_given'] : false;
    }

    /**
     * Get all consent records for a user
     */
    public function getConsentStatus(int $userId): array
    {
        return $this->db->fetchAll(
            "SELECT consent_type, consent_given, consented_at 
             FROM privacy_consent 
             WHERE user_id = $userId
             ORDER BY consented_at DESC"
        );
    }

    /**
     * Check if user has all required consents
     */
    public function hasAllRequiredConsents(int $userId, array $requiredTypes): bool
    {
        foreach ($requiredTypes as $type) {
            if (!$this->hasConsent($userId, $type)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Get consent history for audit purposes
     */
    public function getAuditLog(int $userId): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM privacy_consent 
             WHERE user_id = $userId
             ORDER BY consented_at DESC"
        );
    }

    /**
     * Export user's consent records (for data export requests)
     */
    public function exportUserConsents(int $userId): array
    {
        return $this->db->fetchAll(
            "SELECT consent_type, consent_given, consented_at, ip_address 
             FROM privacy_consent 
             WHERE user_id = $userId
             ORDER BY consented_at DESC"
        );
    }

    /**
     * Revoke consent for a user (GDPR/NPC compliance)
     */
    public function revokeConsent(int $userId, string $consentType): bool
    {
        $consentType = $this->db->escape($consentType);
        
        return (bool) $this->db->query(
            "UPDATE privacy_consent 
             SET consent_given = 0 
             WHERE user_id = $userId AND consent_type = '$consentType'"
        );
    }

    /**
     * Get aggregated consent statistics
     */
    public function getConsentStats(): array
    {
        return $this->db->fetchOne(
            "SELECT 
                consent_type,
                COUNT(*) as total_users,
                SUM(CASE WHEN consent_given = 1 THEN 1 ELSE 0 END) as consented,
                ROUND(
                    SUM(CASE WHEN consent_given = 1 THEN 1 ELSE 0 END) * 100.0 / COUNT(*),
                    2
                ) as consent_percentage
             FROM privacy_consent
             GROUP BY consent_type"
        );
    }

    /**
     * Get users who haven't given required consent
     */
    public function getNoncompliantUsers(string $requiredConsentType): array
    {
        $consentType = $this->db->escape($requiredConsentType);
        
        return $this->db->fetchAll(
            "SELECT u.id, u.name, u.email, u.role, u.created_at
             FROM users u
             WHERE u.id NOT IN (
                SELECT DISTINCT user_id FROM privacy_consent 
                WHERE consent_type = '$consentType' AND consent_given = 1
             )
             ORDER BY u.created_at DESC"
        );
    }

    /**
     * Log a data processing activity (for compliance audit trail)
     */
    public function findById(int $consentId): ?array
    {
        return $this->db->fetchOne(
            "SELECT * FROM privacy_consent WHERE id = $consentId"
        );
    }

    /**
     * Delete consent record (for user deletion requests - GDPR/NPC)
     */
    public function deleteConsents(int $userId): bool
    {
        return (bool) $this->db->query(
            "DELETE FROM privacy_consent WHERE user_id = $userId"
        );
    }
}
