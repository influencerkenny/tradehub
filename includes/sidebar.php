<?php
// Get current page for active state
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!-- Sidebar -->
<div class="col-md-3 col-lg-2 sidebar" id="sidebar">
    <div class="sidebar-header d-flex justify-content-between align-items-center d-md-none mb-3">
        <h6 class="mb-0">Menu</h6>
        <button class="btn-close" id="closeSidebar">
            <i class="fas fa-times"></i>
        </button>
    </div>
    
    <nav class="nav flex-column">
        <a class="nav-link <?php echo ($current_page == 'index.php') ? 'active' : ''; ?>" href="../dashboard/index.php">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        
        <a class="nav-link <?php echo (strpos($current_page, 'giftcard') !== false) ? 'active' : ''; ?>" href="../giftcard/sell.php">
            <i class="fas fa-gift"></i> Sell Giftcards
        </a>
        
        <a class="nav-link <?php echo (strpos($current_page, 'crypto') !== false) ? 'active' : ''; ?>" href="../crypto/trade.php">
            <i class="fas fa-bitcoin"></i> Buy/Sell Crypto
        </a>
        
        <a class="nav-link <?php echo (strpos($current_page, 'bills') !== false) ? 'active' : ''; ?>" href="../bills/pay.php">
            <i class="fas fa-credit-card"></i> Pay Bills
        </a>
        
        <a class="nav-link <?php echo (strpos($current_page, 'loan') !== false) ? 'active' : ''; ?>" href="../loan/request.php">
            <i class="fas fa-hand-holding-usd"></i> Request Loan
        </a>
        
        <a class="nav-link <?php echo (strpos($current_page, 'bank-accounts') !== false) ? 'active' : ''; ?>" href="../bank-accounts/index.php">
            <i class="fas fa-university"></i> Bank Accounts
        </a>
        
        <?php if (is_admin()): ?>
            <hr class="my-3">
            <h6 class="px-3 text-muted">Admin Panel</h6>
            
            <a class="nav-link <?php echo (strpos($current_page, 'admin') !== false && $current_page == 'index.php') ? 'active' : ''; ?>" href="../admin/index.php">
                <i class="fas fa-chart-bar"></i> All Transactions
            </a>
            
            <a class="nav-link <?php echo (strpos($current_page, 'giftcards.php') !== false) ? 'active' : ''; ?>" href="../admin/giftcards.php">
                <i class="fas fa-gift"></i> Giftcard Trades
            </a>
            
            <a class="nav-link <?php echo (strpos($current_page, 'crypto.php') !== false) ? 'active' : ''; ?>" href="../admin/crypto.php">
                <i class="fas fa-bitcoin"></i> Crypto Orders
            </a>
            
            <a class="nav-link <?php echo (strpos($current_page, 'bills.php') !== false) ? 'active' : ''; ?>" href="../admin/bills.php">
                <i class="fas fa-credit-card"></i> Bill Payments
            </a>
            
            <a class="nav-link <?php echo (strpos($current_page, 'loans.php') !== false) ? 'active' : ''; ?>" href="../admin/loans.php">
                <i class="fas fa-hand-holding-usd"></i> Loan Requests
            </a>
        <?php endif; ?>
    </nav>
</div> 