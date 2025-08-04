<?php
// Simple test script to check image paths
echo "<h2>Simple Image Path Test</h2>";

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
    
    // Test one image
    if (count($files) > 2) {
        $test_file = $files[2]; // Skip . and ..
        $test_path = '../uploads/giftcards/' . $test_file;
        echo "<p><strong>Testing image:</strong> $test_file</p>";
        echo "<p><strong>Full path:</strong> $test_path</p>";
        echo "<p><strong>File exists:</strong> " . (file_exists($test_path) ? 'YES' : 'NO') . "</p>";
        
        if (file_exists($test_path)) {
            echo "<p><strong>Image preview:</strong></p>";
            echo "<img src='$test_path' style='max-width: 300px; max-height: 200px; border: 1px solid #ccc;'>";
        }
    }
} else {
    echo "<p>Uploads directory not found!</p>";
}
?> 