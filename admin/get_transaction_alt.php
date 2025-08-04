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
        // Get detailed transaction information including bank account details
        $stmt = $pdo->prepare("
            SELECT 
                t.*, 
                u.name as user_name, 
                u.email as user_email,
                ba.account_name,
                ba.account_number,
                ba.bank_name,
                ba.account_type
            FROM transactions t
            JOIN users u ON t.user_id = u.id
            LEFT JOIN bank_accounts ba ON t.bank_account_id = ba.id
            WHERE t.id = ? AND t.type = 'giftcard'
        ");
        $stmt->execute([$transaction_id]);
        $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($transaction) {
            // Parse the details JSON manually
            $details = json_decode($transaction['details'], true);
            
            // Add parsed details to transaction
            $transaction['giftcard_name'] = $details['giftcard_name'] ?? 'Unknown';
            $transaction['rate'] = (float)($details['rate'] ?? 0);
            $transaction['usd_amount'] = (float)($details['usd_amount'] ?? 0);
            $transaction['instructions'] = $details['instructions'] ?? '';
            
            // Fix the image path to be absolute
            $image_path = $details['giftcard_image'] ?? '';
            error_log("Original image path: " . $image_path);
            
            if (!empty($image_path)) {
                // If the path doesn't start with http, make it relative to the uploads directory
                if (!preg_match('/^https?:\/\//', $image_path)) {
                    $transaction['giftcard_image'] = '/tradehub/uploads/giftcards/' . basename($image_path);
                    error_log("Constructed image path: " . $transaction['giftcard_image']);
                } else {
                    $transaction['giftcard_image'] = $image_path;
                    error_log("External image path: " . $transaction['giftcard_image']);
                }
            } else {
                $transaction['giftcard_image'] = '';
                error_log("No image path found");
            }
            
            // Format the data for JSON response
            $transaction['amount'] = (float)($transaction['amount'] ?? 0);
            
            // Format bank account information
            if ($transaction['account_name']) {
                $transaction['has_bank_account'] = true;
                $transaction['bank_info'] = [
                    'account_name' => $transaction['account_name'],
                    'account_number' => $transaction['account_number'],
                    'bank_name' => $transaction['bank_name'],
                    'account_type' => $transaction['account_type']
                ];
            } else {
                $transaction['has_bank_account'] = false;
                $transaction['bank_info'] = null;
            }
            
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