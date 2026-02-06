<?php
require_once '../../auth.php';
requireAdminLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$booking_id = (int)$_GET['id'];

if (empty($booking_id)) {
    echo json_encode(['success' => false, 'message' => 'Booking ID is required']);
    exit;
}

$query = "SELECT b.*, u.full_name as user_name, u.email as user_email, u.phone as user_phone, e.title as event_title, e.date as event_date, e.location as event_location 
          FROM bookings b 
          JOIN users u ON b.user_id = u.id 
          JOIN events e ON b.event_id = e.id 
          WHERE b.id = $booking_id";
$booking = fetch_one($query);

if ($booking) {
    echo json_encode(['success' => true, 'booking' => $booking]);
} else {
    echo json_encode(['success' => false, 'message' => 'Booking not found']);
}
?>