<?php
require_once '../../auth.php';
requireAdminLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$notification_id = (int)$input['id'];

if (empty($notification_id)) {
    echo json_encode(['success' => false, 'message' => 'Notification ID is required']);
    exit;
}

// Delete notification from database
$query = "DELETE FROM notifications WHERE id = ?";
$stmt = $connection->prepare($query);
$stmt->bind_param("i", $notification_id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'Notification deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Notification not found']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Error deleting notification: ' . $connection->error]);
}

$stmt->close();
?>