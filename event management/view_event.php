<?php
require_once 'auth.php';

$event_id = (int)$_GET['id'];

if (empty($event_id)) {
    header("Location: events.php");
    exit;
}

$query = "SELECT e.*, c.name as category_name, u.full_name as organizer_name,
          (SELECT AVG(rating) FROM reviews WHERE event_id = e.id AND status = 'approved') as avg_rating,
          (SELECT COUNT(*) FROM reviews WHERE event_id = e.id AND status = 'approved') as review_count
          FROM events e 
          JOIN categories c ON e.category_id = c.id 
          JOIN users u ON e.organizer_id = u.id 
          WHERE e.id = $event_id AND e.status = 'active'";
$event = fetch_one($query);

if (!$event) {
    header("Location: events.php");
    exit;
}

// Check if user is logged in and has booked this event
$user_has_booked = false;
$user_rating = 0;
if (isLoggedIn()) {
    $user_has_booked = hasUserBookedEvent($_SESSION['user_id'], $event_id);
    $user_rating = getUserRatingForEvent($_SESSION['user_id'], $event_id);
}

// Get event reviews
$reviews = fetch_all("SELECT r.*, u.full_name as user_name, u.profile_image as user_image 
                      FROM reviews r 
                      JOIN users u ON r.user_id = u.id 
                      WHERE r.event_id = $event_id AND r.status = 'approved'
                      ORDER BY r.created_at DESC 
                      LIMIT 5");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($event['title']); ?> - Event Management System</title>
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
            height: 400px;
            object-fit: cover;
            border-radius: 10px;
        }
        
        .event-detail-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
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
        
        .btn-disabled {
            background-color: #6c757d;
            border-color: #6c757d;
        }
        
        .review-card {
            border-left: 3px solid #007bff;
        }
        
        .user-image {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 50%;
        }
    </style>
