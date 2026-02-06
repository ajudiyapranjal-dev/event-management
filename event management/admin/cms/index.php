<?php
require_once '../../auth.php';
requireAdminLogin();

// Get all CMS pages (we'll use settings table to store CMS content)
$about_us = getSetting('about_us') ?: '';
$contact_us = getSetting('contact_us') ?: '';
$terms_conditions = getSetting('terms_conditions') ?: '';
$privacy_policy = getSetting('privacy_policy') ?: '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CMS Pages - Event Management System</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- CKEditor -->
    <script src="https://cdn.ckeditor.com/4.22.1/standard/ckeditor.js"></script>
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
        
        .cms-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        }
        
        .nav-tabs .nav-link {
            color: #6c757d;
        }
        
        .nav-tabs .nav-link.active {
            color: #007bff;
            border-bottom: 3px solid #007bff;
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
                        <a class="nav-link" href="../notifications/index.php">
                            <i class="fas fa-bell"></i> Notifications
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">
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
                    <h1 class="h3">CMS Pages Management</h1>
                </div>

                <!-- CMS Pages Tabs -->
                <div class="card cms-card">
                    <div class="card-header">
                        <ul class="nav nav-tabs card-header-tabs" id="cmsTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="about-tab" data-bs-toggle="tab" data-bs-target="#about" type="button" role="tab">About Us</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="contact-tab" data-bs-toggle="tab" data-bs-target="#contact" type="button" role="tab">Contact Us</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="terms-tab" data-bs-toggle="tab" data-bs-target="#terms" type="button" role="tab">Terms & Conditions</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="privacy-tab" data-bs-toggle="tab" data-bs-target="#privacy" type="button" role="tab">Privacy Policy</button>
                            </li>
                        </ul>
                    </div>
                    <div class="card-body">
                        <div class="tab-content" id="cmsTabContent">
                            <!-- About Us Tab -->
                            <div class="tab-pane fade show active" id="about" role="tabpanel">
                                <form id="aboutForm">
                                    <div class="mb-3">
                                        <label for="about_content" class="form-label">About Us Content</label>
                                        <textarea class="form-control" id="about_content" name="content" rows="15"><?php echo htmlspecialchars($about_us); ?></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Update About Us</button>
                                </form>
                            </div>
                            
                            <!-- Contact Us Tab -->
                            <div class="tab-pane fade" id="contact" role="tabpanel">
                                <form id="contactForm">
                                    <div class="mb-3">
                                        <label for="contact_content" class="form-label">Contact Us Content</label>
                                        <textarea class="form-control" id="contact_content" name="content" rows="15"><?php echo htmlspecialchars($contact_us); ?></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Update Contact Us</button>
                                </form>
                            </div>
                            
                            <!-- Terms & Conditions Tab -->
                            <div class="tab-pane fade" id="terms" role="tabpanel">
                                <form id="termsForm">
                                    <div class="mb-3">
                                        <label for="terms_content" class="form-label">Terms & Conditions Content</label>
                                        <textarea class="form-control" id="terms_content" name="content" rows="15"><?php echo htmlspecialchars($terms_conditions); ?></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Update Terms & Conditions</button>
                                </form>
                            </div>
                            
                            <!-- Privacy Policy Tab -->
                            <div class="tab-pane fade" id="privacy" role="tabpanel">
                                <form id="privacyForm">
                                    <div class="mb-3">
                                        <label for="privacy_content" class="form-label">Privacy Policy Content</label>
                                        <textarea class="form-control" id="privacy_content" name="content" rows="15"><?php echo htmlspecialchars($privacy_policy); ?></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Update Privacy Policy</button>
                                </form>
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
        // Initialize CKEditor for all textareas
        CKEDITOR.replace('about_content', {
            height: 300
        });
        CKEDITOR.replace('contact_content', {
            height: 300
        });
        CKEDITOR.replace('terms_content', {
            height: 300
        });
        CKEDITOR.replace('privacy_content', {
            height: 300
        });
        
        // Update CMS page function
        function updateCMSPage(page, content) {
            fetch('update_cms_page.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({page: page, content: content})
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Page updated successfully!');
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Error: ' + error);
            });
        }
        
        // Form submission handlers
        document.getElementById('aboutForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const content = CKEDITOR.instances['about_content'].getData();
            updateCMSPage('about_us', content);
        });
        
        document.getElementById('contactForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const content = CKEDITOR.instances['contact_content'].getData();
            updateCMSPage('contact_us', content);
        });
        
        document.getElementById('termsForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const content = CKEDITOR.instances['terms_content'].getData();
            updateCMSPage('terms_conditions', content);
        });
        
        document.getElementById('privacyForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const content = CKEDITOR.instances['privacy_content'].getData();
            updateCMSPage('privacy_policy', content);
        });
    </script>
</body>
</html>