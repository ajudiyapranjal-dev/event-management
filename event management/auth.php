<?php
session_start();

// Include database configuration
require_once 'config.php';

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Check if admin is logged in
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

// Get current user details
function getCurrentUser() {
    if (isLoggedIn()) {
        $user_id = $_SESSION['user_id'];
        $query = "SELECT * FROM users WHERE id = '$user_id' AND status = 'active'";
        return fetch_one($query);
    }
    return null;
}

// Get current admin details
function getCurrentAdmin() {
    if (isAdminLoggedIn()) {
        $admin_id = $_SESSION['admin_id'];
        $query = "SELECT * FROM admins WHERE id = '$admin_id' AND status = 'active'";
        return fetch_one($query);
    }
    return null;
}

// User login function
function userLogin($email, $password) {
    global $connection;
    
    $email = sanitize_input($email);
    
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
        
        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['full_name'] = $user['full_name'];
        
        return true;
    }
    
    return false;
}

// Admin login function
function adminLogin($username, $password) {
    global $connection;
    
    $username = sanitize_input($username);
    
    // Get admin from database
    $query = "SELECT * FROM admins WHERE username = ? AND status = 'active'";
    $stmt = $connection->prepare($query);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $admin = $result->fetch_assoc();
    
    if ($admin && password_verify($password, $admin['password'])) {
        // Update last login time
        $current_time = date('Y-m-d H:i:s');
        $update_query = "UPDATE admins SET last_login = ? WHERE id = ?";
        $update_stmt = $connection->prepare($update_query);
        $update_stmt->bind_param("si", $current_time, $admin['id']);
        $update_stmt->execute();
        
        // Set session variables
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['admin_email'] = $admin['email'];
        $_SESSION['admin_full_name'] = $admin['full_name'];
        $_SESSION['admin_role'] = $admin['role'];
        
        return true;
    }
    
    return false;
}

// User logout function
function userLogout() {
    // Unset all session variables
    unset($_SESSION['user_id']);
    unset($_SESSION['username']);
    unset($_SESSION['email']);
    unset($_SESSION['full_name']);
    
    // Destroy the session
    session_destroy();
    
    // Regenerate session ID for security
    session_start();
    
    return true;
}

// Admin logout function
function adminLogout() {
    // Unset all admin session variables
    unset($_SESSION['admin_id']);
    unset($_SESSION['admin_username']);
    unset($_SESSION['admin_email']);
    unset($_SESSION['admin_full_name']);
    unset($_SESSION['admin_role']);
    
    // Destroy the session
    session_destroy();
    
    // Regenerate session ID for security
    session_start();
    
    return true;
}

// Redirect to login if not authenticated
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

// Redirect to admin login if not authenticated as admin
function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        header("Location: admin/auth/login.php");
        exit();
    }
}

// Get system settings
function getSetting($key) {
    $query = "SELECT setting_value FROM settings WHERE setting_key = '" . sanitize_input($key) . "'";
    $result = fetch_one($query);
    return $result ? $result['setting_value'] : null;
}

// Get all system settings
function getAllSettings() {
    $query = "SELECT * FROM settings";
    return fetch_all($query);
}

// Check if email exists
function emailExists($email, $exclude_id = null) {
    $email = sanitize_input($email);
    $query = "SELECT COUNT(*) as count FROM users WHERE email = '$email'";
    if ($exclude_id) {
        $query .= " AND id != " . (int)$exclude_id;
    }
    $result = fetch_one($query);
    return $result['count'] > 0;
}

// Check if username exists
function usernameExists($username, $exclude_id = null) {
    $username = sanitize_input($username);
    $query = "SELECT COUNT(*) as count FROM users WHERE username = '$username'";
    if ($exclude_id) {
        $query .= " AND id != " . (int)$exclude_id;
    }
    $result = fetch_one($query);
    return $result['count'] > 0;
}

// Check if admin username exists
function adminUsernameExists($username, $exclude_id = null) {
    $username = sanitize_input($username);
    $query = "SELECT COUNT(*) as count FROM admins WHERE username = '$username'";
    if ($exclude_id) {
        $query .= " AND id != " . (int)$exclude_id;
    }
    $result = fetch_one($query);
    return $result['count'] > 0;
}

// Validate email format
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Validate password strength
function isValidPassword($password) {
    // At least 8 characters, 1 uppercase, 1 lowercase, 1 number
    return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)[a-zA-Z\d@$!%*?&]{8,}$/', $password);
}

// Generate booking reference
function generateBookingReference() {
    return 'BK' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
}

// Get user booking count
function getUserBookingCount($user_id) {
    $query = "SELECT COUNT(*) as count FROM bookings WHERE user_id = " . (int)$user_id;
    $result = fetch_one($query);
    return $result ? $result['count'] : 0;
}

// Get event booking count
function getEventBookingCount($event_id) {
    $query = "SELECT COUNT(*) as count FROM bookings WHERE event_id = " . (int)$event_id;
    $result = fetch_one($query);
    return $result ? $result['count'] : 0;
}

// Check if user has booked an event
function hasUserBookedEvent($user_id, $event_id) {
    $query = "SELECT COUNT(*) as count FROM bookings WHERE user_id = " . (int)$user_id . " AND event_id = " . (int)$event_id;
    $result = fetch_one($query);
    return $result['count'] > 0;
}

// Get user's rating for an event
function getUserRatingForEvent($user_id, $event_id) {
    $query = "SELECT rating FROM reviews WHERE user_id = " . (int)$user_id . " AND event_id = " . (int)$event_id;
    $result = fetch_one($query);
    return $result ? $result['rating'] : 0;
}

// Get average rating for an event
function getAverageRatingForEvent($event_id) {
    $query = "SELECT AVG(rating) as avg_rating FROM reviews WHERE event_id = " . (int)$event_id . " AND status = 'approved'";
    $result = fetch_one($query);
    return $result ? round($result['avg_rating'], 1) : 0;
}

// Check if user has reviewed an event
function hasUserReviewedEvent($user_id, $event_id) {
    $query = "SELECT COUNT(*) as count FROM reviews WHERE user_id = " . (int)$user_id . " AND event_id = " . (int)$event_id;
    $result = fetch_one($query);
    return $result['count'] > 0;
}

// Check if user is logged in (not admin)
function isUserLoggedIn() {
    return isset($_SESSION['user_id']) && !isset($_SESSION['admin_id']);
}

// Get booking statistics
function getBookingStats() {
    global $connection;
    
    $stats = [];
    
    // Total bookings
    $query = "SELECT COUNT(*) as count FROM bookings";
    $result = $connection->query($query);
    $stats['total_bookings'] = $result->fetch_assoc()['count'];
    
    // Total revenue
    $query = "SELECT SUM(total_amount) as revenue FROM bookings WHERE status = 'confirmed'";
    $result = $connection->query($query);
    $stats['total_revenue'] = $result->fetch_assoc()['revenue'] ?? 0;
    
    // Bookings this month
    $query = "SELECT COUNT(*) as count FROM bookings WHERE MONTH(booking_date) = MONTH(CURDATE()) AND YEAR(booking_date) = YEAR(CURDATE())";
    $result = $connection->query($query);
    $stats['bookings_this_month'] = $result->fetch_assoc()['count'];
    
    // Recent bookings (last 7 days)
    $query = "SELECT COUNT(*) as count FROM bookings WHERE booking_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
    $result = $connection->query($query);
    $stats['recent_bookings'] = $result->fetch_assoc()['count'];
    
    return $stats;
}

?>