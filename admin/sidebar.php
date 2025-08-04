<?php
// Get current page for active state
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!-- Admin Sidebar -->
<div class="col-md-3 col-lg-2 sidebar" id="sidebar">
    <div class="sidebar-header d-flex justify-content-between align-items-center d-md-none mb-3">
        <h6 class="mb-0">Admin Menu</h6>
        <button class="btn-close" id="closeSidebar">
            <i class="fas fa-times"></i>
        </button>
    </div>
    
    <nav class="nav flex-column">
        <!-- Dashboard -->
        <a class="nav-link <?php echo ($current_page == 'index.php') ? 'active' : ''; ?>" href="index.php">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        
        <!-- Transaction Management -->
        <hr class="my-3">
        <h6 class="px-3 text-muted">Transaction Management</h6>
        
        <a class="nav-link <?php echo (strpos($current_page, 'giftcards.php') !== false) ? 'active' : ''; ?>" href="giftcards.php">
            <i class="fas fa-gift"></i> Giftcard Trades
        </a>
        
        <a class="nav-link <?php echo (strpos($current_page, 'crypto.php') !== false) ? 'active' : ''; ?>" href="crypto.php">
            <i class="fas fa-bitcoin"></i> Crypto Orders
        </a>
        
        <a class="nav-link <?php echo (strpos($current_page, 'bills.php') !== false) ? 'active' : ''; ?>" href="bills.php">
            <i class="fas fa-credit-card"></i> Bill Payments
        </a>
        
        <a class="nav-link <?php echo (strpos($current_page, 'loans.php') !== false) ? 'active' : ''; ?>" href="loans.php">
            <i class="fas fa-hand-holding-usd"></i> Loan Requests
        </a>
        
        <a class="nav-link <?php echo (strpos($current_page, 'all_transactions.php') !== false) ? 'active' : ''; ?>" href="all_transactions.php">
            <i class="fas fa-list"></i> All Transactions
        </a>
        
        <!-- User Management -->
        <hr class="my-3">
        <h6 class="px-3 text-muted">User Management</h6>
        
        <a class="nav-link <?php echo (strpos($current_page, 'users.php') !== false) ? 'active' : ''; ?>" href="users.php">
            <i class="fas fa-users"></i> Manage Users
        </a>
        
        <a class="nav-link <?php echo (strpos($current_page, 'bank_accounts.php') !== false) ? 'active' : ''; ?>" href="bank_accounts.php">
            <i class="fas fa-university"></i> Bank Accounts
        </a>
        
        <!-- System Management -->
        <hr class="my-3">
        <h6 class="px-3 text-muted">System Management</h6>
        
        <a class="nav-link <?php echo (strpos($current_page, 'giftcard_types.php') !== false) ? 'active' : ''; ?>" href="giftcard_types.php">
            <i class="fas fa-gift"></i> Giftcard Types
        </a>
        
        <a class="nav-link <?php echo (strpos($current_page, 'settings.php') !== false) ? 'active' : ''; ?>" href="settings.php">
            <i class="fas fa-cog"></i> System Settings
        </a>
        
        <a class="nav-link <?php echo (strpos($current_page, 'reports.php') !== false) ? 'active' : ''; ?>" href="reports.php">
            <i class="fas fa-chart-bar"></i> Reports & Analytics
        </a>
        
        <!-- Admin Tools -->
        <hr class="my-3">
        <h6 class="px-3 text-muted">Admin Tools</h6>
        
        <a class="nav-link <?php echo (strpos($current_page, 'logs.php') !== false) ? 'active' : ''; ?>" href="logs.php">
            <i class="fas fa-file-alt"></i> System Logs
        </a>
        
        <a class="nav-link <?php echo (strpos($current_page, 'backup.php') !== false) ? 'active' : ''; ?>" href="backup.php">
            <i class="fas fa-database"></i> Database Backup
        </a>
        
        <!-- User Account -->
        <hr class="my-3">
        <h6 class="px-3 text-muted">Account</h6>
        
        <a class="nav-link <?php echo (strpos($current_page, 'profile.php') !== false) ? 'active' : ''; ?>" href="profile.php">
            <i class="fas fa-user"></i> Admin Profile
        </a>
        
        <a class="nav-link" href="../auth/logout.php">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </nav>
</div> 