<?php
require_once '../../auth.php';
requireAdminLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Process form data
$name = sanitize_input($_POST['name']);
$description = sanitize_input($_POST['description']);
$status = sanitize_input($_POST['status']);

// Validate required fields
if (empty($name)) {
    echo json_encode(['success' => false, 'message' => 'Category name is required']);
    exit;
}

// Handle image upload
$image_path = null;
if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = '../../uploads/categories/';
    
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
        $image_path = 'uploads/categories/' . $file_name;
    } else {
        echo json_encode(['success' => false, 'message' => 'Error uploading image']);
        exit;
    }
}

// Insert category into database
$query = "INSERT INTO categories (name, description, image, status) VALUES (?, ?, ?, ?)";

$stmt = $connection->prepare($query);
$stmt->bind_param("ssss", $name, $description, $image_path, $status);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Category added successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error adding category: ' . $connection->error]);
}

$stmt->close();
?>