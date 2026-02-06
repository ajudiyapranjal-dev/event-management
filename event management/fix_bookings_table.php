<?php
require_once 'config.php';

echo "<h3>Fixing Bookings Table Structure</h3>";

// Check if quantity column exists in bookings table
$check_quantity_query = "SHOW COLUMNS FROM bookings LIKE 'quantity'";
$result = $connection->query($check_quantity_query);

if ($result->num_rows > 0) {
    // Drop the quantity column if it exists
    $alter_query = "ALTER TABLE bookings DROP COLUMN quantity";
    
    if ($connection->query($alter_query)) {
        echo "Column 'quantity' removed from bookings table.<br>";
    } else {
        echo "Error removing 'quantity' column: " . $connection->error . "<br>";
    }
} else {
    echo "Column 'quantity' does not exist in bookings table (this is correct).<br>";
}

// Check if seats_booked column exists
$check_seats_query = "SHOW COLUMNS FROM bookings LIKE 'seats_booked'";
$result_seats = $connection->query($check_seats_query);

if ($result_seats->num_rows == 0) {
    // Add the seats_booked column if it doesn't exist
    $alter_seats_query = "ALTER TABLE bookings ADD COLUMN seats_booked INT NOT NULL AFTER booking_time";
    
    if ($connection->query($alter_seats_query)) {
        echo "Column 'seats_booked' added to bookings table.<br>";
    } else {
        echo "Error adding 'seats_booked' column: " . $connection->error . "<br>";
    }
} else {
    echo "Column 'seats_booked' already exists in bookings table (this is correct).<br>";
}

// Check if booking_reference column exists
$check_ref_query = "SHOW COLUMNS FROM bookings LIKE 'booking_reference'";
$result_ref = $connection->query($check_ref_query);

if ($result_ref->num_rows == 0) {
    // Add the booking_reference column if it doesn't exist
    $alter_ref_query = "ALTER TABLE bookings ADD COLUMN booking_reference VARCHAR(50) NOT NULL UNIQUE AFTER total_amount";
    
    if ($connection->query($alter_ref_query)) {
        echo "Column 'booking_reference' added to bookings table.<br>";
    } else {
        echo "Error adding 'booking_reference' column: " . $connection->error . "<br>";
    }
} else {
    echo "Column 'booking_reference' already exists in bookings table (this is correct).<br>";
}

echo "<br>Bookings table structure verification complete.<br>";
echo "Now run the booking process again.";

$connection->close();
?>