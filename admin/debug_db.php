<?php
session_start();
require_once '../config/database.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Database Debug Information</h2>";

try {
    // Test database connection
    echo "<p>✅ Database connection: OK</p>";
    
    // Check if transactions table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'transactions'");
    $table_exists = $stmt->rowCount() > 0;
    echo "<p>" . ($table_exists ? "✅" : "❌") . " Transactions table exists: " . ($table_exists ? 'YES' : 'NO') . "</p>";
    
    if ($table_exists) {
        // Check table structure
        $stmt = $pdo->query("DESCRIBE transactions");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<h3>Transactions table structure:</h3>";
        echo "<ul>";
        foreach ($columns as $column) {
            echo "<li>{$column['Field']} - {$column['Type']}</li>";
        }
        echo "</ul>";
        
        // Check if there are any giftcard transactions
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM transactions WHERE type = 'giftcard'");
        $stmt->execute();
        $count = $stmt->fetch()['count'];
        echo "<p>📊 Total giftcard transactions: $count</p>";
        
        if ($count > 0) {
            // Get a sample transaction
            $stmt = $pdo->prepare("
                SELECT t.*, u.name as user_name, u.email as user_email
                FROM transactions t 
                JOIN users u ON t.user_id = u.id 
                WHERE t.type = 'giftcard'
                LIMIT 1
            ");
            $stmt->execute();
            $sample = $stmt->fetch(PDO::FETCH_ASSOC);
            
            echo "<h3>Sample transaction:</h3>";
            echo "<pre>";
            print_r($sample);
            echo "</pre>";
            
            // Test the get_transaction_alt.php functionality
            if (isset($sample['id'])) {
                echo "<h3>Testing get_transaction_alt.php:</h3>";
                $transaction_id = $sample['id'];
                
                // Simulate the query from get_transaction_alt.php
                $stmt = $pdo->prepare("
                    SELECT t.*, u.name as user_name, u.email as user_email, u.phone as user_phone
                    FROM transactions t 
                    JOIN users u ON t.user_id = u.id 
                    WHERE t.id = ? AND t.type = 'giftcard'
                ");
                $stmt->execute([$transaction_id]);
                $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($transaction) {
                    echo "<p>✅ Transaction found with ID: {$transaction['id']}</p>";
                    
                    // Parse the details JSON manually
                    $details = json_decode($transaction['details'], true);
                    echo "<p>JSON details: " . ($details ? "✅ Valid JSON" : "❌ Invalid JSON") . "</p>";
                    
                    if ($details) {
                        echo "<h4>Parsed details:</h4>";
                        echo "<pre>";
                        print_r($details);
                        echo "</pre>";
                    }
                } else {
                    echo "<p>❌ Transaction not found</p>";
                }
            }
        }
    }
    
    // Check if users table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    $users_table_exists = $stmt->rowCount() > 0;
    echo "<p>" . ($users_table_exists ? "✅" : "❌") . " Users table exists: " . ($users_table_exists ? 'YES' : 'NO') . "</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?> 