<?php
/**
 * NotificationModel – notifications table operations
 * Generic notification system for reminders and updates
 */

class NotificationModel
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Create a new notification
     */
    public function create(
        int $userId,
        string $type,
        string $title,
        string $message = '',
        ?int $bookingId = null,
        string $actionUrl = '',
        ?string $expiresAt = null
    ): int {
        $type = $this->db->escape($type);
        $title = $this->db->escape($title);
        $message = $this->db->escape($message);
        $actionUrl = $this->db->escape($actionUrl);
        
        $expiresAtClause = $expiresAt ? "'" . $this->db->escape($expiresAt) . "'" : 'NULL';
        
        $this->db->query(
            "INSERT INTO notifications (user_id, notification_type, title, message, related_booking_id, action_url, expires_at)
             VALUES ($userId, '$type', '$title', '$message', " . ($bookingId ? $bookingId : 'NULL') . ", '$actionUrl', $expiresAtClause)"
        );
        return (int) $this->db->insert_id;
    }

    /**
     * Get all notifications for a user
     */
    public function getForUser(int $userId, bool $unreadOnly = false): array
    {
        $where = $unreadOnly ? "AND is_read = 0" : '';
        
        return $this->db->fetchAll(
            "SELECT * FROM notifications 
             WHERE user_id = $userId $where
             AND (expires_at IS NULL OR expires_at > NOW())
             ORDER BY created_at DESC"
        );
    }

    /**
     * Get unread notification count
     */
    public function getUnreadCount(int $userId): int
    {
        return (int) $this->db->count(
            "SELECT COUNT(*) FROM notifications 
             WHERE user_id = $userId AND is_read = 0 
             AND (expires_at IS NULL OR expires_at > NOW())"
        );
    }

    /**
     * Mark notification as read
     */
    public function markAsRead(int $notificationId): bool
    {
        return (bool) $this->db->query(
            "UPDATE notifications SET is_read = 1 WHERE id = $notificationId"
        );
    }

    /**
     * Mark all notifications as read for a user
     */
    public function markAllAsRead(int $userId): bool
    {
        return (bool) $this->db->query(
            "UPDATE notifications SET is_read = 1 WHERE user_id = $userId"
        );
    }

    /**
     * Get a specific notification
     */
    public function findById(int $notificationId): ?array
    {
        return $this->db->fetchOne(
            "SELECT * FROM notifications WHERE id = $notificationId"
        );
    }

    /**
     * Delete a notification
     */
    public function delete(int $notificationId): bool
    {
        return (bool) $this->db->query("DELETE FROM notifications WHERE id = $notificationId");
    }

    /**
     * Get notifications by type for a user
     */
    public function getByType(int $userId, string $type): array
    {
        $type = $this->db->escape($type);
        
        return $this->db->fetchAll(
            "SELECT * FROM notifications 
             WHERE user_id = $userId AND notification_type = '$type'
             AND (expires_at IS NULL OR expires_at > NOW())
             ORDER BY created_at DESC"
        );
    }

    /**
     * Broadcast notification to multiple users
     */
    public function broadcast(array $userIds, string $type, string $title, string $message = '', string $actionUrl = ''): bool
    {
        if (empty($userIds)) return true;
        
        $type = $this->db->escape($type);
        $title = $this->db->escape($title);
        $message = $this->db->escape($message);
        $actionUrl = $this->db->escape($actionUrl);
        
        $userList = implode(',', array_map('intval', $userIds));
        
        return (bool) $this->db->query(
            "INSERT INTO notifications (user_id, notification_type, title, message, action_url)
             SELECT id, '$type', '$title', '$message', '$actionUrl'
             FROM users WHERE id IN ($userList)"
        );
    }

    /**
     * Clean up expired notifications
     */
    public function cleanupExpired(): bool
    {
        return (bool) $this->db->query(
            "DELETE FROM notifications WHERE expires_at IS NOT NULL AND expires_at < NOW()"
        );
    }
}
