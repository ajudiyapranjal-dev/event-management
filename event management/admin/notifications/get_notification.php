<?php
require_once '../../auth.php';
requireAdminLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$notification_id = (int)$_GET['id'];

if (empty($notification_id)) {
    echo json_encode(['success' => false, 'message' => 'Notification ID is required']);
    exit;
}

$query = "SELECT n.*, u.full_name as user_name, a.full_name as admin_name 
          FROM notifications n 
          LEFT JOIN users u ON n.user_id = u.id 
          LEFT JOIN admins a ON n.admin_id = a.id 
          WHERE n.id = $notification_id";
$notification = fetch_one($query);

if ($notification) {
    echo json_encode(['success' => true, 'notification' => $notification]);
} else {
    echo json_encode(['success' => false, 'message' => 'Notification not found']);
}
?>