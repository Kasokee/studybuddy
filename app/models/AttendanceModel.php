<?php
/**
 * AttendanceModel – attendance_logs table operations
 * Track session attendance and reliability
 */

class AttendanceModel
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Log attendance for a booking
     */
    public function logAttendance(int $bookingId, ?int $attendedBy, string $status, string $notes = ''): int
    {
        $status = $this->db->escape($status);
        $notes = $this->db->escape($notes);
        
        $attendedByClause = $attendedBy ? $attendedBy : 'NULL';
        
        $this->db->query(
            "INSERT INTO attendance_logs (booking_id, attended_by, status, notes)
             VALUES ($bookingId, $attendedByClause, '$status', '$notes')"
        );
        return (int) $this->db->insert_id;
    }

    /**
     * Get attendance log for a booking
     */
    public function getByBooking(int $bookingId): ?array
    {
        return $this->db->fetchOne(
            "SELECT a.*, u.name as logged_by_name
             FROM attendance_logs a
             LEFT JOIN users u ON a.attended_by = u.id
             WHERE booking_id = $bookingId"
        );
    }

    /**
     * Get all attendance records for a user
     */
    public function getByUser(int $userId): array
    {
        return $this->db->fetchAll(
            "SELECT a.*, b.student_id, b.tutor_id, b.status as booking_status,
                    u_tutor.name as tutor_name, u_student.name as student_name
             FROM attendance_logs a
             JOIN bookings b ON a.booking_id = b.id
             LEFT JOIN tutors t ON b.tutor_id = t.id
             LEFT JOIN users u_tutor ON t.user_id = u_tutor.id
             LEFT JOIN users u_student ON b.student_id = u_student.id
             WHERE a.attended_by = $userId OR b.student_id = $userId OR b.tutor_id IN (
                SELECT id FROM tutors WHERE user_id = $userId
             )
             ORDER BY a.logged_at DESC"
        );
    }

    /**
     * Get attendance statistics for a tutor
     */
    public function getTutorStats(int $tutorId): array
    {
        return $this->db->fetchOne(
            "SELECT 
                COUNT(*) as total_sessions,
                SUM(CASE WHEN status = 'attended' THEN 1 ELSE 0 END) as attended,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent,
                SUM(CASE WHEN status = 'rescheduled' THEN 1 ELSE 0 END) as rescheduled,
                ROUND(
                    SUM(CASE WHEN status = 'attended' THEN 1 ELSE 0 END) * 100.0 / COUNT(*),
                    2
                ) as attendance_rate
             FROM attendance_logs a
             JOIN bookings b ON a.booking_id = b.id
             WHERE b.tutor_id = $tutorId"
        );
    }

    /**
     * Get attendance statistics for a student
     */
    public function getStudentStats(int $studentId): array
    {
        return $this->db->fetchOne(
            "SELECT 
                COUNT(*) as total_sessions,
                SUM(CASE WHEN status = 'attended' THEN 1 ELSE 0 END) as attended,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent,
                SUM(CASE WHEN status = 'rescheduled' THEN 1 ELSE 0 END) as rescheduled,
                ROUND(
                    SUM(CASE WHEN status = 'attended' THEN 1 ELSE 0 END) * 100.0 / COUNT(*),
                    2
                ) as attendance_rate
             FROM attendance_logs a
             JOIN bookings b ON a.booking_id = b.id
             WHERE b.student_id = $studentId"
        );
    }

    /**
     * Update attendance record
     */
    public function update(int $id, string $status, string $notes): bool
    {
        $status = $this->db->escape($status);
        $notes = $this->db->escape($notes);
        
        return (bool) $this->db->query(
            "UPDATE attendance_logs SET status = '$status', notes = '$notes' WHERE id = $id"
        );
    }

    /**
     * Check if attendance is already logged
     */
    public function isLogged(int $bookingId): bool
    {
        return (int) $this->db->count(
            "SELECT COUNT(*) FROM attendance_logs WHERE booking_id = $bookingId"
        ) > 0;
    }

    /**
     * Delete attendance record
     */
    public function delete(int $id): bool
    {
        return (bool) $this->db->query("DELETE FROM attendance_logs WHERE id = $id");
    }

    /**
     * Get unreliable tutors (based on absence rate)
     */
    public function getUnreliableTutors(float $absenceThreshold = 20.0): array
    {
        return $this->db->fetchAll(
            "SELECT t.id, u.name,
                    COUNT(DISTINCT a.booking_id) as total_sessions,
                    SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absence_count,
                    ROUND(
                        SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) * 100.0 / COUNT(a.id),
                        2
                    ) as absence_rate
             FROM tutors t
             JOIN users u ON t.user_id = u.id
             LEFT JOIN bookings b ON t.id = b.tutor_id
             LEFT JOIN attendance_logs a ON b.id = a.booking_id
             GROUP BY t.id
             HAVING absence_rate >= $absenceThreshold
             ORDER BY absence_rate DESC"
        );
    }
}
