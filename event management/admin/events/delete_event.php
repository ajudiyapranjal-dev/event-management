<?php
require_once '../../auth.php';
requireAdminLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$event_id = (int)$input['id'];

if (empty($event_id)) {
    echo json_encode(['success' => false, 'message' => 'Event ID is required']);
    exit;
}

// Soft delete by updating status to 'cancelled'
$query = "UPDATE events SET status = 'cancelled' WHERE id = ?";
$stmt = $connection->prepare($query);
$stmt->bind_param("i", $event_id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'Event deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Event not found']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Error deleting event: ' . $connection->error]);
}

$stmt->close();
?>