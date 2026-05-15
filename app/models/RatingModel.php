<?php
/**
 * RatingModel – ratings_reviews table operations
 * Handles feedback and ratings for tutors and sessions
 */

class RatingModel
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Create a new rating/review for a booking
     */
    public function create(int $bookingId, int $fromUserId, int $toUserId, int $rating, string $reviewText = ''): int
    {
        $rating = min(5, max(1, $rating)); // Ensure rating is 1-5
        $reviewText = $this->db->escape($reviewText);
        
        $this->db->query(
            "INSERT INTO ratings_reviews (booking_id, from_user_id, to_user_id, rating, review_text)
             VALUES ($bookingId, $fromUserId, $toUserId, $rating, '$reviewText')"
        );
        return (int) $this->db->insert_id;
    }

    /**
     * Get all ratings for a tutor
     */
    public function getByTutor(int $tutorId): array
    {
        $query = "
            SELECT rr.id, rr.rating, rr.review_text, rr.created_at,
                   u.name AS reviewer_name, u.email AS reviewer_email
            FROM ratings_reviews rr
            JOIN users u ON rr.from_user_id = u.id
            WHERE rr.to_user_id IN (
                SELECT user_id FROM tutors WHERE id = $tutorId
            )
            ORDER BY rr.created_at DESC
        ";
        return $this->db->fetchAll($query);
    }

    /**
     * Get average rating for a tutor
     */
    public function getAverageRating(int $tutorId): float
    {
        $result = $this->db->fetchOne(
            "SELECT AVG(rating) as avg_rating, COUNT(*) as total_ratings
             FROM ratings_reviews
             WHERE to_user_id IN (SELECT user_id FROM tutors WHERE id = $tutorId)"
        );
        return $result ? (float) $result['avg_rating'] : 0;
    }

    /**
     * Get rating count for a tutor
     */
    public function getRatingCount(int $tutorId): int
    {
        return (int) $this->db->count(
            "SELECT COUNT(*) FROM ratings_reviews
             WHERE to_user_id IN (SELECT user_id FROM tutors WHERE id = $tutorId)"
        );
    }

    /**
     * Get a specific rating for a booking
     */
    public function findByBooking(int $bookingId): ?array
    {
        return $this->db->fetchOne(
            "SELECT * FROM ratings_reviews WHERE booking_id = $bookingId"
        );
    }

    /**
     * Check if a booking has been rated
     */
    public function isBookingRated(int $bookingId): bool
    {
        return (int) $this->db->count(
            "SELECT COUNT(*) FROM ratings_reviews WHERE booking_id = $bookingId"
        ) > 0;
    }

    /**
     * Update a rating/review
     */
    public function update(int $id, int $rating, string $reviewText): bool
    {
        $rating = min(5, max(1, $rating));
        $reviewText = $this->db->escape($reviewText);
        
        return (bool) $this->db->query(
            "UPDATE ratings_reviews SET rating = $rating, review_text = '$reviewText' WHERE id = $id"
        );
    }

    /**
     * Delete a rating
     */
    public function delete(int $id): bool
    {
        return (bool) $this->db->query("DELETE FROM ratings_reviews WHERE id = $id");
    }

    /**
     * Get all ratings by a user
     */
    public function getByUser(int $userId): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM ratings_reviews WHERE from_user_id = $userId ORDER BY created_at DESC"
        );
    }

    /**
     * Get top-rated tutors
     */
    public function getTopTutors(int $limit = 10): array
    {
        return $this->db->fetchAll(
            "SELECT t.id, t.subject, u.name, u.email,
                    AVG(rr.rating) as avg_rating, COUNT(rr.id) as total_ratings
             FROM tutors t
             JOIN users u ON t.user_id = u.id
             LEFT JOIN ratings_reviews rr ON u.id = rr.to_user_id
             WHERE u.account_status = 'approved'
             GROUP BY t.id
             ORDER BY avg_rating DESC, total_ratings DESC
             LIMIT $limit"
        );
    }
}
