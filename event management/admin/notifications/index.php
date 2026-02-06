<?php
require_once '../../auth.php';
requireAdminLogin();

// Get all notifications
$notifications = fetch_all("SELECT n.*, u.full_name as user_name, a.full_name as admin_name 
                           FROM notifications n 
                           LEFT JOIN users u ON n.user_id = u.id 
                           LEFT JOIN admins a ON n.admin_id = a.id 
                           ORDER BY n.created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - Event Management System</title>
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
        
        .type-info {
            color: #17a2b8;
        }
        
        .type-warning {
            color: #ffc107;
        }
        
        .type-success {
            color: #28a745;
        }
        
        .type-error {
            color: #dc3545;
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
                        <a class="nav-link active" href="index.php">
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
                    <h1 class="h3">Notifications Management</h1>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addNotificationModal">
                        <i class="fas fa-plus me-1"></i> Add Notification
                    </button>
                </div>

                <!-- Notifications Table -->
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Message</th>
                                        <th>Type</th>
                                        <th>Target</th>
                                        <th>Created At</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($notifications) > 0): ?>
                                        <?php foreach ($notifications as $notification): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($notification['title']); ?></td>
                                                <td><?php echo htmlspecialchars(substr($notification['message'], 0, 50)) . (strlen($notification['message']) > 50 ? '...' : ''); ?></td>
                                                <td>
                                                    <span class="<?php echo 'type-' . $notification['type']; ?>">
                                                        <i class="fas fa-circle me-1"></i>
                                                        <?php echo ucfirst($notification['type']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($notification['user_id']): ?>
                                                        <span class="badge bg-primary">User: <?php echo htmlspecialchars($notification['user_name']); ?></span>
                                                    <?php elseif ($notification['admin_id']): ?>
                                                        <span class="badge bg-info">Admin: <?php echo htmlspecialchars($notification['admin_name']); ?></span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">All</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo date('M d, Y H:i', strtotime($notification['created_at'])); ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary action-btn" onclick="viewNotification(<?php echo $notification['id']; ?>)">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-danger action-btn" onclick="deleteNotification(<?php echo $notification['id']; ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center">No notifications found.</td>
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

    <!-- Add Notification Modal -->
    <div class="modal fade" id="addNotificationModal" tabindex="-1" aria-labelledby="addNotificationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addNotificationModalLabel">Add New Notification</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="addNotificationForm">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="title" class="form-label">Title</label>
                                    <input type="text" class="form-control" id="title" name="title" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="type" class="form-label">Type</label>
                                    <select class="form-control" id="type" name="type" required>
                                        <option value="info">Info</option>
                                        <option value="warning">Warning</option>
                                        <option value="success">Success</option>
                                        <option value="error">Error</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="target_type" class="form-label">Target Type</label>
                                    <select class="form-control" id="target_type" name="target_type" required>
                                        <option value="all">All Users</option>
                                        <option value="user">Specific User</option>
                                        <option value="admin">Specific Admin</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3" id="user_select" style="display: none;">
                                    <label for="user_id" class="form-label">Select User</label>
                                    <select class="form-control" id="user_id" name="user_id">
                                        <option value="">Select User</option>
                                        <?php 
                                        $users = fetch_all("SELECT id, full_name FROM users");
                                        foreach ($users as $user): 
                                        ?>
                                            <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['full_name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3" id="admin_select" style="display: none;">
                                    <label for="admin_id" class="form-label">Select Admin</label>
                                    <select class="form-control" id="admin_id" name="admin_id">
                                        <option value="">Select Admin</option>
                                        <?php 
                                        $admins = fetch_all("SELECT id, full_name FROM admins");
                                        foreach ($admins as $admin): 
                                        ?>
                                            <option value="<?php echo $admin['id']; ?>"><?php echo htmlspecialchars($admin['full_name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="message" class="form-label">Message</label>
                                    <textarea class="form-control" id="message" name="message" rows="6" required></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Add Notification</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View Notification Modal -->
    <div class="modal fade" id="viewNotificationModal" tabindex="-1" aria-labelledby="viewNotificationModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewNotificationModalLabel">Notification Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <h5 id="view_title"></h5>
                    <p><strong>Type:</strong> <span id="view_type" class="badge"></span></p>
                    <p><strong>Target:</strong> <span id="view_target"></span></p>
                    <p><strong>Created At:</strong> <span id="view_created_at"></span></p>
                    <div class="mt-3">
                        <strong>Message:</strong>
                        <p id="view_message"></p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Show/hide user/admin selection based on target type
        document.getElementById('target_type').addEventListener('change', function() {
            const targetType = this.value;
            
            document.getElementById('user_select').style.display = targetType === 'user' ? 'block' : 'none';
            document.getElementById('admin_select').style.display = targetType === 'admin' ? 'block' : 'none';
        });
        
        // Add Notification Form Submission
        document.getElementById('addNotificationForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const targetType = document.getElementById('target_type').value;
            let targetId = null;
            
            if (targetType === 'user') {
                targetId = document.getElementById('user_id').value;
            } else if (targetType === 'admin') {
                targetId = document.getElementById('admin_id').value;
            }
            
            const data = {
                title: document.getElementById('title').value,
                message: document.getElementById('message').value,
                type: document.getElementById('type').value,
                target_type: targetType,
                target_id: targetId
            };
            
            fetch('add_notification.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Notification added successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Error: ' + error);
            });
        });
        
        // View Notification Function
        function viewNotification(notificationId) {
            fetch(`get_notification.php?id=${notificationId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const notification = data.notification;
                    
                    document.getElementById('view_title').textContent = notification.title;
                    document.getElementById('view_message').textContent = notification.message;
                    document.getElementById('view_created_at').textContent = new Date(notification.created_at).toLocaleString();
                    
                    // Set type badge
                    const typeElement = document.getElementById('view_type');
                    typeElement.textContent = notification.type.charAt(0).toUpperCase() + notification.type.slice(1);
                    typeElement.className = 'badge';
                    if (notification.type === 'info') {
                        typeElement.classList.add('bg-info');
                    } else if (notification.type === 'warning') {
                        typeElement.classList.add('bg-warning');
                    } else if (notification.type === 'success') {
                        typeElement.classList.add('bg-success');
                    } else {
                        typeElement.classList.add('bg-danger');
                    }
                    
                    // Set target
                    if (notification.user_id) {
                        document.getElementById('view_target').innerHTML = `<span class="badge bg-primary">User: ${notification.user_name}</span>`;
                    } else if (notification.admin_id) {
                        document.getElementById('view_target').innerHTML = `<span class="badge bg-info">Admin: ${notification.admin_name}</span>`;
                    } else {
                        document.getElementById('view_target').innerHTML = '<span class="badge bg-secondary">All</span>';
                    }
                    
                    const viewModal = new bootstrap.Modal(document.getElementById('viewNotificationModal'));
                    viewModal.show();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Error: ' + error);
            });
        }
        
        // Delete Notification Function
        function deleteNotification(notificationId) {
            if (confirm('Are you sure you want to delete this notification?')) {
                fetch('delete_notification.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({id: notificationId})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Notification deleted successfully!');
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Error: ' + error);
                });
            }
        }
    </script>
</body>
</html>