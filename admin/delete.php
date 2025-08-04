<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = (int)$_POST['id'];
    $type = $_POST['type'];
    
    try {
        switch ($type) {
            case 'giftcard':
                $stmt = $pdo->prepare("DELETE FROM transactions WHERE id = ? AND type = 'giftcard'");
                $stmt->execute([$id]);
                break;
                
            case 'crypto':
                $stmt = $pdo->prepare("DELETE FROM crypto_orders WHERE id = ?");
                $stmt->execute([$id]);
                break;
                
            case 'bill':
                $stmt = $pdo->prepare("DELETE FROM bill_payments WHERE id = ?");
                $stmt->execute([$id]);
                break;
                
            case 'loan':
                $stmt = $pdo->prepare("DELETE FROM loan_requests WHERE id = ?");
                $stmt->execute([$id]);
                break;
                
            default:
                http_response_code(400);
                exit('Invalid transaction type');
        }
        
        echo 'success';
    } catch (Exception $e) {
        http_response_code(500);
        exit('Database error');
    }
} else {
    http_response_code(405);
    exit('Method not allowed');
}
?> 