<?php
require_once '../../auth.php';
requireAdminLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Process form data
$title = sanitize_input($_POST['title']);
$category_id = (int)$_POST['category_id'];
$organizer_id = (int)$_POST['organizer_id'];
$location = sanitize_input($_POST['location']);
$address = sanitize_input($_POST['address']);
$date = sanitize_input($_POST['date']);
$start_time = sanitize_input($_POST['start_time']);
$end_time = sanitize_input($_POST['end_time']);
$ticket_price = (float)$_POST['ticket_price'];
$total_seats = (int)$_POST['total_seats'];
$available_seats = (int)$_POST['available_seats'];
$description = sanitize_input($_POST['description']);
$status = sanitize_input($_POST['status']);

// Validate required fields
if (empty($title) || empty($category_id) || empty($organizer_id) || empty($location) || empty($address) || empty($date) || empty($start_time) || empty($end_time) || empty($ticket_price) || empty($total_seats) || empty($available_seats) || empty($description)) {
    echo json_encode(['success' => false, 'message' => 'All required fields must be filled']);
    exit;
}

// Validate that available seats don't exceed total seats
if ($available_seats > $total_seats) {
    echo json_encode(['success' => false, 'message' => 'Available seats cannot exceed total seats']);
    exit;
}

// Handle image upload
$image_path = null;
if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = '../../uploads/events/';
    
    // Create directory if it doesn't exist
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $file_name = time() . '_' . basename($_FILES['image']['name']);
    $target_file = $upload_dir . $file_name;
    
    // Validate file type
    $image_info = getimagesize($_FILES['image']['tmp_name']);
    if ($image_info === false) {
        echo json_encode(['success' => false, 'message' => 'File is not an image']);
        exit;
    }
    
    // Validate file size (max 5MB)
    if ($_FILES['image']['size'] > 5000000) {
        echo json_encode(['success' => false, 'message' => 'File is too large (max 5MB)']);
        exit;
    }
    
    // Validate file extension
    $image_ext = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($image_ext, $allowed_extensions)) {
        echo json_encode(['success' => false, 'message' => 'Only JPG, JPEG, PNG & GIF files are allowed']);
        exit;
    }
    
    if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
        $image_path = 'uploads/events/' . $file_name;
       
    } else {
        echo json_encode(['success' => false, 'message' => 'Error uploading image']);
        exit;
    }
} else {
    // If no image is provided, set image_path to null explicitly
    $image_path = null;
}

// Insert event into database
$query = "INSERT INTO events (title, description, category_id, organizer_id, location, address, date, start_time, end_time, ticket_price, available_seats, total_seats, image, status) 
          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $connection->prepare($query);
$stmt->bind_param("ssiiissssdiiis", $title, $description, $category_id, $organizer_id, $location, $address, $date, $start_time, $end_time, $ticket_price, $available_seats, $total_seats, $image_path, $status);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Event added successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error adding event: ' . $connection->error]);
}

$stmt->close();
?>