<?php
require_once 'config.php';

// Helper function to get average rating for an event
function getAverageRatingForEvent($event_id) {
    global $connection;
    $query = "SELECT AVG(rating) as avg_rating FROM reviews WHERE event_id = ? AND status = 'approved'";
    $stmt = $connection->prepare($query);
    $stmt->bind_param("i", $event_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row['avg_rating'] ? round($row['avg_rating'], 2) : 0;
}

// Use the sanitize_input function from main config.php
function sanitize_input_wrapper($data) {
    if (is_array($data)) {
        return array_map('sanitize_input_wrapper', $data);
    }
    
    return sanitize_input($data);
}

// Handle both GET parameters and JSON/POST data for actions
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // For GET requests, check if action and id are provided
    $action = isset($_GET['action']) ? $_GET['action'] : 'get_events';
    $event_id = isset($_GET['id']) ? (int)$_GET['id'] : null;
    $input = $_GET; // Use GET data for input
} else {
    // For POST requests, check JSON data or POST data
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input || !isset($input['action'])) {
        $input = $_POST;
    }
    $action = isset($input['action']) ? $input['action'] : 'get_events';
    $event_id = isset($input['id']) ? (int)$input['id'] : (isset($input['event_id']) ? (int)$input['event_id'] : null);
}

