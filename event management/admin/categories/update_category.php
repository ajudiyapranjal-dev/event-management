<?php
require_once '../../auth.php';
requireAdminLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Process form data
$category_id = (int)$_POST['category_id'];
$name = sanitize_input($_POST['name']);
$description = sanitize_input($_POST['description']);
$status = sanitize_input($_POST['status']);

// Validate required fields
if (empty($category_id) || empty($name)) {
    echo json_encode(['success' => false, 'message' => 'Category ID and name are required']);
    exit;
}

// Get current image first
$current_category = fetch_one("SELECT image FROM categories WHERE id = $category_id");
$current_image = $current_category['image'];

// Handle image upload if provided
if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    // If a new image is provided, process it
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
        
        // Delete old image if it exists
        if ($current_image && file_exists('../../' . $current_image)) {
            unlink('../../' . $current_image);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Error uploading image']);
        exit;
    }
} else {
    // If no new image uploaded, keep the existing image
    $image_path = $current_image;
}

// Update category in database
$query = "UPDATE categories SET name = ?, description = ?, image = ?, status = ? WHERE id = ?";

$stmt = $connection->prepare($query);
$stmt->bind_param("ssssi", $name, $description, $image_path, $status, $category_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Category updated successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error updating category: ' . $connection->error]);
}

$stmt->close();
?>