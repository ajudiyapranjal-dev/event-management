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

if (empty($category_id)) {
    echo json_encode(['success' => false, 'message' => 'Category ID is required']);
    exit;
}

// Check if category has events associated with it
$event_count = fetch_one("SELECT COUNT(*) as count FROM events WHERE category_id = $category_id")['count'];

if ($event_count > 0) {
    echo json_encode(['success' => false, 'message' => 'Cannot delete category with associated events']);
    exit;
}

// Delete category from database
$query = "DELETE FROM categories WHERE id = ?";
$stmt = $connection->prepare($query);
$stmt->bind_param("i", $category_id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'Category deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Category not found']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Error deleting category: ' . $connection->error]);
}

$stmt->close();
?>