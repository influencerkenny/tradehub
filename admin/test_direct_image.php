<?php
// Simple test to verify image access
echo "<h2>Direct Image Access Test</h2>";

// List all images in the uploads directory
$uploads_dir = '../uploads/giftcards/';
$files = scandir($uploads_dir);

echo "<h3>Available Images:</h3>";
echo "<ul>";
foreach ($files as $file) {
    if ($file != '.' && $file != '..') {
        $image_path = '/tradehub/uploads/giftcards/' . $file;
        echo "<li>";
        echo "<strong>$file</strong><br>";
        echo "Path: $image_path<br>";
        echo "<img src='$image_path' style='max-width: 200px; max-height: 150px; border: 1px solid #ccc; margin: 10px;' onerror='this.style.border=\"2px solid red\"; this.alt=\"Failed to load\";' onload='this.style.border=\"2px solid green\";'>";
        echo "</li>";
    }
}
echo "</ul>";

echo "<h3>Test with different path formats:</h3>";
if (count($files) > 2) {
    $test_file = $files[2]; // Skip . and ..
    
    echo "<h4>Testing: $test_file</h4>";
    
    $paths = [
        "/tradehub/uploads/giftcards/$test_file",
        "../uploads/giftcards/$test_file",
        "../../uploads/giftcards/$test_file",
        "uploads/giftcards/$test_file"
    ];
    
    foreach ($paths as $path) {
        echo "<p><strong>Path:</strong> $path</p>";
        echo "<img src='$path' style='max-width: 200px; max-height: 150px; border: 1px solid #ccc; margin: 10px;' onerror='this.style.border=\"2px solid red\"; this.alt=\"Failed to load: $path\";' onload='this.style.border=\"2px solid green\";'>";
        echo "<br><br>";
    }
}
?> 