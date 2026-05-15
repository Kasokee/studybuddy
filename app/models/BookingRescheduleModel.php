<?php
/**
 * BookingRescheduleModel – booking_rescheduling table operations
 * Track booking rescheduling requests and history
 */

class BookingRescheduleModel
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Request to reschedule a booking
     */
    public function request(
        int $bookingId,
        ?int $newAvailabilityId,
        int $requestedBy,
        string $reason = '',
        ?int $originalAvailabilityId = null
    ): int {
        $reason = $this->db->escape($reason);
        
        $newAvailClause = $newAvailabilityId ? $newAvailabilityId : 'NULL';
        $origAvailClause = $originalAvailabilityId ? $originalAvailabilityId : 'NULL';
        
        $this->db->query(
            "INSERT INTO booking_rescheduling (booking_id, original_availability_id, new_availability_id, reason, requested_by)
             VALUES ($bookingId, $origAvailClause, $newAvailClause, '$reason', $requestedBy)"
        );
        return (int) $this->db->insert_id;
    }

    /**
     * Get pending reschedule requests
     */
    public function getPending(): array
    {
        return $this->db->fetchAll(
            "SELECT br.*, 
                    b.student_id, b.tutor_id, b.notes as booking_notes,
                    u.name as requestor_name,
                    s.name as student_name, t_user.name as tutor_name,
                    a_old.date as old_date, a_old.start_time as old_start, a_old.end_time as old_end,
                    a_new.date as new_date, a_new.start_time as new_start, a_new.end_time as new_end
             FROM booking_rescheduling br
             JOIN bookings b ON br.booking_id = b.id
             JOIN users u ON br.requested_by = u.id
             JOIN users s ON b.student_id = s.id
             JOIN tutors t ON b.tutor_id = t.id
             JOIN users t_user ON t.user_id = t_user.id
             LEFT JOIN availability a_old ON br.original_availability_id = a_old.id
             LEFT JOIN availability a_new ON br.new_availability_id = a_new.id
             WHERE br.status = 'pending'
             ORDER BY br.created_at ASC"
        );
    }

    /**
     * Get reschedule requests for a booking
     */
    public function getByBooking(int $bookingId): array
    {
        return $this->db->fetchAll(
            "SELECT br.*, u.name as requestor_name
             FROM booking_rescheduling br
             JOIN users u ON br.requested_by = u.id
             WHERE booking_id = $bookingId
             ORDER BY created_at DESC"
        );
    }

    /**
     * Approve a reschedule request
     */
    public function approve(int $rescheduleId): bool
    {
        $rescue = $this->db->fetchOne(
            "SELECT booking_id, original_availability_id, new_availability_id 
             FROM booking_rescheduling WHERE id = $rescheduleId"
        );
        
        if (!$rescue) return false;
        
        $this->db->beginTransaction();
        try {
            // Update booking with new availability
            if ($rescue['new_availability_id']) {
                $this->db->query(
                    "UPDATE bookings SET availability_id = {$rescue['new_availability_id']} WHERE id = {$rescue['booking_id']}"
                );
                // Mark new availability as reserved
                $this->db->query(
                    "UPDATE availability SET status = 'reserved' WHERE id = {$rescue['new_availability_id']}"
                );
            }
            
            // Mark old availability as open
            if ($rescue['original_availability_id']) {
                $this->db->query(
                    "UPDATE availability SET status = 'open' WHERE id = {$rescue['original_availability_id']}"
                );
            }
            
            // Update reschedule request
            $this->db->query(
                "UPDATE booking_rescheduling SET status = 'approved' WHERE id = $rescheduleId"
            );
            
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            return false;
        }
    }

    /**
     * Reject a reschedule request
     */
    public function reject(int $rescheduleId): bool
    {
        return (bool) $this->db->query(
            "UPDATE booking_rescheduling SET status = 'rejected' WHERE id = $rescheduleId"
        );
    }

    /**
     * Get a specific reschedule request
     */
    public function findById(int $rescheduleId): ?array
    {
        return $this->db->fetchOne(
            "SELECT * FROM booking_rescheduling WHERE id = $rescheduleId"
        );
    }

    /**
     * Get reschedule history for a booking
     */
    public function getHistory(int $bookingId): array
    {
        return $this->db->fetchAll(
            "SELECT br.*, u.name as requestor_name
             FROM booking_rescheduling br
             JOIN users u ON br.requested_by = u.id
             WHERE booking_id = $bookingId
             ORDER BY created_at DESC"
        );
    }

    /**
     * Delete a reschedule request
     */
    public function delete(int $rescheduleId): bool
    {
        return (bool) $this->db->query(
            "DELETE FROM booking_rescheduling WHERE id = $rescheduleId"
        );
    }
}
