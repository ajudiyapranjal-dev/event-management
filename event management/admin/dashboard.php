<?php
require_once '../auth.php';
requireAdminLogin();

// Get dashboard statistics
$total_events = fetch_one("SELECT COUNT(*) as count FROM events")['count'];
$total_users = fetch_one("SELECT COUNT(*) as count FROM users")['count'];
$total_bookings = fetch_one("SELECT COUNT(*) as count FROM bookings")['count'];
$total_revenue = fetch_one("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE payment_status = 'completed'")['total'];

// Get upcoming events (next 5 events)
$upcoming_events = fetch_all("SELECT e.*, c.name as category_name FROM events e 
                              JOIN categories c ON e.category_id = c.id 
                              WHERE e.date >= CURDATE() 
                              ORDER BY e.date ASC 
                              LIMIT 5");

// Get recent bookings (last 5 bookings)
$recent_bookings = fetch_all("SELECT b.*, e.title as event_title, u.full_name as user_name 
                              FROM bookings b 
                              JOIN events e ON b.event_id = e.id 
                              JOIN users u ON b.user_id = u.id 
                              ORDER BY b.created_at DESC 
                              LIMIT 5");

// Get monthly revenue for current year
$monthly_revenue = fetch_all("SELECT 
                                MONTHNAME(p.payment_date) as month_name,
                                MONTH(p.payment_date) as month,
                                SUM(p.amount) as revenue
                              FROM payments p
                              WHERE YEAR(p.payment_date) = YEAR(CURDATE())
                                AND p.payment_status = 'completed'
                              GROUP BY MONTH(p.payment_date)
                              ORDER BY MONTH(p.payment_date)");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Event Management System</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        
        .bg-info-light {
            background-color: rgba(23, 162, 184, 0.1);
            color: #17a2b8;
        }
        
        .bg-warning-light {
            background-color: rgba(255, 193, 7, 0.1);
            color: #ffc107;
        }
        
        .navbar-brand {
            font-weight: bold;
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
                            <i class="fas fa-user me-1"></i><?php echo $_SESSION['admin_full_name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user-circle me-2"></i>Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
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
                        <a class="nav-link active" href="dashboard.php">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="events/index.php">
                            <i class="fas fa-calendar-plus"></i> Events
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="categories/index.php">
                            <i class="fas fa-tags"></i> Categories
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="users/index.php">
                            <i class="fas fa-users"></i> Users
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="bookings/index.php">
                            <i class="fas fa-ticket-alt"></i> Bookings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="payments/index.php">
                            <i class="fas fa-credit-card"></i> Payments
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="reviews/index.php">
                            <i class="fas fa-star"></i> Reviews
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="notifications/index.php">
                            <i class="fas fa-bell"></i> Notifications
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="cms/index.php">
                            <i class="fas fa-file-alt"></i> CMS Pages
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="settings/index.php">
                            <i class="fas fa-cog"></i> Settings
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Main Content -->
            <div class="main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="h3">Dashboard</h1>
                    <div class="text-muted">
                        Welcome back, <?php echo $_SESSION['admin_full_name']; ?>!
                    </div>
                </div>

                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="card-title">Total Events</h5>
                                        <h2 class="card-text"><?php echo $total_events; ?></h2>
                                    </div>
                                    <div class="stat-icon bg-primary-light">
                                        <i class="fas fa-calendar"></i>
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
                                        <h5 class="card-title">Total Users</h5>
                                        <h2 class="card-text"><?php echo $total_users; ?></h2>
                                    </div>
                                    <div class="stat-icon bg-success-light">
                                        <i class="fas fa-users"></i>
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
                                        <h5 class="card-title">Total Bookings</h5>
                                        <h2 class="card-text"><?php echo $total_bookings; ?></h2>
                                    </div>
                                    <div class="stat-icon bg-info-light">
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
                                        <h5 class="card-title">Total Revenue</h5>
                                        <h2 class="card-text">$<?php echo number_format($total_revenue, 2); ?></h2>
                                    </div>
                                    <div class="stat-icon bg-warning-light">
                                        <i class="fas fa-dollar-sign"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts and Recent Activity -->
                <div class="row">
                    <!-- Monthly Revenue Chart -->
                    <div class="col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Monthly Revenue</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="revenueChart" height="250"></canvas>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Upcoming Events -->
                    <div class="col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Upcoming Events</h5>
                            </div>
                            <div class="card-body">
                                <?php if (count($upcoming_events) > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Event</th>
                                                    <th>Date</th>
                                                    <th>Category</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($upcoming_events as $event): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($event['title']); ?></td>
                                                        <td><?php echo date('M d, Y', strtotime($event['date'])); ?></td>
                                                        <td><span class="badge bg-primary"><?php echo htmlspecialchars($event['category_name']); ?></span></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted">No upcoming events found.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Bookings -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Recent Bookings</h5>
                            </div>
                            <div class="card-body">
                                <?php if (count($recent_bookings) > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Booking Ref</th>
                                                    <th>Event</th>
                                                    <th>User</th>
                                                    <th>Amount</th>
                                                    <th>Date</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($recent_bookings as $booking): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($booking['booking_reference']); ?></td>
                                                        <td><?php echo htmlspecialchars($booking['event_title']); ?></td>
                                                        <td><?php echo htmlspecialchars($booking['user_name']); ?></td>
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
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted">No recent bookings found.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        
        // Prepare chart data based on revenue availability
        let chartData, chartOptions;
        
        <?php if (count($monthly_revenue) > 0): ?>
        chartData = {
            labels: [
                <?php foreach ($monthly_revenue as $item): ?>
                    '<?php echo $item['month_name']; ?>',
                <?php endforeach; ?>
            ],
            datasets: [{
                label: 'Revenue ($)',
                data: [
                    <?php foreach ($monthly_revenue as $item): ?>
                        <?php echo $item['revenue']; ?>,
                    <?php endforeach; ?>
                ],
                backgroundColor: 'rgba(0, 123, 255, 0.6)',
                borderColor: 'rgba(0, 123, 255, 1)',
                borderWidth: 1
            }]
        };
        chartOptions = {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '$' + value;
                        }
                    }
                }
            }
        };
        <?php else: ?>
        // Create an empty chart if no data
        chartData = {
            labels: ['No Data'],
            datasets: [{
                label: 'Revenue ($)',
                data: [0],
                backgroundColor: 'rgba(0, 123, 255, 0.6)',
                borderColor: 'rgba(0, 123, 255, 1)',
                borderWidth: 1
            }]
        };
        chartOptions = {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        };
        <?php endif; ?>
        
        const revenueChart = new Chart(revenueCtx, {
            type: 'bar',
            data: chartData,
            options: chartOptions
        });
    </script>
</body>
</html>