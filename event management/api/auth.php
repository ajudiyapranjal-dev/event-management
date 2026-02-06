<?php
require_once 'config.php';

// Helper functions
header('Content-Type: application/json');

// Helper functions for user validation
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function emailExists($email) {
    global $connection;
    $query = "SELECT id FROM users WHERE email = ?";
    $stmt = $connection->prepare($query);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->num_rows > 0;
}

function usernameExists($username) {
    global $connection;
    $query = "SELECT id FROM users WHERE username = ?";
    $stmt = $connection->prepare($query);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->num_rows > 0;
}

function generateUsername($full_name) {
    $username = strtolower(str_replace(' ', '_', $full_name));
    $original_username = $username;
    $counter = 1;
    
    // Check if username exists, if so append a number
    while (usernameExists($username)) {
        $username = $original_username . $counter;
        $counter++;
    }
    
    return $username;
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
            $action = 'default';
            $input = $_GET;
        }
    }
} else {
    // For POST requests, check JSON data or POST data
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input || !isset($input['action'])) {
        $input = $_POST;
    }
    $action = isset($input['action']) ? $input['action'] : 'default';
}

if (($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'GET') && $action !== 'default') {
    switch ($action) {
        case 'get_profile':
            $user_id = isset($input['user_id']) ? (int)$input['user_id'] : (isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0);
            
            if (empty($user_id)) {
                api_response(false, 'User ID is required');
            }
            
            // Get user from database
            $query = "SELECT id, username, email, full_name, phone, address, profile_image, created_at FROM users WHERE id = ? AND status = 'active'";
            $stmt = $connection->prepare($query);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            
            if ($user) {
                // Return user data (without sensitive information)
                $profile_image_url = null;
                if ($user['profile_image']) {
                    $profile_image_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['SCRIPT_NAME'])) . '/' . $user['profile_image'];
                }
                
                $user_data = [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'full_name' => $user['full_name'],
                    'phone' => $user['phone'],
                    'address' => $user['address'],
                    'profile_image' => $profile_image_url,
                    'created_at' => $user['created_at']
                ];
                
                api_response(true, 'Profile retrieved successfully', $user_data);
            } else {
                api_response(false, 'User not found');
            }
            break;
            
        case 'update_profile':
            $user_id = isset($input['user_id']) ? (int)$input['user_id'] : 0;
            $full_name = sanitize_input_wrapper($input['full_name']);
            $email = sanitize_input_wrapper($input['email']);
            $phone = sanitize_input_wrapper($input['phone']);
            $address = sanitize_input_wrapper($input['address']);
            
            if (empty($user_id) || empty($full_name) || empty($email)) {
                api_response(false, 'User ID, Full Name, and Email are required');
            }
            
            // Check if email already exists for another user
            $check_query = "SELECT id FROM users WHERE email = ? AND id != ?";
            $check_stmt = $connection->prepare($check_query);
            $check_stmt->bind_param("si", $email, $user_id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows > 0) {
                api_response(false, 'Email already exists for another user');
            }
            
            // Update user in database
            $query = "UPDATE users SET full_name = ?, email = ?, phone = ?, address = ? WHERE id = ?";
            $stmt = $connection->prepare($query);
            $stmt->bind_param("ssssi", $full_name, $email, $phone, $address, $user_id);
            
            if ($stmt->execute()) {
                api_response(true, 'Profile updated successfully');
            } else {
                api_response(false, 'Error updating profile: ' . $connection->error);
            }
            break;
            
        case 'register':
            $full_name = sanitize_input_wrapper($input['full_name']);
            $email = sanitize_input_wrapper($input['email']);
            $password = $input['password'];
            $phone = sanitize_input_wrapper($input['phone']);
            $address = sanitize_input_wrapper($input['address']);
            
            // Generate a unique username based on full name
            $username = generateUsername($full_name);

            // Validate input
            if (empty($full_name) || empty($email) || empty($password) || empty($phone) || empty($address)) {
                api_response(false, 'All fields are required');
            }

            // Validate email format
            if (!isValidEmail($email)) {
                api_response(false, 'Invalid email format');
            }

            // Check if user already exists
            if (emailExists($email)) {
                api_response(false, 'Email already exists');
            }

            if (usernameExists($username)) {
                api_response(false, 'Username already exists');
            }

            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert user into database
            $query = "INSERT INTO users (username, email, password, full_name, phone, address) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $connection->prepare($query);
            $stmt->bind_param("ssssss", $username, $email, $hashed_password, $full_name, $phone, $address);

            if ($stmt->execute()) {
                api_response(true, 'User registered successfully');
            } else {
                api_response(false, 'Error registering user: ' . $connection->error);
            }
            break;
            
        case 'login':
            $email = sanitize_input_wrapper($input['email']);
            $password = $input['password'];

            // Validate input
            if (empty($email) || empty($password)) {
                api_response(false, 'Email and password are required');
            }

            // Get user from database
            $query = "SELECT * FROM users WHERE email = ? AND status = 'active'";
            $stmt = $connection->prepare($query);
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();

            if ($user && password_verify($password, $user['password'])) {
                // Update last login time
                $current_time = date('Y-m-d H:i:s');
                $update_query = "UPDATE users SET last_login = ? WHERE id = ?";
                $update_stmt = $connection->prepare($update_query);
                $update_stmt->bind_param("si", $current_time, $user['id']);
                $update_stmt->execute();

                // Return user data (without password)
                $user_data = [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'full_name' => $user['full_name'],
                    'created_at' => $user['created_at']
                ];

                api_response(true, 'Login successful', $user_data);
            } else {
                api_response(false, 'Invalid email or password');
            }
            break;
            
        case 'logout':
            // For a stateless API, we just return success
            // In a real application, you might implement token invalidation
            api_response(true, 'Logout successful');
            break;
            
        default:
            api_response(false, 'Invalid action');
    }
} else {
    api_response(false, 'Invalid request method or missing action');
}
?>