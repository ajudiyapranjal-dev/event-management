<?php
require_once '../../auth.php';
requireAdminLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$review_id = (int)$input['id'];
$new_status = sanitize_input($input['status']);

if (empty($review_id) || empty($new_status)) {
    echo json_encode(['success' => false, 'message' => 'Review ID and status are required']);
    exit;
}

// Validate status
if (!in_array($new_status, ['pending', 'approved', 'rejected'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid status value']);
    exit;
}

// Update review status in database
$query = "UPDATE reviews SET status = ? WHERE id = ?";
$stmt = $connection->prepare($query);
$stmt->bind_param("si", $new_status, $review_id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'Review status updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Review not found']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Error updating review status: ' . $connection->error]);
}

$stmt->close();
?>