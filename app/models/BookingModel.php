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
    public function total(): int
    {
        return $this->db->count("SELECT COUNT(*) FROM bookings");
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