<?php
require_once 'auth.php';
requireLogin();

$event_id = (int)$_GET['id'];

if (empty($event_id)) {
    header("Location: events.php");
    exit;
}

// Get event details
$event = fetch_one("SELECT e.*, c.name as category_name 
                   FROM events e 
                   JOIN categories c ON e.category_id = c.id 
                   WHERE e.id = $event_id AND e.status = 'active'");

if (!$event) {
    header("Location: events.php");
    exit;
}

// Check if user has already booked this event
$user_has_booked = hasUserBookedEvent($_SESSION['user_id'], $event_id);

if ($user_has_booked) {
    header("Location: view_event.php?id=$event_id");
    exit;
}

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $quantity = (int)$_POST['quantity'];
    $payment_method = sanitize_input($_POST['payment_method']);
    
    if ($quantity <= 0) {
        $error_message = "Please select a valid number of tickets.";
    } else if ($quantity > $event['available_seats']) {
        $error_message = "Not enough seats available. Only {$event['available_seats']} seats remaining.";
    } else if (!in_array($payment_method, ['credit_card', 'paypal', 'bank_transfer'])) {
        $error_message = "Invalid payment method.";
    } else {
        // Calculate total amount
        $total_amount = $event['ticket_price'] * $quantity;
        
        // Start transaction
        $connection->autocommit(FALSE);
        
        try {
            // Insert booking
            $booking_reference = generateBookingReference();
            $booking_query = "INSERT INTO bookings (user_id, event_id, seats_booked, total_amount, booking_reference, booking_date, booking_time, status) 
                              VALUES (?, ?, ?, ?, ?, CURDATE(), CURTIME(), 'pending')";
            $stmt = $connection->prepare($booking_query);
            $stmt->bind_param("iiids", $_SESSION['user_id'], $event_id, $quantity, $total_amount, $booking_reference);
            $stmt->execute();
            $booking_id = $connection->insert_id;
            
            // Update available seats
            $update_seats_query = "UPDATE events SET available_seats = available_seats - ? WHERE id = ?";
            $stmt = $connection->prepare($update_seats_query);
            $stmt->bind_param("ii", $quantity, $event_id);
            $stmt->execute();
            
            // Insert payment record
            $payment_status = 'completed'; // For demo purposes, assuming payment is completed
            $payment_query = "INSERT INTO payments (booking_id, user_id, amount, payment_method, payment_status, transaction_id) 
                              VALUES (?, ?, ?, ?, ?, ?)";
            $transaction_id = 'TXN_' . time() . '_' . $booking_id;
            $stmt = $connection->prepare($payment_query);
            $stmt->bind_param("iiisss", $booking_id, $_SESSION['user_id'], $total_amount, $payment_method, $payment_status, $transaction_id);
            $stmt->execute();
            
            // Update booking status to confirmed
            $update_booking_query = "UPDATE bookings SET status = 'confirmed' WHERE id = ?";
            $stmt = $connection->prepare($update_booking_query);
            $stmt->bind_param("i", $booking_id);
            $stmt->execute();
            
            // Commit transaction
            $connection->commit();
            $connection->autocommit(TRUE);
            
            $success_message = "Booking confirmed successfully! Booking ID: $booking_id";
        } catch (Exception $e) {
            // Rollback transaction
            $connection->rollback();
            $connection->autocommit(TRUE);
            $error_message = "Error processing booking: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Event - Event Management System</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #007bff;
            --secondary-color: #6c757d;
            --success-color: #28a745;
            --info-color: #17a2b8;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
        }
        
        body {
            background-color: #f8f9fa;
            padding-top: 56px;
        }
        
        .sidebar {
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            background: #343a40;
            color: white;
            padding-top: 56px;
            z-index: 100;
        }
        
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.75);
            padding: 12px 20px;
        }
        
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            color: white;
            background: rgba(255, 255, 255, 0.1);
        }
        
        .sidebar .nav-link i {
            margin-right: 10px;
        }
        
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        
        .event-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        }
        
        .event-image {
            height: 200px;
            object-fit: cover;
            border-radius: 10px 10px 0 0;
        }
        
        .booking-summary {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
        }
        
        .btn-book {
            background-color: #28a745;
            border-color: #28a745;
        }
        
        .btn-book:hover {
            background-color: #218838;
            border-color: #1e7e34;
        }
    </style>
