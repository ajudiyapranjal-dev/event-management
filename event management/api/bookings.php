<?php
require_once 'config.php';

// Helper function to generate booking reference
function generateBookingReference() {
    return 'BK' . date('Ymd') . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
}

// Handle both GET parameters and JSON/POST data for actions
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // For GET requests, check query parameters first, then try JSON body
    if (isset($_GET['action'])) {
        $action = $_GET['action'];
        $input = $_GET;
    } else {
        // Try to read JSON from request body for GET request
        $json_input = json_decode(file_get_contents('php://input'), true);
        if ($json_input && isset($json_input['action'])) {
            $action = $json_input['action'];
            $input = $json_input;
        } else {
            $action = 'get_bookings';
            $input = $_GET;
        }
    }
} else {
    // For POST requests, check JSON data or POST data
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input || !isset($input['action'])) {
        $input = $_POST;
    }
    $action = isset($input['action']) ? $input['action'] : 'get_bookings';
}

// Handle different actions
switch ($action) {
    case 'create_booking':
        // Create a new booking
        $user_id = (int)$input['user_id'];
        $event_id = (int)$input['event_id'];
        $seats_booked = (int)$input['seats_booked'];
        $total_amount = isset($input['total_amount']) ? (float)$input['total_amount'] : 0;

        // Validate required fields
        if (empty($user_id) || empty($event_id) || empty($seats_booked) || $seats_booked <= 0) {
            api_response(false, 'User ID, Event ID, and number of seats are required');
        }

        // Check if event exists and has enough available seats
        $event = fetch_one("SELECT * FROM events WHERE id = $event_id AND status = 'active'");
        if (!$event) {
            api_response(false, 'Event not found or not active');
        }

        if ($event['available_seats'] < $seats_booked) {
            api_response(false, 'Not enough available seats. Only ' . $event['available_seats'] . ' seats available.');
        }

        // Check if user exists
        $user = fetch_one("SELECT * FROM users WHERE id = $user_id AND status = 'active'");
        if (!$user) {
            api_response(false, 'User not found or not active');
        }

        // Calculate total amount if not provided
        if ($total_amount == 0) {
            $total_amount = $event['ticket_price'] * $seats_booked;
        }

        // Generate booking reference
        $booking_reference = generateBookingReference();

        // Insert booking into database
        $query = "INSERT INTO bookings (user_id, event_id, booking_date, booking_time, seats_booked, total_amount, booking_reference, status) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

        $booking_date = date('Y-m-d');
        $booking_time = date('H:i:s');
        $status = 'pending'; // Default status

        $stmt = $connection->prepare($query);
        $stmt->bind_param("iisssdss", $user_id, $event_id, $booking_date, $booking_time, $seats_booked, $total_amount, $booking_reference, $status);

        if ($stmt->execute()) {
            $booking_id = $connection->insert_id;
            
            // Update available seats in event
            $update_seats_query = "UPDATE events SET available_seats = available_seats - $seats_booked WHERE id = $event_id";
            execute_query($update_seats_query);
            
            $booking_data = [
                'id' => $booking_id,
                'booking_reference' => $booking_reference,
                'user_id' => $user_id,
                'event_id' => $event_id,
                'seats_booked' => $seats_booked,
                'total_amount' => $total_amount,
                'status' => 'pending'
            ];
            
            api_response(true, 'Event booked successfully', $booking_data);
        } else {
            api_response(false, 'Error booking event: ' . $connection->error);
        }
        break;
        
    case 'get_user_bookings':
        // Get user bookings
        $user_id = isset($input['user_id']) ? (int)$input['user_id'] : (isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0);
        
        if (empty($user_id)) {
            api_response(false, 'User ID is required');
        }

        // Check if user exists
        $user = fetch_one("SELECT * FROM users WHERE id = $user_id AND status = 'active'");
        if (!$user) {
            api_response(false, 'User not found or not active');
        }

        $query = "SELECT b.*, e.title as event_title, e.date as event_date, e.location as event_location, e.image as event_image 
                  FROM bookings b 
                  JOIN events e ON b.event_id = e.id 
                  WHERE b.user_id = ? 
                  ORDER BY b.created_at DESC";
        
        $stmt = $connection->prepare($query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $bookings = $result->fetch_all(MYSQLI_ASSOC);
        
        api_response(true, 'Bookings retrieved successfully', $bookings);
        break;
        
    case 'cancel_booking':
        // Cancel a booking
        $booking_id = (int)$input['booking_id'];
        $user_id = (int)$input['user_id'];

        // Validate required fields
        if (empty($booking_id) || empty($user_id)) {
            api_response(false, 'Booking ID and User ID are required');
        }

        // Check if booking exists and belongs to user
        $booking = fetch_one("SELECT * FROM bookings WHERE id = $booking_id AND user_id = $user_id");
        if (!$booking) {
            api_response(false, 'Booking not found or does not belong to user');
        }

        if ($booking['status'] === 'cancelled') {
            api_response(false, 'Booking is already cancelled');
        }

        // Update booking status to cancelled
        $update_query = "UPDATE bookings SET status = 'cancelled' WHERE id = ?";
        $stmt = $connection->prepare($update_query);
        $stmt->bind_param("i", $booking_id);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                // Update available seats in event
                $update_seats_query = "UPDATE events SET available_seats = available_seats + ? WHERE id = ?";
                $update_stmt = $connection->prepare($update_seats_query);
                $update_stmt->bind_param("ii", $booking['seats_booked'], $booking['event_id']);
                $update_stmt->execute();
                
                api_response(true, 'Booking cancelled successfully');
            } else {
                api_response(false, 'Booking not found');
            }
        } else {
            api_response(false, 'Error cancelling booking: ' . $connection->error);
        }
        break;
        
    default:
        api_response(false, 'Invalid action');
}
?>