<?php
require_once 'config.php';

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
            $action = 'get_payments';
            $input = $_GET;
        }
    }
} else {
    // For POST requests, check JSON data or POST data
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input || !isset($input['action'])) {
        $input = $_POST;
    }
    $action = isset($input['action']) ? $input['action'] : 'get_payments';
}

// Handle different actions
switch ($action) {
    case 'process_payment':
        // Process payment
        $booking_id = (int)$input['booking_id'];
        $user_id = isset($input['user_id']) ? (int)$input['user_id'] : 0; // user_id might not be in original request
        $amount = (float)$input['amount'];
        $payment_method = sanitize_input($input['payment_method']);
        
        // If user_id is not provided, get it from the booking
        if (empty($user_id)) {
            $booking = fetch_one("SELECT user_id FROM bookings WHERE id = $booking_id");
            if ($booking) {
                $user_id = $booking['user_id'];
            }
        }
        
        // Generate transaction ID if not provided
        $transaction_id = isset($input['transaction_id']) ? sanitize_input($input['transaction_id']) : 'TXN' . time() . rand(1000, 9999);

        // Validate required fields
        if (empty($booking_id) || empty($user_id) || empty($amount) || empty($payment_method)) {
            api_response(false, 'Booking ID, User ID, Amount, and Payment Method are required');
        }

        // Validate payment method
        $valid_payment_methods = ['credit_card', 'debit_card', 'paypal', 'bank_transfer', 'cash'];
        if (!in_array($payment_method, $valid_payment_methods)) {
            api_response(false, 'Invalid payment method');
        }

        // Check if booking exists and belongs to user
        $booking = fetch_one("SELECT * FROM bookings WHERE id = $booking_id AND user_id = $user_id");
        if (!$booking) {
            api_response(false, 'Booking not found or does not belong to user');
        }

        // Verify the amount matches the booking total
        if (abs($booking['total_amount'] - $amount) > 0.01) { // Using small delta for float comparison
            api_response(false, 'Payment amount does not match booking total');
        }

        // Check if payment already exists for this booking
        $existing_payment = fetch_one("SELECT * FROM payments WHERE booking_id = $booking_id");
        if ($existing_payment) {
            api_response(false, 'Payment already exists for this booking');
        }

        // Insert payment into database
        $query = "INSERT INTO payments (booking_id, user_id, amount, payment_method, transaction_id, payment_status, payment_date) 
                  VALUES (?, ?, ?, ?, ?, ?, ?)";

        $payment_date = date('Y-m-d H:i:s');
        $payment_status = 'completed'; // Assuming payment is completed

        $stmt = $connection->prepare($query);
        $stmt->bind_param("iidssss", $booking_id, $user_id, $amount, $payment_method, $transaction_id, $payment_status, $payment_date);

        if ($stmt->execute()) {
            $payment_id = $connection->insert_id;
            
            // Update booking status to confirmed
            $update_booking_query = "UPDATE bookings SET status = 'confirmed' WHERE id = $booking_id";
            execute_query($update_booking_query);
            
            $payment_data = [
                'id' => $payment_id,
                'booking_id' => $booking_id,
                'user_id' => $user_id,
                'amount' => $amount,
                'payment_method' => $payment_method,
                'transaction_id' => $transaction_id,
                'payment_status' => $payment_status,
                'payment_date' => $payment_date
            ];
            
            api_response(true, 'Payment processed successfully', $payment_data);
        } else {
            api_response(false, 'Error processing payment: ' . $connection->error);
        }
        break;
        
    case 'get_user_payments':
        // Get user payment history
        $user_id = isset($input['user_id']) ? (int)$input['user_id'] : (isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0);
        
        if (empty($user_id)) {
            api_response(false, 'User ID is required');
        }

        // Check if user exists
        $user = fetch_one("SELECT * FROM users WHERE id = $user_id AND status = 'active'");
        if (!$user) {
            api_response(false, 'User not found or not active');
        }

        $query = "SELECT p.*, b.booking_reference, e.title as event_title 
                  FROM payments p 
                  JOIN bookings b ON p.booking_id = b.id 
                  JOIN events e ON b.event_id = e.id 
                  WHERE p.user_id = ? 
                  ORDER BY p.created_at DESC";
        
        $stmt = $connection->prepare($query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $payments = $result->fetch_all(MYSQLI_ASSOC);
        
        api_response(true, 'Payment history retrieved successfully', $payments);
        break;
        
    default:
        api_response(false, 'Invalid action');
}
?>