<?php
require_once '../../auth.php';
requireAdminLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$category_id = (int)$input['id'];
$new_status = sanitize_input($input['status']);

if (empty($category_id) || empty($new_status)) {
    echo json_encode(['success' => false, 'message' => 'Category ID and status are required']);
    exit;
}

// Validate status
if (!in_array($new_status, ['active', 'inactive'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid status value']);
    exit;
}

// Update category status in database
$query = "UPDATE categories SET status = ? WHERE id = ?";
$stmt = $connection->prepare($query);
$stmt->bind_param("si", $new_status, $category_id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'Category status updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Category not found']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Error updating category status: ' . $connection->error]);
}

$stmt->close();
?>