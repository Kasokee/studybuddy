<?php
/**
 * API endpoint for ratings and reviews
 * Handles booking ratings and tutor feedback
 */

require_once dirname(__DIR__, 4) . '/studybuddy/app/helpers/bootstrap.php';

// Only allow authenticated users
if (!Auth::check()) {
    http_response_code(401);
    die(json_encode(['error' => 'Unauthorized']));
}

$ratingModel = new RatingModel();
$bookingModel = new BookingModel();
$userId = Auth::id();

$action = $_GET['action'] ?? 'get';

header('Content-Type: application/json');

switch ($action) {
    case 'submit':
        // Submit a rating/review for a completed booking
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
        }
        
        $bookingId = isset($_POST['booking_id']) ? intval($_POST['booking_id']) : null;
        $toUserId = isset($_POST['to_user_id']) ? intval($_POST['to_user_id']) : null;
        $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
        $review = isset($_POST['review']) ? trim($_POST['review']) : '';
        
        if (!$bookingId || !$toUserId || $rating < 1 || $rating > 5) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid parameters']);
            break;
        }
        
        // Verify booking exists and user is part of it
        $booking = $bookingModel->findById($bookingId);
        if (!$booking || ($booking['student_id'] !== $userId && $booking['tutor_id'] !== $userId)) {
            http_response_code(403);
            echo json_encode(['error' => 'Forbidden']);
            break;
        }
        
        // Check if already rated
        if ($ratingModel->isBookingRated($bookingId)) {
            http_response_code(409);
            echo json_encode(['error' => 'Booking already rated']);
            break;
        }
        
        $ratingId = $ratingModel->create($bookingId, $userId, $toUserId, $rating, $review);
        echo json_encode(['success' => true, 'rating_id' => $ratingId]);
        break;

    case 'get_tutor_ratings':
        // Get all ratings for a tutor
        if (!isset($_GET['tutor_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'tutor_id required']);
            break;
        }
        
        $tutorId = intval($_GET['tutor_id']);
        $ratings = $ratingModel->getByTutor($tutorId);
        $avgRating = $ratingModel->getAverageRating($tutorId);
        $ratingCount = $ratingModel->getRatingCount($tutorId);
        
        echo json_encode([
            'success' => true,
            'ratings' => $ratings,
            'avg_rating' => $avgRating,
            'total_ratings' => $ratingCount
        ]);
        break;

    case 'get_top_tutors':
        // Get top-rated tutors
        $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
        $topTutors = $ratingModel->getTopTutors($limit);
        echo json_encode(['success' => true, 'tutors' => $topTutors]);
        break;

    case 'get_tutor_average':
        // Get average rating for a tutor
        if (!isset($_GET['tutor_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'tutor_id required']);
            break;
        }
        
        $tutorId = intval($_GET['tutor_id']);
        $avgRating = $ratingModel->getAverageRating($tutorId);
        $ratingCount = $ratingModel->getRatingCount($tutorId);
        
        echo json_encode([
            'success' => true,
            'avg_rating' => $avgRating,
            'total_ratings' => $ratingCount
        ]);
        break;

    case 'get_booking_rating':
        // Get rating for a specific booking
        if (!isset($_GET['booking_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'booking_id required']);
            break;
        }
        
        $bookingId = intval($_GET['booking_id']);
        $rating = $ratingModel->findByBooking($bookingId);
        
        echo json_encode([
            'success' => true,
            'rating' => $rating
        ]);
        break;

    case 'update':
        // Update a rating/review
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
        }
        
        $ratingId = isset($_POST['rating_id']) ? intval($_POST['rating_id']) : null;
        $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
        $review = isset($_POST['review']) ? trim($_POST['review']) : '';
        
        if (!$ratingId || $rating < 1 || $rating > 5) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid parameters']);
            break;
        }
        
        $success = $ratingModel->update($ratingId, $rating, $review);
        echo json_encode(['success' => $success]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
}
