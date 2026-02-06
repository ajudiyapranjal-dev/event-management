<?php
require_once '../../auth.php';
requireAdminLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Process form data
$site_name = sanitize_input($_POST['site_name']);
$site_email = sanitize_input($_POST['site_email']);
$currency = sanitize_input($_POST['currency']);
$contact_phone = sanitize_input($_POST['contact_phone']);
$address = sanitize_input($_POST['address']);
$social_facebook = sanitize_input($_POST['social_facebook']);
$social_twitter = sanitize_input($_POST['social_twitter']);
$social_instagram = sanitize_input($_POST['social_instagram']);

// Validate required fields
if (empty($site_name) || empty($site_email)) {
    echo json_encode(['success' => false, 'message' => 'Site name and email are required']);
    exit;
}

// Validate email format
if (!isValidEmail($site_email)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email format']);
    exit;
}

// Handle logo upload if provided
$logo_path = null;
if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = '../../uploads/logos/';
    
    // Create directory if it doesn't exist
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $file_name = time() . '_' . basename($_FILES['logo']['name']);
    $target_file = $upload_dir . $file_name;
    
    // Validate file type
    $image_info = getimagesize($_FILES['logo']['tmp_name']);
    if ($image_info === false) {
        echo json_encode(['success' => false, 'message' => 'File is not an image']);
        exit;
    }
    
    // Validate file size (max 5MB)
    if ($_FILES['logo']['size'] > 5000000) {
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
    
    if (move_uploaded_file($_FILES['logo']['tmp_name'], $target_file)) {
        $logo_path = 'uploads/logos/' . $file_name;
    } else {
        echo json_encode(['success' => false, 'message' => 'Error uploading logo']);
        exit;
    }
}

// Update settings in database
$settings_updates = [
    'site_name' => $site_name,
    'site_email' => $site_email,
    'currency' => $currency,
    'contact_phone' => $contact_phone,
    'address' => $address,
    'social_facebook' => $social_facebook,
    'social_twitter' => $social_twitter,
    'social_instagram' => $social_instagram
];

$success = true;
$message = '';

foreach ($settings_updates as $key => $value) {
    $check_query = "SELECT id FROM settings WHERE setting_key = ?";
    $check_stmt = $connection->prepare($check_query);
    $check_stmt->bind_param("s", $key);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Update existing setting
        $update_query = "UPDATE settings SET setting_value = ? WHERE setting_key = ?";
        $update_stmt = $connection->prepare($update_query);
        $update_stmt->bind_param("ss", $value, $key);
        if (!$update_stmt->execute()) {
            $success = false;
            $message = 'Error updating ' . $key . ': ' . $connection->error;
            break;
        }
    } else {
        // Insert new setting
        $insert_query = "INSERT INTO settings (setting_key, setting_value, description) VALUES (?, ?, ?)";
        $desc_map = [
            'site_name' => 'Name of the website',
            'site_email' => 'Contact email for the website',
            'currency' => 'Currency for payments',
            'contact_phone' => 'Contact phone number',
            'address' => 'Address of the organization',
            'social_facebook' => 'Facebook page URL',
            'social_twitter' => 'Twitter page URL',
            'social_instagram' => 'Instagram page URL'
        ];
        $description = $desc_map[$key] ?? $key . ' setting';
        
        $insert_stmt = $connection->prepare($insert_query);
        $insert_stmt->bind_param("sss", $key, $value, $description);
        if (!$insert_stmt->execute()) {
            $success = false;
            $message = 'Error inserting ' . $key . ': ' . $connection->error;
            break;
        }
    }
}

// Update logo path if new logo was uploaded
if ($logo_path !== null) {
    $check_query = "SELECT id FROM settings WHERE setting_key = 'logo_path'";
    $check_stmt = $connection->prepare($check_query);
    $check_stmt->bind_param("s", 'logo_path');
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Update existing logo path
        $update_query = "UPDATE settings SET setting_value = ? WHERE setting_key = 'logo_path'";
        $update_stmt = $connection->prepare($update_query);
        $update_stmt->bind_param("s", $logo_path);
        if (!$update_stmt->execute()) {
            $success = false;
            $message = 'Error updating logo path: ' . $connection->error;
        }
    } else {
        // Insert new logo path
        $insert_query = "INSERT INTO settings (setting_key, setting_value, description) VALUES ('logo_path', ?, 'Path to website logo')";
        $insert_stmt = $connection->prepare($insert_query);
        $insert_stmt->bind_param("s", $logo_path);
        if (!$insert_stmt->execute()) {
            $success = false;
            $message = 'Error inserting logo path: ' . $connection->error;
        }
    }
}

if ($success) {
    echo json_encode(['success' => true, 'message' => 'Settings updated successfully']);
} else {
    echo json_encode(['success' => false, 'message' => $message]);
}
?>