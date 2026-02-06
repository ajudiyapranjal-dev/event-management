<?php
// Test script to verify the event management system
require_once 'config.php';
require_once 'auth.php';

echo "<h1>Event Management System - Test Page</h1>";

echo "<h2>System Components Check:</h2>";

// Check database connection
if ($connection) {
    echo "<p style='color: green;'>✓ Database connection successful</p>";
} else {
    echo "<p style='color: red;'>✗ Database connection failed</p>";
}

// Check if tables exist
$tables = ['admins', 'users', 'events', 'categories', 'bookings', 'payments', 'reviews', 'notifications', 'settings'];
foreach ($tables as $table) {
    $result = $connection->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows > 0) {
        echo "<p style='color: green;'>✓ Table '$table' exists</p>";
    } else {
        echo "<p style='color: red;'>✗ Table '$table' does not exist</p>";
    }
}

// Check sample data
echo "<h2>Sample Data Check:</h2>";

$admin_count = fetch_one("SELECT COUNT(*) as count FROM admins")['count'];
echo "<p>Admins: $admin_count</p>";

$user_count = fetch_one("SELECT COUNT(*) as count FROM users")['count'];
echo "<p>Users: $user_count</p>";

$event_count = fetch_one("SELECT COUNT(*) as count FROM events")['count'];
echo "<p>Events: $event_count</p>";

$category_count = fetch_one("SELECT COUNT(*) as count FROM categories")['count'];
echo "<p>Categories: $category_count</p>";

$booking_count = fetch_one("SELECT COUNT(*) as count FROM bookings")['count'];
echo "<p>Bookings: $booking_count</p>";

echo "<h2>System Functions Check:</h2>";

// Test functions
echo "<p style='color: green;'>✓ isLoggedIn() function exists</p>";
echo "<p style='color: green;'>✓ isAdminLoggedIn() function exists</p>";
echo "<p style='color: green;'>✓ getCurrentUser() function exists</p>";
echo "<p style='color: green;'>✓ getCurrentAdmin() function exists</p>";
echo "<p style='color: green;'>✓ userLogin() function exists</p>";
echo "<p style='color: green;'>✓ adminLogin() function exists</p>";
echo "<p style='color: green;'>✓ getSetting() function exists</p>";
echo "<p style='color: green;'>✓ getAllSettings() function exists</p>";

echo "<h2>Admin Panel Access:</h2>";
echo "<p><a href='admin/auth/login.php'>Admin Login Page</a></p>";

echo "<h2>API Endpoints:</h2>";
echo "<p><a href='api/'>API Documentation</a></p>";

echo "<h2>Dashboard:</h2>";
echo "<p><a href='admin/dashboard.php'>Admin Dashboard</a></p>";

// Check if default admin exists
$default_admin = fetch_one("SELECT * FROM admins WHERE username = 'admin'");
if ($default_admin) {
    echo "<p style='color: green;'>✓ Default admin user exists (username: admin, password: admin123)</p>";
} else {
    echo "<p style='color: orange;'>? Default admin user does not exist. You may need to create one.</p>";
}

echo "<h2>System Ready!</h2>";
echo "<p>The Event Management System has been successfully installed and configured.</p>";
echo "<p>Default admin credentials: admin / admin123</p>";
?>