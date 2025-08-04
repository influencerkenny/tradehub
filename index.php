<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!is_logged_in()) {
    header("Location: auth/login.php");
    exit();
}

// Redirect to dashboard if logged in
header("Location: dashboard/index.php");
exit();
?> 