<?php
require_once '../../auth.php';
requireAdminLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$event_id = (int)$_GET['id'];

if (empty($event_id)) {
    echo json_encode(['success' => false, 'message' => 'Event ID is required']);
    exit;
}

$query = "SELECT * FROM events WHERE id = $event_id";
$event = fetch_one($query);

if ($event) {
    echo json_encode(['success' => true, 'event' => $event]);
} else {
    echo json_encode(['success' => false, 'message' => 'Event not found']);
}
?>