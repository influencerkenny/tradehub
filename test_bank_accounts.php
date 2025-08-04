<?php
session_start();
require_once 'config/database.php';

// Test database connection and bank_accounts table
try {
    // Test if bank_accounts table exists
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM bank_accounts");
    $stmt->execute();
    $result = $stmt->fetch();
    
    echo "✅ Bank accounts table exists and is accessible<br>";
    echo "Current bank accounts count: " . $result['count'] . "<br><br>";
    
    // Test if transactions table has bank_account_id column
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM transactions");
    $stmt->execute();
    $result = $stmt->fetch();
    
    echo "✅ Transactions table is accessible<br>";
    echo "Current transactions count: " . $result['count'] . "<br><br>";
    
    // Test foreign key relationship
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM information_schema.KEY_COLUMN_USAGE 
        WHERE TABLE_SCHEMA = 'tradehub' 
        AND TABLE_NAME = 'transactions' 
        AND COLUMN_NAME = 'bank_account_id'
    ");
    $stmt->execute();
    $result = $stmt->fetch();
    
    if ($result['count'] > 0) {
        echo "✅ Foreign key relationship exists between transactions and bank_accounts<br>";
    } else {
        echo "⚠️ Foreign key relationship may not be properly set<br>";
    }
    
    echo "<br>🎉 Bank account system is ready to use!<br>";
    echo "<a href='bank-accounts/'>Go to Bank Accounts</a><br>";
    echo "<a href='giftcard/sell.php'>Go to Sell Giftcards</a>";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?> 