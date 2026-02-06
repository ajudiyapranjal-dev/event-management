<?php
require_once 'config.php';

// Helper function to check if user has reviewed an event
function hasUserReviewedEvent($user_id, $event_id) {
    global $connection;
    $query = "SELECT id FROM reviews WHERE user_id = ? AND event_id = ?";
    $stmt = $connection->prepare($query);
    $stmt->bind_param("ii", $user_id, $event_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->num_rows > 0;
}

// Helper function to check if user has booked an event
function hasUserBookedEvent($user_id, $event_id) {
    global $connection;
    $query = "SELECT id FROM bookings WHERE user_id = ? AND event_id = ? AND status IN ('confirmed', 'completed')";
    $stmt = $connection->prepare($query);
    $stmt->bind_param("ii", $user_id, $event_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->num_rows > 0;
}

// Helper function to get average rating for an event
function getAverageRatingForEvent($event_id) {
    global $connection;
    $query = "SELECT AVG(rating) as avg_rating FROM reviews WHERE event_id = ? AND status = 'approved'";
    $stmt = $connection->prepare($query);
    $stmt->bind_param("i", $event_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row['avg_rating'] ? round($row['avg_rating'], 2) : 0;
}

// Handle both GET parameters and JSON/POST data for actions
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // For GET requests, check query parameters first, then try JSON body
    if (isset($_GET['action'])) {
        $action = $_GET['action'];
        $input = $_GET;
    } else {
        // Try to read JSON from request body for GET request
        $json_input = json_decode(file_get_contents('php://input'), true);
        if ($json_input && isset($json_input['action'])) {
            $action = $json_input['action'];
            $input = $json_input;
        } else {
            $action = 'get_reviews';
            $input = $_GET;
        }
    }
} else {
    // For POST requests, check JSON data or POST data
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input || !isset($input['action'])) {
        $input = $_POST;
    }
    $action = isset($input['action']) ? $input['action'] : 'get_reviews';
}

// Handle different actions
switch ($action) {
    case 'add_review':
        // Add a review
        $user_id = (int)$input['user_id'];
        $event_id = (int)$input['event_id'];
        $rating = (int)$input['rating'];
        $comment = isset($input['comment']) ? sanitize_input($input['comment']) : (isset($input['review_text']) ? sanitize_input($input['review_text']) : '');

        // Validate required fields
        if (empty($user_id) || empty($event_id) || empty($rating)) {
            api_response(false, 'User ID, Event ID, and Rating are required');
        }

        // Validate rating range
        if ($rating < 1 || $rating > 5) {
            api_response(false, 'Rating must be between 1 and 5');
        }

        // Check if user exists
        $user = fetch_one("SELECT * FROM users WHERE id = $user_id AND status = 'active'");
        if (!$user) {
            api_response(false, 'User not found or not active');
        }

        // Check if event exists
        $event = fetch_one("SELECT * FROM events WHERE id = $event_id AND status = 'active'");
        if (!$event) {
            api_response(false, 'Event not found or not active');
        }

        // Check if user has already reviewed this event
        if (hasUserReviewedEvent($user_id, $event_id)) {
            api_response(false, 'You have already reviewed this event');
        }

        // Check if user has booked this event
        if (!hasUserBookedEvent($user_id, $event_id)) {
            api_response(false, 'You must have booked this event to review it');
        }

        // Insert review into database
        $query = "INSERT INTO reviews (user_id, event_id, rating, review_text, status) VALUES (?, ?, ?, ?, ?)";

        $status = 'pending'; // Default status, requires admin approval

        $stmt = $connection->prepare($query);
        $stmt->bind_param("iiiss", $user_id, $event_id, $rating, $comment, $status);

        if ($stmt->execute()) {
            $review_id = $connection->insert_id;
            
            $review_data = [
                'id' => $review_id,
                'user_id' => $user_id,
                'event_id' => $event_id,
                'rating' => $rating,
                'review_text' => $comment,
                'status' => $status
            ];
            
            api_response(true, 'Review added successfully', $review_data);
        } else {
            api_response(false, 'Error adding review: ' . $connection->error);
        }
        break;
        
    case 'get_event_reviews':
        // Get reviews for an event
        $event_id = (int)$input['event_id'];
        $page = isset($input['page']) ? (int)$input['page'] : (isset($_GET['page']) ? (int)$_GET['page'] : 1);
        $limit = isset($input['limit']) ? (int)$input['limit'] : (isset($_GET['limit']) ? (int)$_GET['limit'] : 10);
        $offset = ($page - 1) * $limit;
        
        if (empty($event_id)) {
            api_response(false, 'Event ID is required');
        }

        // Check if event exists
        $event = fetch_one("SELECT * FROM events WHERE id = $event_id AND status = 'active'");
        if (!$event) {
            api_response(false, 'Event not found or not active');
        }

        $query = "SELECT r.*, u.full_name as user_name, u.profile_image as user_image 
                  FROM reviews r 
                  JOIN users u ON r.user_id = u.id 
                  WHERE r.event_id = ? AND r.status = 'approved'
                  ORDER BY r.created_at DESC 
                  LIMIT ? OFFSET ?";
        
        $stmt = $connection->prepare($query);
        $stmt->bind_param("iii", $event_id, $limit, $offset);
        $stmt->execute();
        $result = $stmt->get_result();
        $reviews = $result->fetch_all(MYSQLI_ASSOC);
        
        // Get total count for pagination
        $count_query = "SELECT COUNT(*) as total FROM reviews WHERE event_id = ? AND status = 'approved'";
        $count_stmt = $connection->prepare($count_query);
        $count_stmt->bind_param("i", $event_id);
        $count_stmt->execute();
        $total_result = $count_stmt->get_result();
        $total = $total_result->fetch_assoc()['total'];
        
        // Get average rating
        $avg_rating = getAverageRatingForEvent($event_id);
        
        $response = [
            'reviews' => $reviews,
            'average_rating' => $avg_rating,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $total,
                'total_pages' => ceil($total / $limit)
            ]
        ];
        
        api_response(true, 'Reviews retrieved successfully', $response);
        break;
        
    default:
        api_response(false, 'Invalid action');
}
?>