// Handle different actions
switch ($action) {
    case 'get_events':
        // Get all events with pagination
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $offset = ($page - 1) * $limit;
        
        $query = "SELECT e.*, c.name as category_name, u.full_name as organizer_name 
                  FROM events e 
                  JOIN categories c ON e.category_id = c.id 
                  JOIN users u ON e.organizer_id = u.id 
                  WHERE e.status = 'active'
                  ORDER BY e.created_at DESC 
                  LIMIT $limit OFFSET $offset";
        
        $events = fetch_all($query);
        
        // Get total count for pagination
        $count_query = "SELECT COUNT(*) as total FROM events WHERE status = 'active'";
        $total_result = fetch_one($count_query);
        $total = $total_result['total'];
        
        $response = [
            'events' => $events,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $total,
                'total_pages' => ceil($total / $limit)
            ]
        ];
        
        api_response(true, 'Events retrieved successfully', $response);
        break;
        
    case 'get_event':
        // Get single event
        if (!$event_id) {
            api_response(false, 'Event ID is required');
        }
        
        $query = "SELECT e.*, c.name as category_name, u.full_name as organizer_name 
                  FROM events e 
                  JOIN categories c ON e.category_id = c.id 
                  JOIN users u ON e.organizer_id = u.id 
                  WHERE e.id = ? AND e.status = 'active'";
        
        $stmt = $connection->prepare($query);
        $stmt->bind_param("i", $event_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $event = $result->fetch_assoc();
        
        if ($event) {
            // Get average rating for the event
            $avg_rating = getAverageRatingForEvent($event_id);
            $event['average_rating'] = $avg_rating;
            
            // Get number of reviews
            $review_count = fetch_one("SELECT COUNT(*) as count FROM reviews WHERE event_id = $event_id AND status = 'approved'")['count'];
            $event['review_count'] = $review_count;
            
            api_response(true, 'Event retrieved successfully', $event);
        } else {
            api_response(false, 'Event not found');
        }
        break;
        
    case 'add_event':
        // Add new event
        $title = sanitize_input_wrapper($input['title']);
        $description = sanitize_input_wrapper($input['description']);
        $category_id = (int)$input['category_id'];
        $organizer_id = (int)$input['organizer_id'];
        $location = sanitize_input_wrapper($input['location']);
        $address = sanitize_input_wrapper($input['address']);
        $date = sanitize_input_wrapper($input['date']);
        $start_time = sanitize_input_wrapper($input['start_time']);
        $end_time = sanitize_input_wrapper($input['end_time']);
        $ticket_price = (float)$input['ticket_price'];
        $total_seats = (int)$input['total_seats'];
        $available_seats = (int)$input['available_seats'];
        $status = sanitize_input_wrapper($input['status']);
        $image = isset($input['image']) ? sanitize_input_wrapper($input['image']) : null;

        // Validate required fields
        if (empty($title) || empty($category_id) || empty($organizer_id) || empty($location) || empty($address) || empty($date) || empty($start_time) || empty($end_time) || empty($ticket_price) || empty($total_seats) || empty($available_seats)) {
            api_response(false, 'All required fields must be filled');
        }

        // Validate that available seats don't exceed total seats
        if ($available_seats > $total_seats) {
            api_response(false, 'Available seats cannot exceed total seats');
        }

        // Insert event into database
        $query = "INSERT INTO events (title, description, category_id, organizer_id, location, address, date, start_time, end_time, ticket_price, available_seats, total_seats, image, status) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $connection->prepare($query);
        $stmt->bind_param("ssiiissssdiiis", $title, $description, $category_id, $organizer_id, $location, $address, $date, $start_time, $end_time, $ticket_price, $available_seats, $total_seats, $image, $status);

        if ($stmt->execute()) {
            $event_id = $connection->insert_id;
            api_response(true, 'Event added successfully', ['id' => $event_id]);
        } else {
            api_response(false, 'Error adding event: ' . $connection->error);
        }
        break;
        
    case 'update_event':
        // Update event
        $event_id = isset($input['id']) ? (int)$input['id'] : (isset($input['event_id']) ? (int)$input['event_id'] : 0);
        $title = sanitize_input_wrapper($input['title']);
        $description = sanitize_input_wrapper($input['description']);
        $category_id = (int)$input['category_id'];
        $organizer_id = (int)$input['organizer_id'];
        $location = sanitize_input_wrapper($input['location']);
        $address = sanitize_input_wrapper($input['address']);
        $date = sanitize_input_wrapper($input['date']);
        $start_time = sanitize_input_wrapper($input['start_time']);
        $end_time = sanitize_input_wrapper($input['end_time']);
        $ticket_price = (float)$input['ticket_price'];
        $total_seats = (int)$input['total_seats'];
        $available_seats = (int)$input['available_seats'];
        $status = sanitize_input_wrapper($input['status']);
        $image = isset($input['image']) ? sanitize_input_wrapper($input['image']) : null;

        // Validate required fields
        if (empty($event_id) || empty($title) || empty($category_id) || empty($organizer_id) || empty($location) || empty($address) || empty($date) || empty($start_time) || empty($end_time) || empty($ticket_price) || empty($total_seats) || empty($available_seats)) {
            api_response(false, 'All required fields must be filled');
        }

        // Validate that available seats don't exceed total seats
        if ($available_seats > $total_seats) {
            api_response(false, 'Available seats cannot exceed total seats');
        }

        // Update event in database
        if ($image) {
            // Update with image
            $query = "UPDATE events SET title = ?, description = ?, category_id = ?, organizer_id = ?, location = ?, address = ?, date = ?, start_time = ?, end_time = ?, ticket_price = ?, available_seats = ?, total_seats = ?, image = ?, status = ? WHERE id = ?";
            $stmt = $connection->prepare($query);
            $stmt->bind_param("ssiiissssdiiisi", $title, $description, $category_id, $organizer_id, $location, $address, $date, $start_time, $end_time, $ticket_price, $available_seats, $total_seats, $image, $status, $event_id);
        } else {
            // Update without image
            $query = "UPDATE events SET title = ?, description = ?, category_id = ?, organizer_id = ?, location = ?, address = ?, date = ?, start_time = ?, end_time = ?, ticket_price = ?, available_seats = ?, total_seats = ?, status = ? WHERE id = ?";
            $stmt = $connection->prepare($query);
            $stmt->bind_param("ssiiissssdiiis", $title, $description, $category_id, $organizer_id, $location, $address, $date, $start_time, $end_time, $ticket_price, $available_seats, $total_seats, $status, $event_id);
        }

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                api_response(true, 'Event updated successfully');
            } else {
                api_response(false, 'Event not found');
            }
        } else {
            api_response(false, 'Error updating event: ' . $connection->error);
        }
        break;
        
    case 'delete_event':
        // Delete event (soft delete)
        $event_id = isset($input['id']) ? (int)$input['id'] : (isset($input['event_id']) ? (int)$input['event_id'] : 0);

        if (empty($event_id)) {
            api_response(false, 'Event ID is required');
        }

        // Soft delete by updating status to 'cancelled'
        $query = "UPDATE events SET status = 'cancelled' WHERE id = ?";
        $stmt = $connection->prepare($query);
        $stmt->bind_param("i", $event_id);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                api_response(true, 'Event deleted successfully');
            } else {
                api_response(false, 'Event not found');
            }
        } else {
            api_response(false, 'Error deleting event: ' . $connection->error);
        }
        break;
        
    default:
        api_response(false, 'Invalid action');
}
?>