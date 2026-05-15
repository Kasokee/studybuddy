<?php
/**
 * BookingModel – bookings table operations
 */

class BookingModel
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Full booking row with tutor/student/availability details */
    private function baseSelect(): string
    {
        return "
            SELECT b.id, b.status, b.notes, b.created_at,
                   b.student_id, b.tutor_id, b.availability_id,
                   s.name  AS student_name, s.email AS student_email,
                   u.name  AS tutor_name,
                   t.subject,
                   a.date, a.start_time, a.end_time, a.mode
            FROM bookings b
            JOIN users s       ON b.student_id      = s.id
            JOIN tutors t      ON b.tutor_id         = t.id
            JOIN users u       ON t.user_id          = u.id
            JOIN availability a ON b.availability_id = a.id
        ";
    }

    public function getByStudent(int $studentId, ?string $status = null): array
    {
        $where = "WHERE b.student_id = $studentId";
        if ($status) $where .= " AND b.status = '" . $this->db->escape($status) . "'";
        return $this->db->fetchAll($this->baseSelect() . $where . " ORDER BY a.date DESC, a.start_time DESC");
    }

    public function getByTutor(int $tutorId, ?string $status = null): array
    {
        $where = "WHERE b.tutor_id = $tutorId";
        if ($status) $where .= " AND b.status = '" . $this->db->escape($status) . "'";
        return $this->db->fetchAll($this->baseSelect() . $where . " ORDER BY a.date ASC, a.start_time ASC");
    }

    public function getAll(?string $status = null): array
    {
        $where = $status ? "WHERE b.status = '" . $this->db->escape($status) . "'" : '';
        return $this->db->fetchAll($this->baseSelect() . $where . " ORDER BY b.created_at DESC");
    }

    public function findById(int $id): ?array
    {
        return $this->db->fetchOne($this->baseSelect() . "WHERE b.id = $id");
    }

    public function create(int $studentId, int $tutorId, int $availabilityId, string $notes): int
    {
        $notes = $this->db->escape($notes);
        $this->db->query(
            "INSERT INTO bookings (student_id, tutor_id, availability_id, notes)
             VALUES ($studentId, $tutorId, $availabilityId, '$notes')"
        );
        return (int) $this->db->insert_id;
    }

    public function isDuplicate(int $studentId, int $availabilityId): bool
    {
        return $this->db->count(
            "SELECT COUNT(*) FROM bookings
             WHERE student_id = $studentId AND availability_id = $availabilityId
             AND status NOT IN ('cancelled')"
        ) > 0;
    }

    public function updateStatus(int $id, string $status): bool
    {
        $status = $this->db->escape($status);
        return (bool) $this->db->query("UPDATE bookings SET status='$status' WHERE id=$id");
    }

    public function cancelByStudent(int $id, int $studentId): ?int
    {
        $row = $this->db->fetchOne(
            "SELECT availability_id FROM bookings
             WHERE id=$id AND student_id=$studentId AND status IN ('pending','approved')"
        );
        if (!$row) return null;
        $this->db->query("UPDATE bookings SET status='cancelled' WHERE id=$id");
        return (int) $row['availability_id'];
    }

    public function rejectByTutor(int $id, int $tutorId): ?int
    {
        $row = $this->db->fetchOne(
            "SELECT availability_id FROM bookings WHERE id=$id AND tutor_id=$tutorId"
        );
        if (!$row) return null;
        $this->db->query("UPDATE bookings SET status='cancelled' WHERE id=$id");
        return (int) $row['availability_id'];
    }

    public function cancelByAdmin(int $id): ?int
    {
        $row = $this->db->fetchOne(
            "SELECT availability_id, status FROM bookings WHERE id=$id"
        );
        if (!$row || $row['status'] === 'cancelled') return null;
        $this->db->query("UPDATE bookings SET status='cancelled' WHERE id=$id");
        return (int) $row['availability_id'];
    }

    public function delete(int $id): ?array
    {
        $row = $this->db->fetchOne("SELECT availability_id, status FROM bookings WHERE id=$id");
        if (!$row) return null;
        $this->db->query("DELETE FROM bookings WHERE id=$id");
        return $row;
    }

    // ── Stats ──────────────────────────────────────────────────────
    public function total(?string $status = null): int
    {
        if ($status === null) {
            return $this->db->count("SELECT COUNT(*) FROM bookings");
        }
        $status = $this->db->escape($status);
        return $this->db->count("SELECT COUNT(*) FROM bookings WHERE status = '$status'");
    }

    public function todayCount(): int
    {
        return $this->db->count(
            "SELECT COUNT(*) FROM bookings b
             JOIN availability a ON b.availability_id = a.id
             WHERE a.date = CURDATE()"
        );
    }

    public function countByStudent(int $studentId): int
    {
        return $this->db->count("SELECT COUNT(*) FROM bookings WHERE student_id=$studentId");
    }

    public function upcomingByStudent(int $studentId): int
    {
        return $this->db->count(
            "SELECT COUNT(*) FROM bookings b
             JOIN availability a ON b.availability_id = a.id
             WHERE b.student_id=$studentId AND b.status IN ('pending','approved') AND a.date >= CURDATE()"
        );
    }

    // ── Enhanced Validation & Conflict Checking (New Features) ────
    /**
     * Check for overlapping bookings (double booking prevention)
     * Validates if student has another booking at the same time
     */
    public function hasOverlappingBooking(int $studentId, string $date, string $startTime, string $endTime): bool
    {
        return (int) $this->db->count(
            "SELECT COUNT(*) FROM bookings b
             JOIN availability a ON b.availability_id = a.id
             WHERE b.student_id = $studentId 
             AND b.status NOT IN ('cancelled', 'completed')
             AND a.date = '" . $this->db->escape($date) . "'
             AND (
                (a.start_time < '$endTime' AND a.end_time > '$startTime')
             )"
        ) > 0;
    }

    /**
     * Get overlapping bookings for a student at a given time
     */
    public function getOverlappingBookings(int $studentId, string $date, string $startTime, string $endTime): array
    {
        return $this->db->fetchAll(
            "SELECT b.*, t.subject, u_tutor.name as tutor_name, a.date, a.start_time, a.end_time
             FROM bookings b
             JOIN tutors t ON b.tutor_id = t.id
             JOIN users u_tutor ON t.user_id = u_tutor.id
             JOIN availability a ON b.availability_id = a.id
             WHERE b.student_id = $studentId 
             AND b.status NOT IN ('cancelled', 'completed')
             AND a.date = '" . $this->db->escape($date) . "'
             AND (a.start_time < '$endTime' AND a.end_time > '$startTime')"
        );
    }

    /**
     * Check if tutor has overlapping availability slots
     */
    public function doesTutorHaveOverlap(int $availabilityId): bool
    {
        $avail = $this->db->fetchOne(
            "SELECT date, start_time, end_time FROM availability WHERE id = $availabilityId"
        );
        
        if (!$avail) return false;
        
        // Check if tutor has other bookings at same time
        return (int) $this->db->count(
            "SELECT COUNT(*) FROM bookings b
             JOIN availability a ON b.availability_id = a.id
             JOIN availability a2 ON a2.id = $availabilityId
             WHERE a.tutor_id = a2.tutor_id
             AND b.status NOT IN ('cancelled')
             AND a.date = a2.date
             AND a.id != $availabilityId
             AND (a.start_time < a2.end_time AND a.end_time > a2.start_time)"
        ) > 0;
    }

    /**
     * Complete a booking (mark session as completed)
     */
    public function completeBooking(int $id): bool
    {
        $booking = $this->db->fetchOne("SELECT status FROM bookings WHERE id = $id");
        
        if (!$booking || !in_array($booking['status'], ['pending', 'approved'])) {
            return false;
        }
        
        return (bool) $this->db->query(
            "UPDATE bookings SET status = 'completed' WHERE id = $id"
        );
    }

    /**
     * Approve a pending booking (tutor action)
     */
    public function approvePendingBooking(int $id, int $tutorId): bool
    {
        $booking = $this->db->fetchOne(
            "SELECT status FROM bookings WHERE id = $id AND tutor_id = $tutorId"
        );
        
        if (!$booking || $booking['status'] !== 'pending') {
            return false;
        }
        
        return (bool) $this->db->query(
            "UPDATE bookings SET status = 'approved' WHERE id = $id"
        );
    }

    /**
     * Get bookings that completed but not yet rated
     */
    public function getCompletedUnratedBookings(int $userId): array
    {
        return $this->db->fetchAll(
            "SELECT b.*, t.subject, u_tutor.name as tutor_name, u_student.name as student_name
             FROM bookings b
             JOIN tutors t ON b.tutor_id = t.id
             JOIN users u_tutor ON t.user_id = u_tutor.id
             JOIN users u_student ON b.student_id = u_student.id
             WHERE b.status = 'completed'
             AND (b.student_id = $userId OR b.tutor_id IN (SELECT id FROM tutors WHERE user_id = $userId))
             AND b.id NOT IN (SELECT booking_id FROM ratings_reviews)
             AND b.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
             ORDER BY b.created_at DESC"
        );
    }

    /**
     * Get average tutor rating from BookingModel perspective
     */
    public function getTutorAverageRating(int $tutorId): array
    {
        return $this->db->fetchOne(
            "SELECT 
                COUNT(DISTINCT rr.id) as total_ratings,
                AVG(rr.rating) as avg_rating,
                COUNT(DISTINCT b.id) as total_completed_bookings
             FROM bookings b
             LEFT JOIN ratings_reviews rr ON b.id = rr.booking_id
             WHERE b.tutor_id = $tutorId AND b.status = 'completed'"
        );
    }

    /**
     * Get bookings awaiting attendance logging
     */
    public function getAwaitingAttendanceLogging(): array
    {
        return $this->db->fetchAll(
            "SELECT b.*, a.date, a.start_time, a.end_time, 
                    u_student.name as student_name, u_tutor.name as tutor_name, t.subject
             FROM bookings b
             JOIN availability a ON b.availability_id = a.id
             JOIN tutors t ON b.tutor_id = t.id
             JOIN users u_student ON b.student_id = u_student.id
             JOIN users u_tutor ON t.user_id = u_tutor.id
             WHERE b.status = 'approved' 
             AND a.date < CURDATE()
             AND b.id NOT IN (SELECT booking_id FROM attendance_logs)
             ORDER BY a.date DESC, a.start_time DESC"
        );
    }

    public function pendingByTutor(int $tutorId): int
    {
        return $this->db->count(
            "SELECT COUNT(*) FROM bookings WHERE tutor_id=$tutorId AND status='pending'"
        );
    }

    public function completedByTutor(int $tutorId): int
    {
        return $this->db->count(
            "SELECT COUNT(*) FROM bookings WHERE tutor_id=$tutorId AND status='completed'"
        );
    }
}