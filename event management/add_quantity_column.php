<?php
require_once 'config.php';

// Check if quantity column exists
$check_column_query = "SHOW COLUMNS FROM bookings LIKE 'quantity'";
$result = $connection->query($check_column_query);

if ($result->num_rows == 0) {
    // Add the quantity column if it doesn't exist
    $alter_query = "ALTER TABLE bookings ADD COLUMN quantity INT NOT NULL AFTER booking_time";
    
    if ($connection->query($alter_query)) {
        echo "Column 'quantity' added successfully to bookings table.";
    } else {
        echo "Error adding column: " . $connection->error;
    }
} else {
    echo "Column 'quantity' already exists in bookings table.";
}

// Also check if seats_booked column exists and update it
$check_seats_column_query = "SHOW COLUMNS FROM bookings LIKE 'seats_booked'";
$result_seats = $connection->query($check_seats_column_query);

if ($result_seats->num_rows == 0) {
    // Add the seats_booked column if it doesn't exist
    $alter_seats_query = "ALTER TABLE bookings ADD COLUMN seats_booked INT NOT NULL AFTER quantity";
    
    if ($connection->query($alter_seats_query)) {
        echo "<br>Column 'seats_booked' added successfully to bookings table.";
    } else {
        echo "<br>Error adding seats_booked column: " . $connection->error;
    }
} else {
    echo "<br>Column 'seats_booked' already exists in bookings table.";
}

$connection->close();
?>