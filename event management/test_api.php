<?php
header('Content-Type: application/json');

// For debugging purposes, let's see what data is being received
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo json_encode([
        'message' => 'Debug info',
        'post_data' => $_POST,
        'content_type' => $_SERVER['CONTENT_TYPE'] ?? 'Not set',
        'raw_input' => file_get_contents('php://input')
    ]);
} else {
    echo json_encode([
        'message' => 'Method not POST',
        'method' => $_SERVER['REQUEST_METHOD']
    ]);
}
?>