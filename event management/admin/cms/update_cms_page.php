<?php
require_once '../../auth.php';
requireAdminLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$page = sanitize_input($input['page']);
$content = $input['content'];

if (empty($page) || !isset($content)) {
    echo json_encode(['success' => false, 'message' => 'Page name and content are required']);
    exit;
}

// Validate page name
$valid_pages = ['about_us', 'contact_us', 'terms_conditions', 'privacy_policy'];
if (!in_array($page, $valid_pages)) {
    echo json_encode(['success' => false, 'message' => 'Invalid page name']);
    exit;
}

// Check if the setting exists
$existing_setting = fetch_one("SELECT id FROM settings WHERE setting_key = '$page'");

if ($existing_setting) {
    // Update existing setting
    $query = "UPDATE settings SET setting_value = ? WHERE setting_key = ?";
    $stmt = $connection->prepare($query);
    $stmt->bind_param("ss", $content, $page);
} else {
    // Insert new setting
    $query = "INSERT INTO settings (setting_key, setting_value, description) VALUES (?, ?, ?)";
    $stmt = $connection->prepare($query);
    $page_descriptions = [
        'about_us' => 'About Us page content',
        'contact_us' => 'Contact Us page content',
        'terms_conditions' => 'Terms & Conditions page content',
        'privacy_policy' => 'Privacy Policy page content'
    ];
    $description = $page_descriptions[$page] ?? 'CMS Page Content';
    $stmt->bind_param("sss", $page, $content, $description);
}

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Page updated successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error updating page: ' . $connection->error]);
}

$stmt->close();
?>