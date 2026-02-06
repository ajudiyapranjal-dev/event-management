<?php
require_once 'auth.php';
requireLogin();

// Get user's bookings with event information
$bookings = fetch_all("SELECT b.*, b.seats_booked as quantity, e.title as event_title, e.date as event_date, e.location as event_location, e.image as event_image,
                       p.payment_status, p.transaction_id
                       FROM bookings b 
                       JOIN events e ON b.event_id = e.id 
                       LEFT JOIN payments p ON b.id = p.booking_id 
                       WHERE b.user_id = " . $_SESSION['user_id'] . "
                       ORDER BY b.booking_date DESC");

// Get booking statistics
$total_bookings = fetch_one("SELECT COUNT(*) as count FROM bookings WHERE user_id = " . $_SESSION['user_id'])['count'];
$confirmed_bookings = fetch_one("SELECT COUNT(*) as count FROM bookings WHERE user_id = " . $_SESSION['user_id'] . " AND status = 'confirmed'")['count'];
$pending_bookings = fetch_one("SELECT COUNT(*) as count FROM bookings WHERE user_id = " . $_SESSION['user_id'] . " AND status = 'pending'")['count'];
$cancelled_bookings = fetch_one("SELECT COUNT(*) as count FROM bookings WHERE user_id = " . $_SESSION['user_id'] . " AND status = 'cancelled'")['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - Event Management System</title>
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
        
        .booking-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            transition: transform 0.2s;
            margin-bottom: 20px;
        }
        
        .booking-card:hover {
            transform: translateY(-5px);
        }
        
        .event-image {
            height: 150px;
            object-fit: cover;
            border-radius: 10px 10px 0 0;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8em;
        }
        
        .status-confirmed {
            background-color: rgba(40, 167, 69, 0.1);
            color: #28a745;
        }
        
        .status-pending {
            background-color: rgba(255, 193, 7, 0.1);
            color: #ffc107;
        }
        
        .status-cancelled {
            background-color: rgba(220, 53, 69, 0.1);
            color: #dc3545;
        }
        
        .stat-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            transition: transform 0.2s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        
        .bg-primary-light {
            background-color: rgba(0, 123, 255, 0.1);
            color: #007bff;
        }
        
        .bg-success-light {
            background-color: rgba(40, 167, 69, 0.1);
            color: #28a745;
        }
        
        .bg-warning-light {
            background-color: rgba(255, 193, 7, 0.1);
            color: #ffc107;
        }
        
        .bg-danger-light {
            background-color: rgba(220, 53, 69, 0.1);
            color: #dc3545;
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
                        <a class="nav-link" href="events.php">
                            <i class="fas fa-calendar-plus"></i> Events
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="my-bookings.php">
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
                    <h1 class="h3">My Bookings</h1>
                </div>

                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="card-title">Total Bookings</h5>
                                        <h2 class="card-text"><?php echo $total_bookings; ?></h2>
                                    </div>
                                    <div class="stat-icon bg-primary-light">
                                        <i class="fas fa-ticket-alt"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="card-title">Confirmed</h5>
                                        <h2 class="card-text"><?php echo $confirmed_bookings; ?></h2>
                                    </div>
                                    <div class="stat-icon bg-success-light">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="card-title">Pending</h5>
                                        <h2 class="card-text"><?php echo $pending_bookings; ?></h2>
                                    </div>
                                    <div class="stat-icon bg-warning-light">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="card-title">Cancelled</h5>
                                        <h2 class="card-text"><?php echo $cancelled_bookings; ?></h2>
                                    </div>
                                    <div class="stat-icon bg-danger-light">
                                        <i class="fas fa-times-circle"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bookings List -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Booking History</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($bookings) > 0): ?>
                            <div class="row">
                                <?php foreach ($bookings as $booking): ?>
                                    <div class="col-md-6 col-lg-4 mb-4">
                                        <div class="card booking-card h-100">
                                            <?php if ($booking['event_image']): ?>
                                                <img src="<?php echo $booking['event_image']; ?>" alt="Event Image" class="card-img-top event-image">
                                            <?php else: ?>
                                                <img src="https://via.placeholder.com/400x150?text=No+Image" alt="No Image" class="card-img-top event-image">
                                            <?php endif; ?>
                                            
                                            <div class="card-body d-flex flex-column">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <span class="status-badge <?php echo 'status-' . $booking['status']; ?>">
                                                        <?php echo ucfirst($booking['status']); ?>
                                                    </span>
                                                    <?php if ($booking['payment_status']): ?>
                                                        <span class="badge bg-<?php echo $booking['payment_status'] === 'completed' ? 'success' : 'warning'; ?>">
                                                            <?php echo ucfirst($booking['payment_status']); ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <h5 class="card-title"><?php echo htmlspecialchars($booking['event_title']); ?></h5>
                                                <p class="card-text flex-grow-1"><?php echo date('F d, Y', strtotime($booking['event_date'])); ?></p>
                                                
                                                <div class="mb-2">
                                                    <i class="fas fa-ticket-alt me-1"></i> Quantity: <?php echo $booking['seats_booked']; ?>
                                                </div>
                                                <div class="mb-2">
                                                    <i class="fas fa-dollar-sign me-1"></i> Total: $<?php echo number_format($booking['total_amount'], 2); ?>
                                                </div>
                                                <div class="mb-2">
                                                    <i class="fas fa-calendar me-1"></i> Booked: <?php echo date('M d, Y', strtotime($booking['booking_date'])); ?>
                                                </div>
                                                <div class="mb-3">
                                                    <i class="fas fa-map-marker-alt me-1"></i> <?php echo htmlspecialchars($booking['event_location']); ?>
                                                </div>
                                                
                                                <div class="mt-auto">
                                                    <div class="d-flex justify-content-between">
                                                        <small class="text-muted">ID: <?php echo $booking['id']; ?></small>
                                                        <?php if ($booking['transaction_id']): ?>
                                                            <small class="text-muted">TXN: <?php echo $booking['transaction_id']; ?></small>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-ticket-alt fa-3x text-muted mb-3"></i>
                                <h4>No bookings found</h4>
                                <p class="text-muted">You haven't booked any events yet.</p>
                                <a href="events.php" class="btn btn-primary">Browse Events</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>