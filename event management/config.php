<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'event_management_system');

// Create connection
$connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($connection->connect_error) {
    die("Connection failed: " . $connection->connect_error);
}

// Set charset to utf8
$connection->set_charset("utf8");

// Function to sanitize input data
function sanitize_input($data) {
    global $connection;
    return mysqli_real_escape_string($connection, trim($data));
}

// Function to execute query and return result
function execute_query($query) {
    global $connection;
    return $connection->query($query);
}

// Function to fetch all records
function fetch_all($query) {
    global $connection;
    $result = $connection->query($query);
    if ($result) {
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    return [];
}

// Function to fetch single record
function fetch_one($query) {
    global $connection;
    $result = $connection->query($query);
    if ($result) {
        return $result->fetch_assoc();
    }
    return null;
}

// Function to get the last inserted ID
function get_last_id() {
    global $connection;
    return $connection->insert_id;
}

// Function to get affected rows
function get_affected_rows() {
    global $connection;
    return $connection->affected_rows;
}

// Function to close connection
function close_connection() {
    global $connection;
    $connection->close();
}

// Function to prepare statement
function prepare_statement($query) {
    global $connection;
    return $connection->prepare($query);
}
?>