<?php
session_start();
require_once '../config/database.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Giftcard Image Path Debug</h2>";

// Check uploads directory
$uploads_dir = '../uploads/giftcards/';
echo "<p><strong>Uploads directory:</strong> $uploads_dir</p>";
echo "<p><strong>Directory exists:</strong> " . (is_dir($uploads_dir) ? 'YES' : 'NO') . "</p>";

if (is_dir($uploads_dir)) {
    $files = scandir($uploads_dir);
    echo "<p><strong>Files in uploads directory:</strong></p>";
    echo "<ul>";
    foreach ($files as $file) {
        if ($file != '.' && $file != '..') {
            $file_path = $uploads_dir . $file;
            $file_size = filesize($file_path);
            echo "<li>$file (Size: $file_size bytes)</li>";
        }
    }
    echo "</ul>";
}

// Get a sample transaction
$stmt = $pdo->prepare("
    SELECT t.*, u.name as user_name, u.email as user_email
    FROM transactions t
    JOIN users u ON t.user_id = u.id
    WHERE t.type = 'giftcard'
    LIMIT 3
");
$stmt->execute();
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($transactions) {
    echo "<h3>Sample Transactions</h3>";
    foreach ($transactions as $index => $transaction) {
        echo "<h4>Transaction #" . ($index + 1) . " (ID: " . $transaction['id'] . ")</h4>";
        echo "<p><strong>Details JSON:</strong></p>";
        echo "<pre>" . htmlspecialchars($transaction['details']) . "</pre>";
        
        $details = json_decode($transaction['details'], true);
        if ($details) {
            echo "<p><strong>Parsed details:</strong></p>";
            echo "<pre>" . print_r($details, true) . "</pre>";
            
            $image_path = $details['giftcard_image'] ?? '';
            echo "<p><strong>Original image path:</strong> $image_path</p>";
            
            if (!empty($image_path)) {
                if (!preg_match('/^https?:\/\//', $image_path)) {
                    $full_path = '../uploads/giftcards/' . basename($image_path);
                    echo "<p><strong>Constructed full path:</strong> $full_path</p>";
                    echo "<p><strong>File exists:</strong> " . (file_exists($full_path) ? 'YES' : 'NO') . "</p>";
                    
                    if (file_exists($full_path)) {
                        echo "<p><strong>File size:</strong> " . filesize($full_path) . " bytes</p>";
                        echo "<p><strong>Image preview:</strong></p>";
                        echo "<img src='$full_path' style='max-width: 300px; max-height: 200px; border: 1px solid #ccc;'>";
                    }
                } else {
                    echo "<p><strong>External URL:</strong> $image_path</p>";
                }
            } else {
                echo "<p><strong>No image path found in transaction details</strong></p>";
            }
        }
        echo "<hr>";
    }
} else {
    echo "<p>No giftcard transactions found</p>";
}
?> 