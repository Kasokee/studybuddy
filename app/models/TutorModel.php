<?php
/**
 * TutorModel – tutors table operations
 */

class TutorModel
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function findByUserId(int $userId): ?array
    {
        return $this->db->fetchOne("SELECT * FROM tutors WHERE user_id = $userId");
    }

    public function findById(int $id): ?array
    {
        return $this->db->fetchOne("SELECT * FROM tutors WHERE id = $id");
    }

    public function create(int $userId, string $subject, string $bio = ''): int
    {
        $subject = $this->db->escape($subject);
        $bio     = $this->db->escape($bio);
        $this->db->query(
            "INSERT INTO tutors (user_id, subject, bio) VALUES ($userId, '$subject', '$bio')"
        );
        return (int) $this->db->insert_id;
    }

    public function update(int $id, string $subject, string $bio): bool
    {
        $stmt = $this->db->prepare("UPDATE tutors SET subject = ?, bio = ? WHERE id = ?");
        $stmt->bind_param('ssi', $subject, $bio, $id);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }

    /** Get all tutors with open slot counts */
    public function getAll(?string $search = null): array
    {
        $where = '';
        if ($search) {
            $s     = $this->db->escape($search);
            $where = "AND (u.name LIKE '%$s%' OR t.subject LIKE '%$s%')";
        }
        return $this->db->fetchAll("
            SELECT t.id AS tutor_id, t.subject, t.bio,
                   u.name, u.email,
                   (SELECT COUNT(*) FROM availability a
                    WHERE a.tutor_id = t.id AND a.status = 'open' AND a.date >= CURDATE()) AS open_slots
            FROM tutors t
            JOIN users u ON t.user_id = u.id
            WHERE 1=1 $where
            ORDER BY u.name ASC
        ");
    }

    /** Detailed tutor list for admin */
    public function getAllWithStats(): array
    {
        return $this->db->fetchAll("
            SELECT t.id, t.subject, t.bio,
                   u.name, u.email, u.created_at,
                   (SELECT COUNT(*) FROM availability a WHERE a.tutor_id = t.id) AS total_slots,
                   (SELECT COUNT(*) FROM availability a WHERE a.tutor_id = t.id AND a.status = 'open' AND a.date >= CURDATE()) AS open_slots,
                   (SELECT COUNT(*) FROM bookings b WHERE b.tutor_id = t.id) AS total_bookings
            FROM tutors t
            JOIN users u ON t.user_id = u.id
            ORDER BY u.name
        ");
    }

    public function total(): int
    {
        return $this->db->count("SELECT COUNT(*) FROM tutors");
    }
}