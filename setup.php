<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>TradeHub Setup</h1>";

// Step 1: Check if we can connect to MySQL
echo "<h2>Step 1: MySQL Connection Test</h2>";
try {
    $pdo = new PDO("mysql:host=localhost", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p style='color: green;'>✓ MySQL connection successful!</p>";
} catch(PDOException $e) {
    echo "<p style='color: red;'>✗ MySQL connection failed: " . $e->getMessage() . "</p>";
    echo "<p>Please make sure XAMPP is running and MySQL service is started.</p>";
    exit();
}

// Step 2: Check if database exists
echo "<h2>Step 2: Database Check</h2>";
try {
    $stmt = $pdo->query("SHOW DATABASES LIKE 'tradehub'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✓ Database 'tradehub' exists!</p>";
    } else {
        echo "<p style='color: orange;'>⚠ Database 'tradehub' does not exist. Creating it...</p>";
        $pdo->exec("CREATE DATABASE tradehub");
        echo "<p style='color: green;'>✓ Database 'tradehub' created!</p>";
    }
} catch(PDOException $e) {
    echo "<p style='color: red;'>✗ Database check failed: " . $e->getMessage() . "</p>";
    exit();
}

// Step 3: Connect to tradehub database
echo "<h2>Step 3: TradeHub Database Connection</h2>";
try {
    $pdo = new PDO("mysql:host=localhost;dbname=tradehub", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p style='color: green;'>✓ Connected to tradehub database!</p>";
} catch(PDOException $e) {
    echo "<p style='color: red;'>✗ Connection to tradehub database failed: " . $e->getMessage() . "</p>";
    exit();
}

// Step 4: Check if tables exist
echo "<h2>Step 4: Tables Check</h2>";
$required_tables = ['users', 'giftcards', 'transactions', 'crypto_orders', 'bill_payments', 'loan_requests'];
$missing_tables = [];

foreach ($required_tables as $table) {
    $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✓ Table '$table' exists!</p>";
    } else {
        echo "<p style='color: red;'>✗ Table '$table' missing!</p>";
        $missing_tables[] = $table;
    }
}

// Step 5: Import schema if tables are missing
if (!empty($missing_tables)) {
    echo "<h2>Step 5: Importing Database Schema</h2>";
    echo "<p>Missing tables: " . implode(', ', $missing_tables) . "</p>";
    
    $schema_file = 'database/schema.sql';
    if (file_exists($schema_file)) {
        $sql = file_get_contents($schema_file);
        try {
            $pdo->exec($sql);
            echo "<p style='color: green;'>✓ Database schema imported successfully!</p>";
        } catch(PDOException $e) {
            echo "<p style='color: red;'>✗ Schema import failed: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<p style='color: red;'>✗ Schema file not found: $schema_file</p>";
    }
}

// Step 6: Check admin user
echo "<h2>Step 6: Admin User Check</h2>";
try {
    $stmt = $pdo->prepare("SELECT id, name, email, role FROM users WHERE email = 'admin@tradehub.com'");
    $stmt->execute();
    $admin = $stmt->fetch();
    
    if ($admin) {
        echo "<p style='color: green;'>✓ Admin user exists!</p>";
        echo "<p><strong>Admin Login Details:</strong></p>";
        echo "<ul>";
        echo "<li>Email: admin@tradehub.com</li>";
        echo "<li>Password: admin123</li>";
        echo "<li>Role: " . $admin['role'] . "</li>";
        echo "</ul>";
    } else {
        echo "<p style='color: red;'>✗ Admin user not found!</p>";
        echo "<p>Creating admin user...</p>";
        
        $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute(['Admin', 'admin@tradehub.com', $hashed_password, 'admin']);
        echo "<p style='color: green;'>✓ Admin user created!</p>";
    }
} catch(PDOException $e) {
    echo "<p style='color: red;'>✗ Admin user check failed: " . $e->getMessage() . "</p>";
}

// Step 7: Test login functionality
echo "<h2>Step 7: Login Test</h2>";
try {
    $stmt = $pdo->prepare("SELECT id, name, email, password, role FROM users WHERE email = 'admin@tradehub.com'");
    $stmt->execute();
    $user = $stmt->fetch();
    
    if ($user && password_verify('admin123', $user['password'])) {
        echo "<p style='color: green;'>✓ Login test successful!</p>";
        echo "<p>User ID: " . $user['id'] . "</p>";
        echo "<p>User Name: " . $user['name'] . "</p>";
        echo "<p>User Role: " . $user['role'] . "</p>";
    } else {
        echo "<p style='color: red;'>✗ Login test failed!</p>";
    }
} catch(PDOException $e) {
    echo "<p style='color: red;'>✗ Login test failed: " . $e->getMessage() . "</p>";
}

echo "<h2>Setup Complete!</h2>";
echo "<p>If everything shows green checkmarks above, your TradeHub platform is ready to use!</p>";
echo "<p><a href='auth/login.php' style='background: #000080; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login Page</a></p>";
?> 