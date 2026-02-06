<?php
require_once 'auth.php';
requireLogin();

// Get all active events with category information
$events = fetch_all("SELECT e.*, c.name as category_name, 
                     (SELECT AVG(rating) FROM reviews WHERE event_id = e.id AND status = 'approved') as avg_rating,
                     (SELECT COUNT(*) FROM reviews WHERE event_id = e.id AND status = 'approved') as review_count
                     FROM events e 
                     JOIN categories c ON e.category_id = c.id 
                     WHERE e.status = 'active'
                     ORDER BY e.date ASC");

// Get all categories for filtering
$categories = fetch_all("SELECT * FROM categories WHERE status = 'active'");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Events - Event Management System</title>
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
            transition: transform 0.2s;
            margin-bottom: 20px;
        }
        
        .event-card:hover {
            transform: translateY(-5px);
        }
        
        .event-image {
            height: 200px;
            object-fit: cover;
            border-radius: 10px 10px 0 0;
        }
        
        .rating-stars {
            color: #ffc107;
        }
        
        .btn-book {
            background-color: #28a745;
            border-color: #28a745;
        }
        
        .btn-book:hover {
            background-color: #218838;
            border-color: #1e7e34;
        }
        
        .event-status-active {
            color: #28a745;
            font-weight: bold;
        }
        
        .event-status-inactive {
            color: #6c757d;
            font-weight: bold;
        }
        
        .event-status-cancelled {
            color: #dc3545;
            font-weight: bold;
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
                    <h1 class="h3">Available Events</h1>
                </div>

                <!-- Filter Section -->
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <label for="category_filter" class="form-label">Filter by Category</label>
                                <select class="form-control" id="category_filter">
                                    <option value="">All Categories</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="date_filter" class="form-label">Filter by Date</label>
                                <input type="date" class="form-control" id="date_filter">
                            </div>
                            <div class="col-md-4">
                                <label for="search_filter" class="form-label">Search Events</label>
                                <input type="text" class="form-control" id="search_filter" placeholder="Search by title...">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Events Grid -->
                <div class="row" id="events-container">
                    <?php if (count($events) > 0): ?>
                        <?php foreach ($events as $event): ?>
                            <div class="col-md-4 event-item" 
                                 data-category="<?php echo $event['category_id']; ?>" 
                                 data-date="<?php echo $event['date']; ?>"
                                 data-title="<?php echo strtolower(htmlspecialchars($event['title'])); ?>">
                                <div class="card event-card h-100">
                                    <?php if ($event['image']): ?>
                                        <img src="<?php echo $event['image']; ?>" alt="Event Image" class="card-img-top event-image">
                                    <?php else: ?>
                                        <img src="https://via.placeholder.com/400x200?text=No+Image" alt="No Image" class="card-img-top event-image">
                                    <?php endif; ?>
                                    
                                    <div class="card-body d-flex flex-column">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <span class="badge bg-primary"><?php echo htmlspecialchars($event['category_name']); ?></span>
                                            <span class="<?php echo 'event-status-' . $event['status']; ?>">
                                                <?php echo ucfirst($event['status']); ?>
                                            </span>
                                        </div>
                                        
                                        <h5 class="card-title"><?php echo htmlspecialchars($event['title']); ?></h5>
                                        <p class="card-text flex-grow-1"><?php echo htmlspecialchars(substr($event['description'], 0, 100)) . (strlen($event['description']) > 100 ? '...' : ''); ?></p>
                                        
                                        <div class="mb-2">
                                            <div class="rating-stars">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="fas fa-star <?php echo $i <= round($event['avg_rating'] ?? 0) ? 'text-warning' : 'text-secondary'; ?>"></i>
                                                <?php endfor; ?>
                                                <span class="ms-1">(<?php echo number_format($event['avg_rating'] ?? 0, 1); ?>/5 - <?php echo $event['review_count']; ?> reviews)</span>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-2">
                                            <i class="fas fa-calendar-alt me-1"></i> <?php echo date('M d, Y', strtotime($event['date'])); ?>
                                        </div>
                                        <div class="mb-2">
                                            <i class="fas fa-clock me-1"></i> <?php echo date('h:i A', strtotime($event['start_time'])); ?> - <?php echo date('h:i A', strtotime($event['end_time'])); ?>
                                        </div>
                                        <div class="mb-2">
                                            <i class="fas fa-map-marker-alt me-1"></i> <?php echo htmlspecialchars($event['location']); ?>
                                        </div>
                                        <div class="mb-3">
                                            <i class="fas fa-tag me-1"></i> $<?php echo number_format($event['ticket_price'], 2); ?> per ticket
                                        </div>
                                        <div class="mb-3">
                                            <i class="fas fa-chair me-1"></i> 
                                            <?php echo $event['available_seats']; ?> of <?php echo $event['total_seats']; ?> seats available
                                        </div>
                                        
                                        <div class="mt-auto">
                                            <a href="view_event.php?id=<?php echo $event['id']; ?>" class="btn btn-primary w-100">View Details</a>
                                            <?php if ($event['available_seats'] > 0 && $event['status'] === 'active'): ?>
                                                <a href="book_event.php?id=<?php echo $event['id']; ?>" class="btn btn-book w-100 mt-2">Book Now</a>
                                            <?php else: ?>
                                                <button class="btn btn-secondary w-100 mt-2" disabled>Sold Out</button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="text-center py-5">
                                <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                <h4>No events available</h4>
                                <p class="text-muted">Check back later for new events.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Filter events based on category, date, and search
        document.addEventListener('DOMContentLoaded', function() {
            const categoryFilter = document.getElementById('category_filter');
            const dateFilter = document.getElementById('date_filter');
            const searchFilter = document.getElementById('search_filter');
            const eventItems = document.querySelectorAll('.event-item');
            
            function filterEvents() {
                const selectedCategory = categoryFilter.value;
                const selectedDate = dateFilter.value;
                const searchTerm = searchFilter.value.toLowerCase();
                
                eventItems.forEach(function(item) {
                    const category = item.getAttribute('data-category');
                    const date = item.getAttribute('data-date');
                    const title = item.getAttribute('data-title');
                    
                    let showItem = true;
                    
                    // Filter by category
                    if (selectedCategory && category !== selectedCategory) {
                        showItem = false;
                    }
                    
                    // Filter by date
                    if (selectedDate && date !== selectedDate) {
                        showItem = false;
                    }
                    
                    // Filter by search term
                    if (searchTerm && !title.includes(searchTerm)) {
                        showItem = false;
                    }
                    
                    item.style.display = showItem ? 'block' : 'none';
                });
            }
            
            categoryFilter.addEventListener('change', filterEvents);
            dateFilter.addEventListener('change', filterEvents);
            searchFilter.addEventListener('input', filterEvents);
        });
    </script>
</body>
</html>