</head>
<body>
    <!-- Top Navigation -->
    <?php if (isLoggedIn()): ?>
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
    <?php else: ?>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-calendar-alt me-2"></i>Event Management
            </a>
            
            <div class="d-flex">
                <a href="login.php" class="btn btn-outline-light me-2">Login</a>
                <a href="register.php" class="btn btn-light">Register</a>
            </div>
        </div>
    </nav>
    <?php endif; ?>

    <div class="container-fluid">
        <?php if (isLoggedIn()): ?>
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
        <?php else: ?>
        <div class="container">
        <?php endif; ?>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3"><?php echo htmlspecialchars($event['title']); ?></h1>
                <a href="events.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Back to Events
                </a>
            </div>

            <!-- Event Details -->
            <div class="row">
                <div class="col-md-8">
                    <div class="card event-detail-card mb-4">
                        <div class="card-body">
                            <?php if ($event['image']): ?>
                                <img src="<?php echo $event['image']; ?>" alt="Event Image" class="event-image mb-4">
                            <?php else: ?>
                                <img src="https://via.placeholder.com/800x400?text=No+Image" alt="No Image" class="event-image mb-4">
                            <?php endif; ?>
                            
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <span class="badge bg-primary fs-6"><?php echo htmlspecialchars($event['category_name']); ?></span>
                                <div>
                                    <div class="rating-stars d-inline">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?php echo $i <= round($event['avg_rating'] ?? 0) ? 'text-warning' : 'text-secondary'; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <span class="ms-2">(<?php echo number_format($event['avg_rating'] ?? 0, 1); ?>/5 - <?php echo $event['review_count']; ?> reviews)</span>
                                </div>
                            </div>
                            
                            <h2 class="card-title mb-4"><?php echo htmlspecialchars($event['title']); ?></h2>
                            <p class="card-text"><?php echo htmlspecialchars($event['description']); ?></p>
                            
                            <div class="row mt-4">
                                <div class="col-md-6">
                                    <h5>Event Details</h5>
                                    <div class="row">
                                        <div class="col-6">
                                            <p><strong>Date:</strong><br><?php echo date('F d, Y', strtotime($event['date'])); ?></p>
                                            <p><strong>Time:</strong><br><?php echo date('h:i A', strtotime($event['start_time'])); ?> - <?php echo date('h:i A', strtotime($event['end_time'])); ?></p>
                                            <p><strong>Location:</strong><br><?php echo htmlspecialchars($event['location']); ?></p>
                                        </div>
                                        <div class="col-6">
                                            <p><strong>Organizer:</strong><br><?php echo htmlspecialchars($event['organizer_name']); ?></p>
                                            <p><strong>Price:</strong><br>$<?php echo number_format($event['ticket_price'], 2); ?></p>
                                            <p><strong>Available Seats:</strong><br><?php echo $event['available_seats']; ?>/<?php echo $event['total_seats']; ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <h5>Address</h5>
                                    <p><?php echo htmlspecialchars($event['address']); ?></p>
                                    
                                    <?php if (isLoggedIn()): ?>
                                    <div class="mt-4">
                                        <?php if ($event['available_seats'] > 0 && $event['status'] === 'active'): ?>
                                            <a href="book_event.php?id=<?php echo $event['id']; ?>" class="btn btn-book btn-lg w-100">
                                                <i class="fas fa-ticket-alt me-2"></i>Book Now
                                            </a>
                                        <?php else: ?>
                                            <button class="btn btn-secondary btn-lg w-100 btn-disabled" disabled>
                                                <i class="fas fa-ban me-2"></i>Event Full or Not Available
                                            </button>
                                        <?php endif; ?>
                                        
                                        <?php if ($user_has_booked && $user_rating == 0): ?>
                                        <button class="btn btn-outline-primary btn-lg w-100 mt-2" data-bs-toggle="modal" data-bs-target="#reviewModal">
                                            <i class="fas fa-star me-2"></i>Rate this Event
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                    <?php else: ?>
                                    <div class="mt-4">
                                        <p class="text-muted">Login to book this event</p>
                                        <a href="login.php" class="btn btn-primary btn-lg w-100">Login to Book</a>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Reviews Section -->
                    <div class="card event-detail-card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Event Reviews</h5>
                        </div>
                        <div class="card-body">
                            <?php if (count($reviews) > 0): ?>
                                <?php foreach ($reviews as $review): ?>
                                    <div class="card review-card mb-3">
                                        <div class="card-body">
                                            <div class="d-flex">
                                                <?php if ($review['user_image']): ?>
                                                    <img src="<?php echo $review['user_image']; ?>" alt="User Image" class="user-image me-3">
                                                <?php else: ?>
                                                    <img src="https://via.placeholder.com/50x50?text=<?php echo substr(htmlspecialchars($review['user_name']), 0, 1); ?>" alt="No Image" class="user-image me-3">
                                                <?php endif; ?>
                                                <div class="flex-grow-1">
                                                    <div class="d-flex justify-content-between">
                                                        <h6 class="card-subtitle mb-1"><?php echo htmlspecialchars($review['user_name']); ?></h6>
                                                        <div class="rating-stars">
                                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                                <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'text-warning' : 'text-secondary'; ?>"></i>
                                                            <?php endfor; ?>
                                                        </div>
                                                    </div>
                                                    <p class="card-text"><?php echo htmlspecialchars($review['review_text']); ?></p>
                                                    <small class="text-muted"><?php echo date('M d, Y', strtotime($review['created_at'])); ?></small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-muted">No reviews yet. Be the first to review this event!</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card event-detail-card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Event Summary</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-3">
                                <div>
                                    <h6>Event Status</h6>
                                    <h4>
                                        <span class="<?php echo 'event-status-' . $event['status']; ?>">
                                            <?php echo ucfirst($event['status']); ?>
                                        </span>
                                    </h4>
                                </div>
                                <div class="text-end">
                                    <i class="fas fa-calendar-alt fa-2x text-primary"></i>
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-between mb-3">
                                <div>
                                    <h6>Ticket Price</h6>
                                    <h4>$<?php echo number_format($event['ticket_price'], 2); ?></h4>
                                </div>
                                <div class="text-end">
                                    <i class="fas fa-tag fa-2x text-success"></i>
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
                                    <h4><?php echo number_format($event['avg_rating'] ?? 0, 1); ?>/5</h4>
                                </div>
                                <div class="text-end">
                                    <i class="fas fa-star fa-2x text-warning"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (isLoggedIn() && $user_has_booked && $user_rating == 0): ?>
                    <!-- Review Modal -->
                    <div class="modal fade" id="reviewModal" tabindex="-1" aria-labelledby="reviewModalLabel" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="reviewModalLabel">Rate this Event</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <form id="reviewForm">
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label for="rating" class="form-label">Your Rating</label>
                                            <div class="rating-stars" id="rating-input">
                                                <i class="fas fa-star fa-2x me-2" data-value="1"></i>
                                                <i class="fas fa-star fa-2x me-2" data-value="2"></i>
                                                <i class="fas fa-star fa-2x me-2" data-value="3"></i>
                                                <i class="fas fa-star fa-2x me-2" data-value="4"></i>
                                                <i class="fas fa-star fa-2x" data-value="5"></i>
                                            </div>
                                            <input type="hidden" id="rating" name="rating" value="0">
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="review_text" class="form-label">Your Review</label>
                                            <textarea class="form-control" id="review_text" name="review_text" rows="4" placeholder="Share your experience..."></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-primary">Submit Review</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php if (isLoggedIn()): ?>
            </div>
        </div>
        <?php else: ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        <?php if (isLoggedIn() && $user_has_booked && $user_rating == 0): ?>
        // Star rating functionality
        document.addEventListener('DOMContentLoaded', function() {
            const stars = document.querySelectorAll('#rating-input i');
            const ratingInput = document.getElementById('rating');
            
            stars.forEach(star => {
                star.addEventListener('click', function() {
                    const value = parseInt(this.getAttribute('data-value'));
                    ratingInput.value = value;
                    
                    // Update star appearance
                    stars.forEach((s, index) => {
                        if (index < value) {
                            s.classList.remove('text-secondary');
                            s.classList.add('text-warning');
                        } else {
                            s.classList.remove('text-warning');
                            s.classList.add('text-secondary');
                        }
                    });
                });
            });
            
            // Submit review form
            document.getElementById('reviewForm').addEventListener('submit', function(e) {
                e.preventDefault();
                
                const rating = document.getElementById('rating').value;
                const reviewText = document.getElementById('review_text').value;
                
                if (rating == 0) {
                    alert('Please select a rating');
                    return;
                }
                
                if (reviewText.trim() === '') {
                    alert('Please enter your review');
                    return;
                }
                
                // Submit the review via AJAX
                fetch('add_review.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        event_id: <?php echo $event_id; ?>,
                        rating: rating,
                        review_text: reviewText
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Review submitted successfully! It will be visible after admin approval.');
                        // Close modal and refresh page
                        bootstrap.Modal.getInstance(document.getElementById('reviewModal')).hide();
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Error: ' + error);
                });
            });
        });
        <?php endif; ?>
    </script>
</body>
</html>