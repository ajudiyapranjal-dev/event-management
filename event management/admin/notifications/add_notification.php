<?php
require_once '../../auth.php';
requireAdminLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$title = sanitize_input($input['title']);
$message = sanitize_input($input['message']);
$type = sanitize_input($input['type']);
$target_type = sanitize_input($input['target_type']);
$target_id = $input['target_id'] ?? null;

if (empty($title) || empty($message) || empty($type) || empty($target_type)) {
    echo json_encode(['success' => false, 'message' => 'All required fields must be filled']);
    exit;
}

// Validate type
if (!in_array($type, ['info', 'warning', 'success', 'error'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid notification type']);
    exit;
}

// Validate target type
if (!in_array($target_type, ['all', 'user', 'admin'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid target type']);
    exit;
}

// Validate target ID if specified
$user_id = null;
$admin_id = null;

if ($target_type === 'user' && !empty($target_id)) {
    $user_id = (int)$target_id;
    // Verify user exists
    $user = fetch_one("SELECT id FROM users WHERE id = $user_id");
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
} elseif ($target_type === 'admin' && !empty($target_id)) {
    $admin_id = (int)$target_id;
    // Verify admin exists
    $admin = fetch_one("SELECT id FROM admins WHERE id = $admin_id");
    if (!$admin) {
        echo json_encode(['success' => false, 'message' => 'Admin not found']);
        exit;
    }
} elseif ($target_type === 'all') {
    // For all notifications, both user_id and admin_id will be null
    $user_id = null;
    $admin_id = null;
}

// Insert notification into database
$query = "INSERT INTO notifications (user_id, admin_id, title, message, type) VALUES (?, ?, ?, ?, ?)";

$stmt = $connection->prepare($query);
$stmt->bind_param("iisss", $user_id, $admin_id, $title, $message, $type);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Notification added successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error adding notification: ' . $connection->error]);
}

$stmt->close();
?>