<?php
/**
 * UserModel – handles all users table operations
 */

class UserModel
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT id, name, email, password, role, account_status FROM users WHERE email = ? LIMIT 1"
        );
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        return $this->db->fetchOne(
            "SELECT id, name, email, role, account_status, created_at FROM users WHERE id = $id"
        );
    }

    public function emailExists(string $email): bool
    {
        return $this->db->count(
            "SELECT COUNT(*) FROM users WHERE email = '" . $this->db->escape($email) . "'"
        ) > 0;
    }

    /**
     * Create a new user.
     * Tutors default to account_status = 'pending'.
     * Students and admins default to 'approved'.
     */
    public function create(string $name, string $email, string $password, string $role): int
    {
        $hash          = password_hash($password, PASSWORD_DEFAULT);
        $name          = $this->db->escape($name);
        $email         = $this->db->escape($email);
        $role          = $this->db->escape($role);
        $accountStatus = $role === 'tutor' ? 'pending' : 'approved';

        $this->db->query(
            "INSERT INTO users (name, email, password, role, account_status)
             VALUES ('$name', '$email', '$hash', '$role', '$accountStatus')"
        );
        return (int) $this->db->insert_id;
    }

    /** Admin creates a tutor — can choose initial status */
    public function createWithStatus(string $name, string $email, string $password, string $role, string $status = 'approved'): int
    {
        $hash   = password_hash($password, PASSWORD_DEFAULT);
        $name   = $this->db->escape($name);
        $email  = $this->db->escape($email);
        $role   = $this->db->escape($role);
        $status = $this->db->escape($status);

        $this->db->query(
            "INSERT INTO users (name, email, password, role, account_status)
             VALUES ('$name', '$email', '$hash', '$role', '$status')"
        );
        return (int) $this->db->insert_id;
    }

    public function updateAccountStatus(int $id, string $status): bool
    {
        $status = $this->db->escape($status);
        return (bool) $this->db->query(
            "UPDATE users SET account_status = '$status' WHERE id = $id"
        );
    }

    public function delete(int $id): bool
    {
        return (bool) $this->db->query(
            "DELETE FROM users WHERE id = $id AND role != 'admin'"
        );
    }

    public function getAll(?string $role = null, ?string $accountStatus = null): array
    {
        $where = [];
        if ($role)          $where[] = "u.role = '"           . $this->db->escape($role)          . "'";
        if ($accountStatus) $where[] = "u.account_status = '" . $this->db->escape($accountStatus) . "'";
        $whereStr = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        return $this->db->fetchAll("
            SELECT u.id, u.name, u.email, u.role, u.account_status, u.created_at, t.subject
            FROM users u
            LEFT JOIN tutors t ON t.user_id = u.id
            $whereStr
            ORDER BY u.created_at DESC
        ");
    }

    /** Get tutors pending admin approval */
    public function getPendingTutors(): array
    {
        return $this->db->fetchAll("
            SELECT u.id, u.name, u.email, u.created_at, t.subject, t.bio
            FROM users u
            LEFT JOIN tutors t ON t.user_id = u.id
            WHERE u.role = 'tutor' AND u.account_status = 'pending'
            ORDER BY u.created_at ASC
        ");
    }

    public function countByRole(string $role, ?string $accountStatus = null): int
    {
        $where = "role = '" . $this->db->escape($role) . "'";
        if ($accountStatus) {
            $where .= " AND account_status = '" . $this->db->escape($accountStatus) . "'";
        }
        return $this->db->count("SELECT COUNT(*) FROM users WHERE $where");
    }

    public function countPendingTutors(): int
    {
        return $this->db->count(
            "SELECT COUNT(*) FROM users WHERE role = 'tutor' AND account_status = 'pending'"
        );
    }
}