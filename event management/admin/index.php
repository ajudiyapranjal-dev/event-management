<?php
session_start();

// Redirect to user dashboard if user is logged in
if (isset($_SESSION['user_id']) && !isset($_SESSION['admin_id'])) {
    header("Location: ../dashboard.php");
    exit();
}
// Redirect to admin dashboard if admin is logged in
else if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit();
}
// Otherwise redirect to login page
else {
    header("Location: auth/login.php");
    exit();
}
?>