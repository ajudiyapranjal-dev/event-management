<?php
require_once '../../auth.php';
requireAdminLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$payment_id = (int)$input['id'];
$new_status = sanitize_input($input['status']);

if (empty($payment_id) || empty($new_status)) {
    echo json_encode(['success' => false, 'message' => 'Payment ID and status are required']);
    exit;
}

// Validate status
if (!in_array($new_status, ['pending', 'completed', 'failed', 'refunded'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid status value']);
    exit;
}

// Get current payment to check if we need to update related records
$current_payment = fetch_one("SELECT * FROM payments WHERE id = $payment_id");
if (!$current_payment) {
    echo json_encode(['success' => false, 'message' => 'Payment not found']);
    exit;
}

// Update payment status in database
$query = "UPDATE payments SET payment_status = ? WHERE id = ?";
$stmt = $connection->prepare($query);
$stmt->bind_param("si", $new_status, $payment_id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        // Update booking status based on payment status
        $booking_id = $current_payment['booking_id'];
        
        // If payment status changed to completed, confirm the booking
        if ($new_status == 'completed' && $current_payment['payment_status'] != 'completed') {
            $update_booking_query = "UPDATE bookings SET status = 'confirmed' WHERE id = $booking_id";
            execute_query($update_booking_query);
        }
        // If payment status changed from completed to refunded, update booking status
        elseif ($current_payment['payment_status'] == 'completed' && $new_status == 'refunded') {
            $update_booking_query = "UPDATE bookings SET status = 'cancelled' WHERE id = $booking_id";
            execute_query($update_booking_query);
        }
        
        echo json_encode(['success' => true, 'message' => 'Payment status updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Payment not found']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Error updating payment status: ' . $connection->error]);
}

$stmt->close();
?>