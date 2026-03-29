<?php
/**
 * Database – MySQLi singleton helper
 *
 * Usage:
 *   $db = Database::getInstance();
 *   $result = $db->query("SELECT ...");
 *   $stmt   = $db->prepare("SELECT ... WHERE id = ?");
 */

class Database
{
    private static ?Database $instance = null;
    private mysqli $connection;

    private function __construct()
    {
        $this->connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

        if ($this->connection->connect_error) {
            if (APP_ENV === 'development') {
                die('Database connection failed: ' . $this->connection->connect_error);
            } else {
                die('A database error occurred. Please try again later.');
            }
        }

        $this->connection->set_charset(DB_CHARSET);
    }

    /** Get singleton instance */
    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /** Proxy all method calls to the underlying mysqli connection */
    public function __call(string $method, array $args): mixed
    {
        return $this->connection->$method(...$args);
    }

    /** Proxy property access (e.g. $db->insert_id) */
    public function __get(string $prop): mixed
    {
        return $this->connection->$prop;
    }

    /** Escape a string for safe SQL interpolation */
    public function escape(string $value): string
    {
        return $this->connection->real_escape_string($value);
    }

    /** Run a query and return the MySQLi result */
    public function query(string $sql): mysqli_result|bool
    {
        $result = $this->connection->query($sql);
        if ($result === false && APP_ENV === 'development') {
            error_log('DB Query Error: ' . $this->connection->error . ' | SQL: ' . $sql);
        }
        return $result;
    }

    /** Prepare a statement */
    public function prepare(string $sql): mysqli_stmt|false
    {
        return $this->connection->prepare($sql);
    }

    /** Begin transaction */
    public function beginTransaction(): void
    {
        $this->connection->begin_transaction();
    }

    /** Commit transaction */
    public function commit(): void
    {
        $this->connection->commit();
    }

    /** Rollback transaction */
    public function rollback(): void
    {
        $this->connection->rollback();
    }

    /** Fetch single row as associative array */
    public function fetchOne(string $sql): ?array
    {
        $result = $this->query($sql);
        if ($result && $result->num_rows > 0) {
            return $result->fetch_assoc();
        }
        return null;
    }

    /** Fetch all rows as array of associative arrays */
    public function fetchAll(string $sql): array
    {
        $result = $this->query($sql);
        $rows = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }
        }
        return $rows;
    }

    /** Count query shortcut */
    public function count(string $sql): int
    {
        $row = $this->fetchOne($sql);
        return $row ? (int) array_values($row)[0] : 0;
    }

    /** Prevent cloning */
    private function __clone() {}
}