</head>
<body>
    <!-- Top Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-calendar-alt me-2"></i>Event Management
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user me-1"></i><?php echo $_SESSION['full_name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user-circle me-2"></i>Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="sidebar">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="events.php">
                            <i class="fas fa-calendar-plus"></i> Events
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="my-bookings.php">
                            <i class="fas fa-ticket-alt"></i> My Bookings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="profile.php">
                            <i class="fas fa-user"></i> Profile
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Main Content -->
            <div class="main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="h3">Book Event</h1>
                    <a href="view_event.php?id=<?php echo $event['id']; ?>" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Back to Event
                    </a>
                </div>

                <?php if ($error_message): ?>
                    <div class="alert alert-danger"><?php echo $error_message; ?></div>
                <?php endif; ?>
                
                <?php if ($success_message): ?>
                    <div class="alert alert-success"><?php echo $success_message; ?></div>
                    <div class="text-center">
                        <a href="my-bookings.php" class="btn btn-primary">View My Bookings</a>
                        <a href="events.php" class="btn btn-secondary">Browse More Events</a>
                    </div>
                <?php endif; ?>

                <?php if (!$success_message): ?>
                <div class="row">
                    <div class="col-md-8">
                        <div class="card event-card">
                            <div class="card-body">
                                <h3 class="card-title"><?php echo htmlspecialchars($event['title']); ?></h3>
                                
                                <form method="POST" action="">
                                    <div class="mb-3">
                                        <label for="quantity" class="form-label">Number of Tickets</label>
                                        <input type="number" class="form-control" id="quantity" name="quantity" min="1" max="<?php echo $event['available_seats']; ?>" value="1" required>
                                        <div class="form-text">Available seats: <?php echo $event['available_seats']; ?></div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="payment_method" class="form-label">Payment Method</label>
                                        <select class="form-control" id="payment_method" name="payment_method" required>
                                            <option value="">Select Payment Method</option>
                                            <option value="credit_card">Credit Card</option>
                                            <option value="paypal">PayPal</option>
                                            <option value="bank_transfer">Bank Transfer</option>
                                        </select>
                                    </div>
                                    
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-book btn-lg">
                                            <i class="fas fa-ticket-alt me-2"></i>Book Now - $<?php echo number_format($event['ticket_price'], 2); ?> per ticket
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="booking-summary">
                            <h4>Booking Summary</h4>
                            <div class="row mb-2">
                                <div class="col-6">Event:</div>
                                <div class="col-6"><strong><?php echo htmlspecialchars($event['title']); ?></strong></div>
                            </div>
                            <div class="row mb-2">
                                <div class="col-6">Date:</div>
                                <div class="col-6"><?php echo date('F d, Y', strtotime($event['date'])); ?></div>
                            </div>
                            <div class="row mb-2">
                                <div class="col-6">Time:</div>
                                <div class="col-6"><?php echo date('h:i A', strtotime($event['start_time'])); ?> - <?php echo date('h:i A', strtotime($event['end_time'])); ?></div>
                            </div>
                            <div class="row mb-2">
                                <div class="col-6">Location:</div>
                                <div class="col-6"><?php echo htmlspecialchars($event['location']); ?></div>
                            </div>
                            <div class="row mb-2">
                                <div class="col-6">Price per ticket:</div>
                                <div class="col-6">$<?php echo number_format($event['ticket_price'], 2); ?></div>
                            </div>
                            <hr>
                            <div class="row">
                                <div class="col-6"><strong>Total:</strong></div>
                                <div class="col-6"><strong id="total_amount">$<?php echo number_format($event['ticket_price'], 2); ?></strong></div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Update total amount when quantity changes
        document.getElementById('quantity').addEventListener('input', function() {
            const quantity = parseInt(this.value) || 1;
            const pricePerTicket = <?php echo $event['ticket_price']; ?>;
            const total = quantity * pricePerTicket;
            document.getElementById('total_amount').textContent = '$' + total.toFixed(2);
        });
    </script>
</body>
</html>