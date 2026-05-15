<?php
/**
 * MessageModel – messages table operations
 * Direct messaging between students and tutors
 */

class MessageModel
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Send a message
     */
    public function send(int $fromUserId, int $toUserId, string $message, string $subject = '', ?int $bookingId = null): int
    {
        $message = $this->db->escape($message);
        $subject = $this->db->escape($subject);
        
        $this->db->query(
            "INSERT INTO messages (from_user_id, to_user_id, message_text, subject, booking_id)
             VALUES ($fromUserId, $toUserId, '$message', '$subject', " . ($bookingId ? $bookingId : 'NULL') . ")"
        );
        return (int) $this->db->insert_id;
    }

    /**
     * Get conversation between two users (for a specific booking or general)
     */
    public function getConversation(int $userId1, int $userId2, ?int $bookingId = null): array
    {
        $bookingFilter = $bookingId ? "AND booking_id = $bookingId" : '';
        
        return $this->db->fetchAll(
            "SELECT m.*, 
                    u1.name as from_name, u1.email as from_email,
                    u2.name as to_name, u2.email as to_email
             FROM messages m
             JOIN users u1 ON m.from_user_id = u1.id
             JOIN users u2 ON m.to_user_id = u2.id
             WHERE ((from_user_id = $userId1 AND to_user_id = $userId2) 
                    OR (from_user_id = $userId2 AND to_user_id = $userId1))
                $bookingFilter
             ORDER BY m.created_at ASC"
        );
    }

    /**
     * Get all messages for a user
     */
    public function getForUser(int $userId, ?string $orderBy = 'created_at DESC'): array
    {
        return $this->db->fetchAll(
            "SELECT m.*, 
                    CASE 
                        WHEN from_user_id = $userId THEN u2.name
                        ELSE u1.name
                    END as other_user_name,
                    CASE 
                        WHEN from_user_id = $userId THEN u2.id
                        ELSE u1.id
                    END as other_user_id
             FROM messages m
             JOIN users u1 ON m.from_user_id = u1.id
             JOIN users u2 ON m.to_user_id = u2.id
             WHERE from_user_id = $userId OR to_user_id = $userId
             ORDER BY $orderBy"
        );
    }

    /**
     * Get unread message count for a user
     */
    public function getUnreadCount(int $userId): int
    {
        return (int) $this->db->count(
            "SELECT COUNT(*) FROM messages WHERE to_user_id = $userId AND is_read = 0"
        );
    }

    /**
     * Mark message as read
     */
    public function markAsRead(int $messageId): bool
    {
        return (bool) $this->db->query(
            "UPDATE messages SET is_read = 1 WHERE id = $messageId"
        );
    }

    /**
     * Mark all messages in conversation as read
     */
    public function markConversationAsRead(int $userId, int $otherUserId): bool
    {
        return (bool) $this->db->query(
            "UPDATE messages SET is_read = 1 
             WHERE to_user_id = $userId AND from_user_id = $otherUserId"
        );
    }

    /**
     * Get a specific message
     */
    public function findById(int $messageId): ?array
    {
        return $this->db->fetchOne(
            "SELECT m.*, 
                    u1.name as from_name, u2.name as to_name
             FROM messages m
             JOIN users u1 ON m.from_user_id = u1.id
             JOIN users u2 ON m.to_user_id = u2.id
             WHERE m.id = $messageId"
        );
    }

    /**
     * Delete a message
     */
    public function delete(int $messageId): bool
    {
        return (bool) $this->db->query("DELETE FROM messages WHERE id = $messageId");
    }

    /**
     * Get messages related to a booking
     */
    public function getByBooking(int $bookingId): array
    {
        return $this->db->fetchAll(
            "SELECT m.*, u1.name as from_name, u2.name as to_name
             FROM messages m
             JOIN users u1 ON m.from_user_id = u1.id
             JOIN users u2 ON m.to_user_id = u2.id
             WHERE booking_id = $bookingId
             ORDER BY m.created_at ASC"
        );
    }

    /**
     * Get unique contacts for a user (list of people they've messaged with)
     */
    public function getContacts(int $userId): array
    {
        return $this->db->fetchAll(
            "SELECT DISTINCT 
                    CASE 
                        WHEN from_user_id = $userId THEN u2.id
                        ELSE u1.id
                    END as contact_id,
                    CASE 
                        WHEN from_user_id = $userId THEN u2.name
                        ELSE u1.name
                    END as contact_name,
                    CASE 
                        WHEN from_user_id = $userId THEN u2.email
                        ELSE u1.email
                    END as contact_email,
                    MAX(m.created_at) as last_message_time
             FROM messages m
             JOIN users u1 ON m.from_user_id = u1.id
             JOIN users u2 ON m.to_user_id = u2.id
             WHERE from_user_id = $userId OR to_user_id = $userId
             GROUP BY contact_id
             ORDER BY last_message_time DESC"
        );
    }
}
