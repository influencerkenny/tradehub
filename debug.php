<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

echo "<h1>Debug Information</h1>";

echo "<h2>Session Information</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "<h2>Session ID</h2>";
echo "Session ID: " . session_id() . "<br>";

echo "<h2>is_logged_in() function test</h2>";
require_once 'config/database.php';

if (is_logged_in()) {
    echo "✓ User is logged in<br>";
    echo "User ID: " . $_SESSION['user_id'] . "<br>";
    echo "User Name: " . $_SESSION['user_name'] . "<br>";
    echo "User Role: " . $_SESSION['user_role'] . "<br>";
} else {
    echo "✗ User is NOT logged in<br>";
}

echo "<h2>Database Connection Test</h2>";
try {
    $pdo = new PDO("mysql:host=localhost;dbname=tradehub", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✓ Database connection successful<br>";
    
    // Test admin user
    $stmt = $pdo->prepare("SELECT id, name, email, role FROM users WHERE email = 'admin@tradehub.com'");
    $stmt->execute();
    $admin = $stmt->fetch();
    
    if ($admin) {
        echo "✓ Admin user exists in database<br>";
        echo "Admin ID: " . $admin['id'] . "<br>";
        echo "Admin Name: " . $admin['name'] . "<br>";
        echo "Admin Role: " . $admin['role'] . "<br>";
    } else {
        echo "✗ Admin user not found in database<br>";
    }
    
} catch(PDOException $e) {
    echo "✗ Database connection failed: " . $e->getMessage() . "<br>";
}

echo "<h2>Links</h2>";
echo "<a href='auth/login.php'>Go to Login</a><br>";
echo "<a href='auth/register.php'>Go to Register</a><br>";
echo "<a href='dashboard/index.php'>Go to Dashboard</a><br>";
echo "<a href='setup.php'>Run Setup</a><br>";

echo "<h2>Clear Session</h2>";
echo "<a href='clear_session.php'>Clear Session (Logout)</a><br>";
?> 