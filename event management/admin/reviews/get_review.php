<?php
require_once '../../auth.php';
requireAdminLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$review_id = (int)$_GET['id'];

if (empty($review_id)) {
    echo json_encode(['success' => false, 'message' => 'Review ID is required']);
    exit;
}

$query = "SELECT r.*, u.full_name as user_name, e.title as event_title 
          FROM reviews r 
          JOIN users u ON r.user_id = u.id 
          JOIN events e ON r.event_id = e.id 
          WHERE r.id = $review_id";
$review = fetch_one($query);

if ($review) {
    echo json_encode(['success' => true, 'review' => $review]);
} else {
    echo json_encode(['success' => false, 'message' => 'Review not found']);
}
?>