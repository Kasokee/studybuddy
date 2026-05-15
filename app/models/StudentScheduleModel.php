<?php
/**
 * StudentScheduleModel – student_schedules table operations
 * Track student class schedules to prevent conflicts with tutoring
 */

class StudentScheduleModel
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Add a class to student's schedule
     */
    public function add(int $studentId, string $className, string $dayOfWeek, string $startTime, string $endTime): int
    {
        $className = $this->db->escape($className);
        $dayOfWeek = $this->db->escape($dayOfWeek);
        
        $this->db->query(
            "INSERT INTO student_schedules (student_id, class_name, day_of_week, start_time, end_time)
             VALUES ($studentId, '$className', '$dayOfWeek', '$startTime', '$endTime')"
        );
        return (int) $this->db->insert_id;
    }

    /**
     * Get all classes for a student
     */
    public function getByStudent(int $studentId): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM student_schedules 
             WHERE student_id = $studentId
             ORDER BY day_of_week, start_time"
        );
    }

    /**
     * Check if there's a conflict between tutoring and class schedule
     */
    public function hasConflict(int $studentId, string $dayOfWeek, string $startTime, string $endTime): bool
    {
        // Check if the tutoring time overlaps with any class
        return (int) $this->db->count(
            "SELECT COUNT(*) FROM student_schedules 
             WHERE student_id = $studentId 
             AND day_of_week = '" . $this->db->escape($dayOfWeek) . "'
             AND (
                (start_time < '$endTime' AND end_time > '$startTime')
             )"
        ) > 0;
    }

    /**
     * Get conflicting classes for a given time
     */
    public function getConflicts(int $studentId, string $dayOfWeek, string $startTime, string $endTime): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM student_schedules 
             WHERE student_id = $studentId 
             AND day_of_week = '" . $this->db->escape($dayOfWeek) . "'
             AND (start_time < '$endTime' AND end_time > '$startTime')
             ORDER BY start_time"
        );
    }

    /**
     * Update a schedule entry
     */
    public function update(int $scheduleId, string $className, string $dayOfWeek, string $startTime, string $endTime): bool
    {
        $className = $this->db->escape($className);
        $dayOfWeek = $this->db->escape($dayOfWeek);
        
        return (bool) $this->db->query(
            "UPDATE student_schedules 
             SET class_name = '$className', day_of_week = '$dayOfWeek', start_time = '$startTime', end_time = '$endTime'
             WHERE id = $scheduleId"
        );
    }

    /**
     * Delete a schedule entry
     */
    public function delete(int $scheduleId): bool
    {
        return (bool) $this->db->query("DELETE FROM student_schedules WHERE id = $scheduleId");
    }

    /**
     * Get a specific schedule
     */
    public function findById(int $scheduleId): ?array
    {
        return $this->db->fetchOne(
            "SELECT * FROM student_schedules WHERE id = $scheduleId"
        );
    }
}
