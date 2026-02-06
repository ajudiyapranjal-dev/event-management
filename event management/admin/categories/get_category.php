<?php
require_once '../../auth.php';
requireAdminLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$category_id = (int)$_GET['id'];

if (empty($category_id)) {
    echo json_encode(['success' => false, 'message' => 'Category ID is required']);
    exit;
}

$query = "SELECT * FROM categories WHERE id = $category_id";
$category = fetch_one($query);

if ($category) {
    echo json_encode(['success' => true, 'category' => $category]);
} else {
    echo json_encode(['success' => false, 'message' => 'Category not found']);
}
?>