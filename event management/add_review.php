<?php
require_once 'auth.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn() || !isUserLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON input']);
    exit;
}

$event_id = (int)$input['event_id'];
$rating = (int)$input['rating'];
$review_text = trim($input['review_text']);

// Validate input
if (empty($event_id) || empty($rating) || empty($review_text)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit;
}

if ($rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'message' => 'Rating must be between 1 and 5']);
    exit;
}

if (strlen($review_text) < 10) {
    echo json_encode(['success' => false, 'message' => 'Review must be at least 10 characters']);
    exit;
}

// Check if user has booked this event
if (!hasUserBookedEvent($_SESSION['user_id'], $event_id)) {
    echo json_encode(['success' => false, 'message' => 'You must book this event before reviewing']);
    exit;
}

// Check if user has already reviewed this event
if (hasUserReviewedEvent($_SESSION['user_id'], $event_id)) {
    echo json_encode(['success' => false, 'message' => 'You have already reviewed this event']);
    exit;
}

global $connection;

// Insert review
$query = "INSERT INTO reviews (user_id, event_id, rating, review_text, status) VALUES (?, ?, ?, ?, 'pending')";
$stmt = $connection->prepare($query);
$stmt->bind_param("iiis", $_SESSION['user_id'], $event_id, $rating, $review_text);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Review submitted successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error submitting review']);
}
?>