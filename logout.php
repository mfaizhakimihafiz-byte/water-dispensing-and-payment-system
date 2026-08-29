<?php
// logout.php
session_start();

// Unset all session variables
session_unset();

// Destroy the active session
session_destroy();

// Redirect to login page
header("Location: login.php");
exit();
?>