<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if (!is_logged_in()) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $account_id = (int)$_GET['account_id'];
    $user_id = $_SESSION['user_id'];
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM bank_accounts WHERE id = ? AND user_id = ?");
        $stmt->execute([$account_id, $user_id]);
        $account = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($account) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'account' => $account
            ]);
        } else {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'error' => 'Account not found'
            ]);
        }
    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'error' => 'Database error'
        ]);
    }
} else {
    http_response_code(405);
    exit('Method not allowed');
}
?> 