<?php
require_once '../../auth.php';

// Logout the admin
adminLogout();

// Redirect to login page
header("Location: login.php");
exit();
?>