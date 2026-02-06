<?php
require_once '../../auth.php';
requireAdminLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$user_id = (int)$input['id'];
$new_status = sanitize_input($input['status']);

if (empty($user_id) || empty($new_status)) {
    echo json_encode(['success' => false, 'message' => 'User ID and status are required']);
    exit;
}

// Validate status
if (!in_array($new_status, ['active', 'inactive', 'suspended'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid status value']);
    exit;
}

// Update user status in database
$query = "UPDATE users SET status = ? WHERE id = ?";
$stmt = $connection->prepare($query);
$stmt->bind_param("si", $new_status, $user_id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'User status updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'User not found']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Error updating user status: ' . $connection->error]);
}

$stmt->close();
?>