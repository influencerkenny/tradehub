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

// Get a sample transaction
$stmt = $pdo->prepare("
    SELECT t.*, u.name as user_name, u.email as user_email
    FROM transactions t
    JOIN users u ON t.user_id = u.id
    WHERE t.type = 'giftcard'
    LIMIT 1
");
$stmt->execute();
$transaction = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Image Display Test</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h2>Image Display Test</h2>
        
        <?php if ($transaction): ?>
            <div class="card">
                <div class="card-header">
                    <h5>Transaction #<?php echo $transaction['id']; ?></h5>
                </div>
                <div class="card-body">
                    <h6>Original Details JSON:</h6>
                    <pre><?php echo htmlspecialchars($transaction['details']); ?></pre>
                    
                    <?php
                    $details = json_decode($transaction['details'], true);
                    if ($details):
                        $image_path = $details['giftcard_image'] ?? '';
                        echo "<h6>Parsed Image Path: " . htmlspecialchars($image_path) . "</h6>";
                        
                        if (!empty($image_path)):
                            if (!preg_match('/^https?:\/\//', $image_path)):
                                $full_path = '/tradehub/uploads/giftcards/' . basename($image_path);
                                echo "<h6>Constructed Path: " . htmlspecialchars($full_path) . "</h6>";
                                echo "<h6>File Exists: " . (file_exists('../uploads/giftcards/' . basename($image_path)) ? 'YES' : 'NO') . "</h6>";
                                ?>
                                <div class="mt-3">
                                    <h6>Image Display Test:</h6>
                                    <div class="text-center">
                                        <img src="<?php echo $full_path; ?>" 
                                             alt="Giftcard" 
                                             class="img-fluid rounded shadow-sm" 
                                             style="max-height: 400px; max-width: 100%; object-fit: contain;"
                                             onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                        <div style="display: none; color: #dc3545; font-size: 0.9rem;">
                                            <i class="fas fa-exclamation-triangle"></i> Image could not be loaded
                                        </div>
                                    </div>
                                </div>
                                <?php
                            else:
                                echo "<p>External URL: " . htmlspecialchars($image_path) . "</p>";
                            endif;
                        else:
                            echo "<p>No image path found in transaction details</p>";
                        endif;
                    endif;
                    ?>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-warning">No giftcard transactions found</div>
        <?php endif; ?>
        
        <div class="mt-3">
            <a href="giftcards.php" class="btn btn-primary">Back to Giftcards</a>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 