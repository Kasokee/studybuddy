<?php
/**
 * AvailabilityModel – availability table operations
 */

class AvailabilityModel
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getByTutor(int $tutorId): array
    {
        return $this->db->fetchAll("
            SELECT * FROM availability
            WHERE tutor_id = $tutorId
            ORDER BY date ASC, start_time ASC
        ");
    }

    public function getOpenByTutor(int $tutorId): array
    {
        return $this->db->fetchAll("
            SELECT * FROM availability
            WHERE tutor_id = $tutorId AND status = 'open' AND date >= CURDATE()
            ORDER BY date ASC, start_time ASC
        ");
    }

    public function getScheduleByTutor(int $tutorId): array
    {
        return $this->db->fetchAll("
            SELECT * FROM availability
            WHERE tutor_id = $tutorId AND date >= CURDATE()
            ORDER BY date ASC, start_time ASC
        ");
    }

    public function findById(int $id): ?array
    {
        return $this->db->fetchOne("SELECT * FROM availability WHERE id = $id");
    }

    public function create(int $tutorId, string $date, string $start, string $end, string $mode): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO availability (tutor_id, date, start_time, end_time, mode) VALUES (?,?,?,?,?)"
        );
        $stmt->bind_param('issss', $tutorId, $date, $start, $end, $mode);
        $stmt->execute();
        $id = (int) $this->db->insert_id;
        $stmt->close();
        return $id;
    }

    public function update(int $id, int $tutorId, string $date, string $start, string $end, string $mode): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE availability SET date=?, start_time=?, end_time=?, mode=?
             WHERE id=? AND tutor_id=? AND status='open'"
        );
        $stmt->bind_param('ssssis', $date, $start, $end, $mode, $id, $tutorId);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }

    public function delete(int $id, int $tutorId): bool
    {
        // Only allow deletion of open (non-reserved) slots
        $row = $this->findById($id);
        if (!$row || $row['tutor_id'] !== $tutorId || $row['status'] !== 'open') {
            return false;
        }
        return (bool) $this->db->query("DELETE FROM availability WHERE id = $id");
    }

    public function markReserved(int $id): void
    {
        $this->db->query("UPDATE availability SET status='reserved' WHERE id = $id");
    }

    public function markOpen(int $id): void
    {
        $this->db->query("UPDATE availability SET status='open' WHERE id = $id");
    }

    public function totalOpen(): int
    {
        return $this->db->count(
            "SELECT COUNT(*) FROM availability WHERE status='open' AND date >= CURDATE()"
        );
    }
}