<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    header("Location: ../auth/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $transaction_id = (int)$_GET['id'];
    
    try {
                        // Update transaction status to rejected
                $stmt = $pdo->prepare("UPDATE transactions SET status = 'rejected' WHERE id = ? AND type = 'giftcard'");
        $result = $stmt->execute([$transaction_id]);
        
        if ($result && $stmt->rowCount() > 0) {
            // Redirect back with success message
            header("Location: giftcards.php?success=Transaction rejected successfully");
            exit();
        } else {
            header("Location: giftcards.php?error=Transaction not found or already processed");
            exit();
        }
    } catch (Exception $e) {
        header("Location: giftcards.php?error=Error processing rejection");
        exit();
    }
} else {
    header("Location: giftcards.php");
    exit();
}
?> 