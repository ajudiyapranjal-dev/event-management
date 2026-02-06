<?php
require_once '../../auth.php';
requireAdminLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$booking_id = (int)$input['id'];
$new_status = sanitize_input($input['status']);

if (empty($booking_id) || empty($new_status)) {
    echo json_encode(['success' => false, 'message' => 'Booking ID and status are required']);
    exit;
}

// Validate status
if (!in_array($new_status, ['confirmed', 'pending', 'cancelled', 'completed'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid status value']);
    exit;
}

// Get current booking to check if we need to update seat availability
$current_booking = fetch_one("SELECT * FROM bookings WHERE id = $booking_id");
if (!$current_booking) {
    echo json_encode(['success' => false, 'message' => 'Booking not found']);
    exit;
}

// Update booking status in database
$query = "UPDATE bookings SET status = ? WHERE id = ?";
$stmt = $connection->prepare($query);
$stmt->bind_param("si", $new_status, $booking_id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        // Update event seat availability based on status change
        $event_id = $current_booking['event_id'];
        $seats_booked = $current_booking['seats_booked'];
        
        // If status changed from confirmed to cancelled, increase available seats
        if ($current_booking['status'] == 'confirmed' && $new_status == 'cancelled') {
            $update_seats_query = "UPDATE events SET available_seats = available_seats + $seats_booked WHERE id = $event_id";
            execute_query($update_seats_query);
        }
        // If status changed from cancelled to confirmed, decrease available seats
        elseif ($current_booking['status'] == 'cancelled' && $new_status == 'confirmed') {
            $update_seats_query = "UPDATE events SET available_seats = available_seats - $seats_booked WHERE id = $event_id AND available_seats >= $seats_booked";
            execute_query($update_seats_query);
        }
        
        echo json_encode(['success' => true, 'message' => 'Booking status updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Booking not found']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Error updating booking status: ' . $connection->error]);
}

$stmt->close();
?>