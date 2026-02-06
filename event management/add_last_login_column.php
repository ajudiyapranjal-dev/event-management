<?php
require_once 'config.php';

// Check if last_login column exists
$check_column_query = "SHOW COLUMNS FROM users LIKE 'last_login'";
$result = $connection->query($check_column_query);

if ($result->num_rows == 0) {
    // Add the last_login column if it doesn't exist
    $alter_query = "ALTER TABLE users ADD COLUMN last_login DATETIME NULL";
    
    if ($connection->query($alter_query)) {
        echo "Column 'last_login' added successfully to users table.";
    } else {
        echo "Error adding column: " . $connection->error;
    }
} else {
    echo "Column 'last_login' already exists in users table.";
}

$connection->close();
?>