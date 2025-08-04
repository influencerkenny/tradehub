<?php
session_start();
require_once '../config/database.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $transaction_id = (int)$_GET['id'];
    
    try {
        // Get detailed transaction information
        $stmt = $pdo->prepare("
            SELECT t.*, u.name as user_name, u.email as user_email, u.phone as user_phone,
                   JSON_EXTRACT(t.details, '$.giftcard_name') as giftcard_name,
                   JSON_EXTRACT(t.details, '$.rate') as rate,
                   JSON_EXTRACT(t.details, '$.usd_amount') as usd_amount,
                   JSON_EXTRACT(t.details, '$.instructions') as instructions,
                   JSON_EXTRACT(t.details, '$.giftcard_image') as giftcard_image
            FROM transactions t 
            JOIN users u ON t.user_id = u.id 
            WHERE t.id = ? AND t.type = 'giftcard'
        ");
        $stmt->execute([$transaction_id]);
        $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($transaction) {
            // Format the data for JSON response
            $transaction['amount'] = (float)($transaction['amount'] ?? 0);
            $transaction['rate'] = (float)($transaction['rate'] ?? 0);
            $transaction['usd_amount'] = (float)($transaction['usd_amount'] ?? 0);
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'transaction' => $transaction
            ]);
        } else {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Transaction not found'
            ]);
        }
    } catch (Exception $e) {
        // Log the error for debugging
        error_log("Transaction details error: " . $e->getMessage());
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Error retrieving transaction details: ' . $e->getMessage()
        ]);
    }
} else {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request'
    ]);
}
?> 