<?php
session_start();

// Check if user is logged in (not admin)
if (isset($_SESSION['user_id']) && !isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit();
}
// Check if admin is logged in
else if (isset($_SESSION['admin_id'])) {
    header("Location: admin/dashboard.php");
    exit();
}
// Otherwise redirect to login page
else {
    header("Location: login.php");
    exit();
}
?>