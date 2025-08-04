<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Database Connection Test</h2>";

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'tradehub');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p style='color: green;'>✓ Database connection successful!</p>";
    
    // Check if users table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✓ Users table exists!</p>";
        
        // Check if admin user exists
        $stmt = $pdo->prepare("SELECT id, name, email, role FROM users WHERE email = 'admin@tradehub.com'");
        $stmt->execute();
        $admin = $stmt->fetch();
        
        if ($admin) {
            echo "<p style='color: green;'>✓ Admin user exists!</p>";
            echo "<p>Admin details: " . $admin['name'] . " (" . $admin['email'] . ") - Role: " . $admin['role'] . "</p>";
        } else {
            echo "<p style='color: red;'>✗ Admin user not found!</p>";
        }
        
        // Show all users
        $stmt = $pdo->query("SELECT id, name, email, role FROM users");
        $users = $stmt->fetchAll();
        echo "<h3>All Users:</h3>";
        echo "<ul>";
        foreach ($users as $user) {
            echo "<li>" . $user['name'] . " (" . $user['email'] . ") - Role: " . $user['role'] . "</li>";
        }
        echo "</ul>";
        
    } else {
        echo "<p style='color: red;'>✗ Users table does not exist!</p>";
        echo "<p>Please run the database schema file first.</p>";
    }
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>✗ Database connection failed: " . $e->getMessage() . "</p>";
    echo "<p>Please make sure:</p>";
    echo "<ul>";
    echo "<li>XAMPP is running</li>";
    echo "<li>MySQL service is started</li>";
    echo "<li>Database 'tradehub' exists</li>";
    echo "<li>Database schema has been imported</li>";
    echo "</ul>";
}
?> 