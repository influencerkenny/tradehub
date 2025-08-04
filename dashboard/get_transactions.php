<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if (!is_logged_in()) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Get recent transactions
$stmt = $pdo->prepare("
    SELECT t.*, u.name as user_name 
    FROM transactions t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.user_id = ? 
    ORDER BY t.created_at DESC 
    LIMIT 5
");
$stmt->execute([$user_id]);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count transactions by type
$stmt = $pdo->prepare("SELECT type, COUNT(*) as count FROM transactions WHERE user_id = ? GROUP BY type");
$stmt->execute([$user_id]);
$transaction_counts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Check for newly approved transactions (transactions that were pending and are now success)
$stmt = $pdo->prepare("
    SELECT t.* 
    FROM transactions t 
    WHERE t.user_id = ? AND t.status = 'success' AND t.created_at > DATE_SUB(NOW(), INTERVAL 1 MINUTE)
    ORDER BY t.created_at DESC
");
$stmt->execute([$user_id]);
$newly_approved = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Prepare response
$response = [
    'success' => true,
    'transactions' => $transactions,
    'statistics' => $transaction_counts,
    'newlyApproved' => $newly_approved
];

header('Content-Type: application/json');
echo json_encode($response);
?> 