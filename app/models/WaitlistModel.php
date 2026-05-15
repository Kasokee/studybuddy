<?php
/**
 * WaitlistModel – waitlist table operations
 * Fallback waitlist system when no tutors are available
 */

class WaitlistModel
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Add student to waitlist
     */
    public function add(
        int $studentId,
        string $subject,
        ?string $preferredDate = null,
        ?string $preferredStartTime = null,
        ?string $preferredEndTime = null,
        string $mode = 'Online',
        string $notes = ''
    ): int {
        $subject = $this->db->escape($subject);
        $mode = $this->db->escape($mode);
        $notes = $this->db->escape($notes);
        
        $dateClause = $preferredDate ? "'" . $this->db->escape($preferredDate) . "'" : 'NULL';
        $startClause = $preferredStartTime ? "'" . $this->db->escape($preferredStartTime) . "'" : 'NULL';
        $endClause = $preferredEndTime ? "'" . $this->db->escape($preferredEndTime) . "'" : 'NULL';
        
        $this->db->query(
            "INSERT INTO waitlist (student_id, subject, preferred_date, preferred_start_time, preferred_end_time, mode, notes)
             VALUES ($studentId, '$subject', $dateClause, $startClause, $endClause, '$mode', '$notes')"
        );
        return (int) $this->db->insert_id;
    }

    /**
     * Get active waitlist entries
     */
    public function getActive(): array
    {
        return $this->db->fetchAll(
            "SELECT w.*, u.name as student_name, u.email
             FROM waitlist w
             JOIN users u ON w.student_id = u.id
             WHERE w.status = 'active'
             ORDER BY w.created_at ASC"
        );
    }

    /**
     * Get waitlist by subject
     */
    public function getBySubject(string $subject): array
    {
        $subject = $this->db->escape($subject);
        
        return $this->db->fetchAll(
            "SELECT w.*, u.name as student_name, u.email
             FROM waitlist w
             JOIN users u ON w.student_id = u.id
             WHERE w.subject = '$subject' AND w.status = 'active'
             ORDER BY w.created_at ASC"
        );
    }

    /**
     * Get waitlist entries for a student
     */
    public function getByStudent(int $studentId): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM waitlist 
             WHERE student_id = $studentId
             ORDER BY created_at DESC"
        );
    }

    /**
     * Mark as matched (when a tutor slot becomes available)
     */
    public function markMatched(int $waitlistId): bool
    {
        return (bool) $this->db->query(
            "UPDATE waitlist SET status = 'matched', matched_at = NOW() WHERE id = $waitlistId"
        );
    }

    /**
     * Cancel waitlist entry
     */
    public function cancel(int $waitlistId): bool
    {
        return (bool) $this->db->query(
            "UPDATE waitlist SET status = 'cancelled' WHERE id = $waitlistId"
        );
    }

    /**
     * Get a specific waitlist entry
     */
    public function findById(int $waitlistId): ?array
    {
        return $this->db->fetchOne(
            "SELECT * FROM waitlist WHERE id = $waitlistId"
        );
    }

    /**
     * Check if student is already on waitlist for a subject
     */
    public function isDuplicate(int $studentId, string $subject): bool
    {
        $subject = $this->db->escape($subject);
        
        return (int) $this->db->count(
            "SELECT COUNT(*) FROM waitlist 
             WHERE student_id = $studentId AND subject = '$subject' AND status = 'active'"
        ) > 0;
    }

    /**
     * Get waitlist count by subject
     */
    public function getCountBySubject(string $subject): int
    {
        $subject = $this->db->escape($subject);
        
        return (int) $this->db->count(
            "SELECT COUNT(*) FROM waitlist 
             WHERE subject = '$subject' AND status = 'active'"
        );
    }

    /**
     * Get oldest waitlist entries (for prioritization)
     */
    public function getOldestBySubject(string $subject, int $limit = 1): array
    {
        $subject = $this->db->escape($subject);
        
        return $this->db->fetchAll(
            "SELECT w.*, u.name as student_name, u.email
             FROM waitlist w
             JOIN users u ON w.student_id = u.id
             WHERE w.subject = '$subject' AND w.status = 'active'
             ORDER BY w.created_at ASC
             LIMIT $limit"
        );
    }

    /**
     * Update waitlist entry
     */
    public function update(int $waitlistId, string $subject, ?string $preferredDate, ?string $preferredStartTime, ?string $preferredEndTime, string $notes): bool
    {
        $subject = $this->db->escape($subject);
        $notes = $this->db->escape($notes);
        
        $dateClause = $preferredDate ? "preferred_date = '" . $this->db->escape($preferredDate) . "'" : 'preferred_date = NULL';
        $startClause = $preferredStartTime ? "preferred_start_time = '" . $this->db->escape($preferredStartTime) . "'" : 'preferred_start_time = NULL';
        $endClause = $preferredEndTime ? "preferred_end_time = '" . $this->db->escape($preferredEndTime) . "'" : 'preferred_end_time = NULL';
        
        return (bool) $this->db->query(
            "UPDATE waitlist SET subject = '$subject', $dateClause, $startClause, $endClause, notes = '$notes' WHERE id = $waitlistId"
        );
    }
}
