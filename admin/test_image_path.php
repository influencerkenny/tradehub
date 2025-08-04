<?php
session_start();
require_once '../config/database.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    echo "Unauthorized";
    exit();
}

echo "<h2>Image Path Test</h2>";

// Check uploads directory
$uploads_dir = '../uploads/giftcards/';
echo "<p>Uploads directory: $uploads_dir</p>";
echo "<p>Directory exists: " . (is_dir($uploads_dir) ? 'YES' : 'NO') . "</p>";
echo "<p>Directory readable: " . (is_readable($uploads_dir) ? 'YES' : 'NO') . "</p>";

if (is_dir($uploads_dir)) {
    $files = scandir($uploads_dir);
    echo "<p>Files in uploads directory:</p>";
    echo "<ul>";
    foreach ($files as $file) {
        if ($file != '.' && $file != '..') {
            $file_path = $uploads_dir . $file;
            $file_size = filesize($file_path);
            $file_type = mime_content_type($file_path);
            echo "<li>$file (Size: $file_size bytes, Type: $file_type)</li>";
        }
    }
    echo "</ul>";
}

// Test a sample transaction
$stmt = $pdo->prepare("
    SELECT t.*, u.name as user_name, u.email as user_email
    FROM transactions t
    JOIN users u ON t.user_id = u.id
    WHERE t.type = 'giftcard'
    LIMIT 1
");
$stmt->execute();
$transaction = $stmt->fetch(PDO::FETCH_ASSOC);

if ($transaction) {
    echo "<h3>Sample Transaction</h3>";
    echo "<p>Transaction ID: " . $transaction['id'] . "</p>";
    echo "<p>Details JSON:</p>";
    echo "<pre>" . htmlspecialchars($transaction['details']) . "</pre>";
    
    $details = json_decode($transaction['details'], true);
    if ($details) {
        echo "<p>Parsed details:</p>";
        echo "<pre>" . print_r($details, true) . "</pre>";
        
        $image_path = $details['giftcard_image'] ?? '';
        echo "<p>Original image path: $image_path</p>";
        
        if (!empty($image_path)) {
            if (!preg_match('/^https?:\/\//', $image_path)) {
                $full_path = '../uploads/giftcards/' . basename($image_path);
                echo "<p>Constructed full path: $full_path</p>";
                echo "<p>File exists: " . (file_exists($full_path) ? 'YES' : 'NO') . "</p>";
                
                if (file_exists($full_path)) {
                    echo "<p>File size: " . filesize($full_path) . " bytes</p>";
                    echo "<p>MIME type: " . mime_content_type($full_path) . "</p>";
                    echo "<p>Image preview:</p>";
                    echo "<img src='$full_path' style='max-width: 300px; max-height: 200px; border: 1px solid #ccc;'>";
                }
            } else {
                echo "<p>External URL: $image_path</p>";
            }
        } else {
            echo "<p>No image path found in transaction details</p>";
        }
    }
} else {
    echo "<p>No giftcard transactions found</p>";
}
?> 