<?php
require_once 'auth.php';

// Logout the user
userLogout();

// Redirect to login page
header("Location: login.php");
exit();
?>