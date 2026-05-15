<?php
/**
 * TutorQualificationModel – tutor_qualifications table operations
 * Store tutor qualifications, certifications, and verification status
 */

class TutorQualificationModel
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Add a qualification to a tutor
     */
    public function add(int $tutorId, string $qualification, string $description = ''): int
    {
        $qualification = $this->db->escape($qualification);
        $description = $this->db->escape($description);
        
        $this->db->query(
            "INSERT INTO tutor_qualifications (tutor_id, qualification, description)
             VALUES ($tutorId, '$qualification', '$description')"
        );
        return (int) $this->db->insert_id;
    }

    /**
     * Get all qualifications for a tutor
     */
    public function getByTutor(int $tutorId): array
    {
        return $this->db->fetchAll(
            "SELECT tq.*, u.name as verified_by_name
             FROM tutor_qualifications tq
             LEFT JOIN users u ON tq.verified_by = u.id
             WHERE tutor_id = $tutorId
             ORDER BY verified DESC, created_at DESC"
        );
    }

    /**
     * Get verified qualifications for a tutor (for display)
     */
    public function getVerified(int $tutorId): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM tutor_qualifications 
             WHERE tutor_id = $tutorId AND verified = 1
             ORDER BY verified_at DESC"
        );
    }

    /**
     * Verify a qualification
     */
    public function verify(int $qualificationId, int $adminId): bool
    {
        return (bool) $this->db->query(
            "UPDATE tutor_qualifications 
             SET verified = 1, verified_by = $adminId, verified_at = NOW()
             WHERE id = $qualificationId"
        );
    }

    /**
     * Reject a qualification
     */
    public function reject(int $qualificationId): bool
    {
        return (bool) $this->db->query(
            "DELETE FROM tutor_qualifications WHERE id = $qualificationId"
        );
    }

    /**
     * Get a specific qualification
     */
    public function findById(int $qualificationId): ?array
    {
        return $this->db->fetchOne(
            "SELECT * FROM tutor_qualifications WHERE id = $qualificationId"
        );
    }

    /**
     * Update qualification
     */
    public function update(int $qualificationId, string $qualification, string $description): bool
    {
        $qualification = $this->db->escape($qualification);
        $description = $this->db->escape($description);
        
        return (bool) $this->db->query(
            "UPDATE tutor_qualifications 
             SET qualification = '$qualification', description = '$description'
             WHERE id = $qualificationId"
        );
    }

    /**
     * Delete a qualification
     */
    public function delete(int $qualificationId): bool
    {
        return (bool) $this->db->query(
            "DELETE FROM tutor_qualifications WHERE id = $qualificationId"
        );
    }

    /**
     * Get all pending qualifications (for admin review)
     */
    public function getPending(): array
    {
        return $this->db->fetchAll(
            "SELECT tq.*, t.id as tutor_id, u.name as tutor_name, u2.email as tutor_email
             FROM tutor_qualifications tq
             JOIN tutors t ON tq.tutor_id = t.id
             JOIN users u ON t.user_id = u.id
             JOIN users u2 ON t.user_id = u2.id
             WHERE tq.verified = 0
             ORDER BY tq.created_at ASC"
        );
    }

    /**
     * Get verification count for a tutor
     */
    public function getVerificationCount(int $tutorId): array
    {
        return $this->db->fetchOne(
            "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN verified = 1 THEN 1 ELSE 0 END) as verified
             FROM tutor_qualifications
             WHERE tutor_id = $tutorId"
        );
    }
}
