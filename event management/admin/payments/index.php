<?php
require_once '../../auth.php';
requireAdminLogin();

// Get all payments with user and booking information
$payments = fetch_all("SELECT p.*, u.full_name as user_name, b.booking_reference as booking_ref 
                       FROM payments p 
                       JOIN users u ON p.user_id = u.id 
                       JOIN bookings b ON p.booking_id = b.id 
                       ORDER BY p.created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments - Event Management System</title>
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
        
        .status-pending {
            color: #ffc107;
            font-weight: bold;
        }
        
        .status-completed {
            color: #28a745;
            font-weight: bold;
        }
        
        .status-failed {
            color: #dc3545;
            font-weight: bold;
        }
        
        .status-refunded {
            color: #17a2b8;
            font-weight: bold;
        }
        
        .payment-method-credit_card {
            color: #007bff;
        }
        
        .payment-method-debit_card {
            color: #28a745;
        }
        
        .payment-method-paypal {
            color: #ffc107;
        }
        
        .payment-method-bank_transfer {
            color: #6c757d;
        }
        
        .table th {
            border-top: none;
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(0, 0, 0, 0.05);
        }
        
        .action-btn {
            margin: 0 2px;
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
                        <a class="nav-link" href="../events/index.php">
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
                        <a class="nav-link active" href="index.php">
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
                    <h1 class="h3">Payments Management</h1>
                </div>

                <!-- Payments Table -->
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Transaction ID</th>
                                        <th>User</th>
                                        <th>Booking Ref</th>
                                        <th>Amount</th>
                                        <th>Method</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($payments) > 0): ?>
                                        <?php foreach ($payments as $payment): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($payment['transaction_id']); ?></td>
                                                <td><?php echo htmlspecialchars($payment['user_name']); ?></td>
                                                <td><?php echo htmlspecialchars($payment['booking_ref']); ?></td>
                                                <td>$<?php echo number_format($payment['amount'], 2); ?></td>
                                                <td>
                                                    <span class="payment-method-<?php echo $payment['payment_method']; ?>">
                                                        <?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'])); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="<?php echo 'status-' . $payment['payment_status']; ?>">
                                                        <?php echo ucfirst($payment['payment_status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M d, Y H:i', strtotime($payment['payment_date'])); ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary action-btn" onclick="viewPayment(<?php echo $payment['id']; ?>)">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-info action-btn" onclick="updateStatus(<?php echo $payment['id']; ?>, '<?php echo $payment['payment_status']; ?>')">
                                                        <i class="fas fa-sync-alt"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center">No payments found.</td>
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

    <!-- View Payment Modal -->
    <div class="modal fade" id="viewPaymentModal" tabindex="-1" aria-labelledby="viewPaymentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewPaymentModalLabel">Payment Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h5>Payment Information</h5>
                            <p><strong>Transaction ID:</strong> <span id="view_transaction_id"></span></p>
                            <p><strong>Amount:</strong> <span id="view_amount"></span></p>
                            <p><strong>Payment Method:</strong> <span id="view_payment_method"></span></p>
                            <p><strong>Payment Status:</strong> <span id="view_payment_status" class="badge"></span></p>
                            <p><strong>Payment Date:</strong> <span id="view_payment_date"></span></p>
                        </div>
                        <div class="col-md-6">
                            <h5>User Information</h5>
                            <p><strong>Name:</strong> <span id="view_user_name"></span></p>
                            <p><strong>Email:</strong> <span id="view_user_email"></span></p>
                            <p><strong>Booking Reference:</strong> <span id="view_booking_ref"></span></p>
                        </div>
                    </div>
                    
                    <div class="row mt-3">
                        <div class="col-md-12">
                            <h5>Booking Information</h5>
                            <div id="booking_details"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Update Status Modal -->
    <div class="modal fade" id="updateStatusModal" tabindex="-1" aria-labelledby="updateStatusModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="updateStatusModalLabel">Update Payment Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="updateStatusForm">
                    <input type="hidden" id="update_payment_id" name="payment_id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="new_payment_status" class="form-label">New Status</label>
                            <select class="form-control" id="new_payment_status" name="status" required>
                                <option value="pending">Pending</option>
                                <option value="completed">Completed</option>
                                <option value="failed">Failed</option>
                                <option value="refunded">Refunded</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // View Payment Function
        function viewPayment(paymentId) {
            fetch(`get_payment.php?id=${paymentId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const payment = data.payment;
                    
                    document.getElementById('view_transaction_id').textContent = payment.transaction_id;
                    document.getElementById('view_amount').textContent = '$' + parseFloat(payment.amount).toFixed(2);
                    document.getElementById('view_payment_method').textContent = payment.payment_method.charAt(0).toUpperCase() + payment.payment_method.slice(1).replace('_', ' ');
                    document.getElementById('view_payment_date').textContent = new Date(payment.payment_date).toLocaleString();
                    
                    // Set status badge
                    const statusElement = document.getElementById('view_payment_status');
                    statusElement.textContent = payment.payment_status.charAt(0).toUpperCase() + payment.payment_status.slice(1);
                    statusElement.className = 'badge';
                    if (payment.payment_status === 'completed') {
                        statusElement.classList.add('bg-success');
                    } else if (payment.payment_status === 'pending') {
                        statusElement.classList.add('bg-warning');
                    } else if (payment.payment_status === 'failed') {
                        statusElement.classList.add('bg-danger');
                    } else {
                        statusElement.classList.add('bg-info');
                    }
                    
                    document.getElementById('view_user_name').textContent = payment.user_name;
                    document.getElementById('view_user_email').textContent = payment.user_email;
                    document.getElementById('view_booking_ref').textContent = payment.booking_ref;
                    
                    // Load booking details
                    fetch(`../bookings/get_booking.php?id=${payment.booking_id}`)
                    .then(response => response.json())
                    .then(bookingData => {
                        if (bookingData.success) {
                            const booking = bookingData.booking;
                            document.getElementById('booking_details').innerHTML = `
                                <p><strong>Event:</strong> ${booking.event_title}</p>
                                <p><strong>Event Date:</strong> ${new Date(booking.event_date).toLocaleDateString()}</p>
                                <p><strong>Seats Booked:</strong> ${booking.seats_booked}</p>
                                <p><strong>Booking Status:</strong> ${booking.status.charAt(0).toUpperCase() + booking.status.slice(1)}</p>
                            `;
                        } else {
                            document.getElementById('booking_details').innerHTML = '<p>Booking details not available.</p>';
                        }
                    })
                    .catch(error => {
                        document.getElementById('booking_details').innerHTML = '<p>Error loading booking details.</p>';
                    });
                    
                    const viewModal = new bootstrap.Modal(document.getElementById('viewPaymentModal'));
                    viewModal.show();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Error: ' + error);
            });
        }
        
        // Update Status Function
        function updateStatus(paymentId, currentStatus) {
            document.getElementById('update_payment_id').value = paymentId;
            document.getElementById('new_payment_status').value = currentStatus;
            
            const updateModal = new bootstrap.Modal(document.getElementById('updateStatusModal'));
            updateModal.show();
        }
        
        // Update Status Form Submission
        document.getElementById('updateStatusForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const paymentId = document.getElementById('update_payment_id').value;
            const newStatus = document.getElementById('new_payment_status').value;
            
            fetch('update_payment_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({id: paymentId, status: newStatus})
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Payment status updated successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Error: ' + error);
            });
        });
    </script>
</body>
</html>