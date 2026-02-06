<?php
require_once '../../auth.php';
requireAdminLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$payment_id = (int)$_GET['id'];

if (empty($payment_id)) {
    echo json_encode(['success' => false, 'message' => 'Payment ID is required']);
    exit;
}

$query = "SELECT p.*, u.full_name as user_name, u.email as user_email, b.booking_reference as booking_ref 
          FROM payments p 
          JOIN users u ON p.user_id = u.id 
          JOIN bookings b ON p.booking_id = b.id 
          WHERE p.id = $payment_id";
$payment = fetch_one($query);

if ($payment) {
    echo json_encode(['success' => true, 'payment' => $payment]);
} else {
    echo json_encode(['success' => false, 'message' => 'Payment not found']);
}
?>