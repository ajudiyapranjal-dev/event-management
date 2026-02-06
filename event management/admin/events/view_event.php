<?php
require_once '../../auth.php';
requireAdminLogin();

$event_id = (int)$_GET['id'];

if (empty($event_id)) {
    header("Location: index.php");
    exit;
}

$query = "SELECT e.*, c.name as category_name, u.full_name as organizer_name 
          FROM events e 
          JOIN categories c ON e.category_id = c.id 
          JOIN users u ON e.organizer_id = u.id 
          WHERE e.id = $event_id";
$event = fetch_one($query);

if (!$event) {
    header("Location: index.php");
    exit;
}

// Get event bookings
$bookings = fetch_all("SELECT b.*, u.full_name as user_name 
                       FROM bookings b 
                       JOIN users u ON b.user_id = u.id 
                       WHERE b.event_id = $event_id 
                       ORDER BY b.created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Event - Event Management System</title>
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
        
        .event-image {
            width: 100%;
            height: 300px;
            object-fit: cover;
            border-radius: 10px;
        }
        
        .event-detail-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        }
        
        .event-detail-item {
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        
        .event-detail-item:last-child {
            border-bottom: none;
        }
        
        .table th {
            border-top: none;
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(0, 0, 0, 0.05);
        }
    </style>
</head>
<body>
    <!-- Top Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="../dashboard.php">
                <i class="fas fa-calendar-alt me-2"></i>Event Management
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user me-1"></i><?php echo $_SESSION['admin_full_name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="../profile.php"><i class="fas fa-user-circle me-2"></i>Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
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
                        <a class="nav-link" href="../dashboard.php">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">
                            <i class="fas fa-calendar-plus"></i> Events
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../categories/index.php">
                            <i class="fas fa-tags"></i> Categories
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../users/index.php">
                            <i class="fas fa-users"></i> Users
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../bookings/index.php">
                            <i class="fas fa-ticket-alt"></i> Bookings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../payments/index.php">
                            <i class="fas fa-credit-card"></i> Payments
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../reviews/index.php">
                            <i class="fas fa-star"></i> Reviews
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../notifications/index.php">
                            <i class="fas fa-bell"></i> Notifications
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../cms/index.php">
                            <i class="fas fa-file-alt"></i> CMS Pages
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../settings/index.php">
                            <i class="fas fa-cog"></i> Settings
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Main Content -->
            <div class="main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="h3">Event Details</h1>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Back to Events
                    </a>
                </div>

                <!-- Event Details -->
                <div class="row">
                    <div class="col-md-8">
                        <div class="card event-detail-card mb-4">
                            <div class="card-body">
                                <?php if ($event['image']): ?>
                                    <img src="../../<?php echo htmlspecialchars($event['image']); ?>" alt="Event Image" class="event-image mb-4">
                                <?php else: ?>
                                    <img src="https://via.placeholder.com/800x300?text=No+Image" alt="No Image" class="event-image mb-4">
                                <?php endif; ?>
                                
                                <h2 class="card-title"><?php echo htmlspecialchars($event['title']); ?></h2>
                                <p class="text-muted"><?php echo htmlspecialchars($event['description']); ?></p>
                                
                                <div class="row mt-4">
                                    <div class="col-md-6">
                                        <div class="event-detail-item">
                                            <strong>Category:</strong> <span class="badge bg-primary"><?php echo htmlspecialchars($event['category_name']); ?></span>
                                        </div>
                                        <div class="event-detail-item">
                                            <strong>Organizer:</strong> <?php echo htmlspecialchars($event['organizer_name']); ?>
                                        </div>
                                        <div class="event-detail-item">
                                            <strong>Location:</strong> <?php echo htmlspecialchars($event['location']); ?>
                                        </div>
                                        <div class="event-detail-item">
                                            <strong>Address:</strong> <?php echo htmlspecialchars($event['address']); ?>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="event-detail-item">
                                            <strong>Date:</strong> <?php echo date('M d, Y', strtotime($event['date'])); ?>
                                        </div>
                                        <div class="event-detail-item">
                                            <strong>Time:</strong> <?php echo date('h:i A', strtotime($event['start_time'])); ?> - <?php echo date('h:i A', strtotime($event['end_time'])); ?>
                                        </div>
                                        <div class="event-detail-item">
                                            <strong>Price:</strong> $<?php echo number_format($event['ticket_price'], 2); ?>
                                        </div>
                                        <div class="event-detail-item">
                                            <strong>Seats:</strong> <?php echo $event['available_seats']; ?>/<?php echo $event['total_seats']; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mt-4">
                                    <span class="badge 
                                        <?php 
                                            if ($event['status'] == 'active') echo 'bg-success';
                                            elseif ($event['status'] == 'inactive') echo 'bg-secondary';
                                            elseif ($event['status'] == 'cancelled') echo 'bg-danger';
                                            elseif ($event['status'] == 'completed') echo 'bg-info';
                                            else echo 'bg-warning';
                                        ?>
                                    ">
                                        <?php echo ucfirst($event['status']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card event-detail-card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Event Stats</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-flex justify-content-between mb-3">
                                    <div>
                                        <h6>Total Bookings</h6>
                                        <h4>
                                            <?php 
                                            $booking_count = fetch_one("SELECT COUNT(*) as count FROM bookings WHERE event_id = $event_id")['count'];
                                            echo $booking_count;
                                            ?>
                                        </h4>
                                    </div>
                                    <div class="text-end">
                                        <i class="fas fa-ticket-alt fa-2x text-primary"></i>
                                    </div>
                                </div>
                                
                                <div class="d-flex justify-content-between mb-3">
                                    <div>
                                        <h6>Revenue</h6>
                                        <h4>
                                            $<?php 
                                            $revenue = fetch_one("SELECT COALESCE(SUM(total_amount), 0) as total FROM bookings WHERE event_id = $event_id AND status = 'confirmed'")['total'];
                                            echo number_format($revenue, 2);
                                            ?>
                                        </h4>
                                    </div>
                                    <div class="text-end">
                                        <i class="fas fa-dollar-sign fa-2x text-success"></i>
                                    </div>
                                </div>
                                
                                <div class="d-flex justify-content-between mb-3">
                                    <div>
                                        <h6>Available Seats</h6>
                                        <h4><?php echo $event['available_seats']; ?></h4>
                                    </div>
                                    <div class="text-end">
                                        <i class="fas fa-chair fa-2x text-info"></i>
                                    </div>
                                </div>
                                
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6>Rating</h6>
                                        <h4>
                                            <?php 
                                            $avg_rating = getAverageRatingForEvent($event_id);
                                            echo $avg_rating;
                                            ?>/5
                                        </h4>
                                    </div>
                                    <div class="text-end">
                                        <i class="fas fa-star fa-2x text-warning"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Event Bookings -->
                <div class="card event-detail-card mt-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Event Bookings</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Booking Ref</th>
                                        <th>User</th>
                                        <th>Seats</th>
                                        <th>Amount</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($bookings) > 0): ?>
                                        <?php foreach ($bookings as $booking): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($booking['booking_reference']); ?></td>
                                                <td><?php echo htmlspecialchars($booking['user_name']); ?></td>
                                                <td><?php echo $booking['seats_booked']; ?></td>
                                                <td>$<?php echo number_format($booking['total_amount'], 2); ?></td>
                                                <td><?php echo date('M d, Y', strtotime($booking['created_at'])); ?></td>
                                                <td>
                                                    <span class="badge 
                                                        <?php 
                                                            if ($booking['status'] == 'confirmed') echo 'bg-success';
                                                            elseif ($booking['status'] == 'pending') echo 'bg-warning';
                                                            elseif ($booking['status'] == 'cancelled') echo 'bg-danger';
                                                            else echo 'bg-secondary';
                                                        ?>
                                                    ">
                                                        <?php echo ucfirst($booking['status']); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center">No bookings found for this event.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>