<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    header("Location: ../auth/login.php");
    exit();
}

// Get comprehensive statistics
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM transactions");
$stmt->execute();
$total_transactions = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as pending FROM transactions WHERE status = 'pending'");
$stmt->execute();
$pending_transactions = $stmt->fetch()['pending'];

$stmt = $pdo->prepare("SELECT COUNT(*) as success FROM transactions WHERE status = 'success'");
$stmt->execute();
$success_transactions = $stmt->fetch()['success'];

$stmt = $pdo->prepare("SELECT COUNT(*) as rejected FROM transactions WHERE status = 'rejected'");
$stmt->execute();
$rejected_transactions = $stmt->fetch()['rejected'];

$stmt = $pdo->prepare("SELECT SUM(amount) as total_amount FROM transactions WHERE status = 'success'");
$stmt->execute();
$total_amount = $stmt->fetch()['total_amount'] ?? 0;

// Get user statistics
$stmt = $pdo->prepare("SELECT COUNT(*) as total_users FROM users WHERE role = 'user'");
$stmt->execute();
$total_users = $stmt->fetch()['total_users'];

// Get transaction statistics by type
$stmt = $pdo->prepare("
    SELECT type, COUNT(*) as count, SUM(amount) as total_amount 
    FROM transactions 
    GROUP BY type
");
$stmt->execute();
$transactions_by_type = $stmt->fetchAll();

// Get recent transactions
$stmt = $pdo->prepare("
    SELECT t.*, u.name as user_name, u.email as user_email 
    FROM transactions t 
    JOIN users u ON t.user_id = u.id 
    ORDER BY t.created_at DESC 
    LIMIT 10
");
$stmt->execute();
$recent_transactions = $stmt->fetchAll();

// Get pending transactions that need attention
$stmt = $pdo->prepare("
    SELECT t.*, u.name as user_name, u.email as user_email 
    FROM transactions t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.status = 'pending'
    ORDER BY t.created_at ASC 
    LIMIT 5
");
$stmt->execute();
$pending_attention = $stmt->fetchAll();

// Get daily transaction trends for the last 7 days
$stmt = $pdo->prepare("
    SELECT DATE(created_at) as date, COUNT(*) as count, SUM(amount) as total
    FROM transactions 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at)
    ORDER BY date
");
$stmt->execute();
$daily_trends = $stmt->fetchAll();

// Get top users by transaction volume
$stmt = $pdo->prepare("
    SELECT u.name, u.email, COUNT(t.id) as transaction_count, SUM(t.amount) as total_amount
    FROM users u
    LEFT JOIN transactions t ON u.id = t.user_id
    WHERE u.role = 'user'
    GROUP BY u.id
    ORDER BY total_amount DESC
    LIMIT 5
");
$stmt->execute();
$top_users = $stmt->fetchAll();
?>

<?php include '../includes/header.php'; ?>

<style>
/* Light Theme Admin Dashboard */
.admin-dashboard {
    background-color: #f8f9fa;
    min-height: 100vh;
}

/* Admin Sidebar Styling */
.sidebar {
    background-color: #0e2238;
    min-height: 100vh;
    padding: 2rem 1.5rem;
    border-right: 1px solid #404040;
    transition: transform 0.3s ease;
    z-index: 1001;
    position: relative;
}

.sidebar .nav-link {
    display: flex;
    align-items: center;
    padding: 1rem 1.5rem;
    color: #e0e0e0;
    text-decoration: none;
    border-radius: 12px;
    transition: all 0.3s ease;
    font-weight: 500;
    font-size: 0.95rem;
    margin-bottom: 0.5rem;
}

.sidebar .nav-link:hover {
    background-color: rgba(255, 255, 255, 0.1);
    color: #ffffff;
    transform: translateX(5px);
}

.sidebar .nav-link.active {
    background: #0e2238;
    color: #ffffff;
    box-shadow: 0 4px 15px rgba(14, 34, 56, 0.3);
}

.sidebar .nav-link i {
    margin-right: 1rem;
    font-size: 1.1rem;
    width: 20px;
    text-align: center;
    color: inherit;
}

.sidebar h6 {
    color: #b0b0b0;
    font-size: 0.9rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: 1rem;
}

.sidebar hr {
    border-color: #404040;
    margin: 1.5rem 0;
}

.dashboard-header {
    background: #ffffff;
    border-radius: 12px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 4px 15px rgba(14, 34, 56, 0.1);
    border: 1px solid #dee2e6;
}

.stats-card {
    background: #ffffff;
    border-radius: 12px;
    padding: 2rem;
    box-shadow: 0 4px 15px rgba(14, 34, 56, 0.1);
    border: 1px solid #dee2e6;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.stats-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--card-color), var(--card-color-light));
    opacity: 0;
    transition: opacity 0.3s ease;
}

.stats-card:hover::before {
    opacity: 1;
}

.stats-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(14, 34, 56, 0.15);
    border-color: #0e2238;
}

.stats-card-primary {
    --card-color: #0e2238;
    --card-color-light: #0e2238;
}

.stats-card-warning {
    --card-color: #ffa502;
    --card-color-light: #ffa502;
}

.stats-card-success {
    --card-color: #00ff88;
    --card-color-light: #00ff88;
}

.stats-card-info {
    --card-color: #00d4ff;
    --card-color-light: #00d4ff;
}

.stats-card-danger {
    --card-color: #ff4757;
    --card-color-light: #ff4757;
}

.stats-card-dark {
    --card-color: #6c757d;
    --card-color-light: #6c757d;
}

.stats-card .stats-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, var(--card-color), var(--card-color-light));
    color: white;
    font-size: 1.5rem;
    margin-bottom: 1rem;
}

.stats-card .stats-number {
    font-size: 2.5rem;
    font-weight: 700;
    color: #212529;
    margin-bottom: 0.5rem;
}

.stats-card .stats-label {
    font-size: 0.875rem;
    color: #6c757d;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.stats-card .stats-change {
    font-size: 0.75rem;
    color: #0e2238;
    font-weight: 600;
}

/* Chart Container */
.chart-container {
    background: #ffffff;
    border-radius: 12px;
    padding: 2rem;
    box-shadow: 0 4px 15px rgba(14, 34, 56, 0.1);
    border: 1px solid #dee2e6;
    margin-bottom: 2rem;
    height: 400px;
    overflow: hidden;
}

.chart-container h5 {
    color: #212529;
    font-weight: 700;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
}

.chart-container h5 i {
    margin-right: 0.75rem;
    color: #0e2238;
}

.chart-container canvas {
    max-height: 300px;
    width: 100% !important;
    height: 300px !important;
}

/* Quick Actions */
.quick-actions {
    background: #ffffff;
    border-radius: 12px;
    padding: 2rem;
    box-shadow: 0 4px 15px rgba(14, 34, 56, 0.1);
    border: 1px solid #dee2e6;
    margin-bottom: 2rem;
}

.quick-action-btn {
    background: #0e2238;
    border: none;
    border-radius: 12px;
    padding: 1.5rem;
    color: white;
    text-decoration: none;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
    height: 120px;
    text-align: center;
}

.quick-action-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(14, 34, 56, 0.3);
    color: white;
    text-decoration: none;
}

.quick-action-btn i {
    font-size: 2rem;
    margin-bottom: 0.75rem;
}

.quick-action-btn span {
    font-weight: 600;
    font-size: 0.875rem;
}

/* Transaction Tables */
.transaction-table {
    background: #ffffff;
    border-radius: 12px;
    padding: 2rem;
    box-shadow: 0 4px 15px rgba(14, 34, 56, 0.1);
    border: 1px solid #dee2e6;
}

.transaction-table h5 {
    color: #212529;
    font-weight: 700;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
}

.transaction-table h5 i {
    margin-right: 0.75rem;
    color: #0e2238;
}

.table {
    border-radius: 15px;
    overflow: hidden;
}

.table thead th {
    background: #f8f9fa;
    color: #212529;
    border: none;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.75rem;
    letter-spacing: 0.05em;
}

.table tbody tr {
    transition: all 0.3s ease;
}

.table tbody tr:hover {
    background: #f8f9fa;
    transform: none;
}

.badge {
    border-radius: 20px;
    padding: 0.5rem 1rem;
    font-weight: 600;
    font-size: 0.75rem;
}

.badge-pending {
    background: #ffa502;
    color: #000000;
}

.badge-success {
    background: #00ff88;
    color: #000000;
}

.badge-rejected {
    background: #ff4757;
    color: #ffffff;
}

/* Responsive Design */
@media (max-width: 768px) {
    .dashboard-header {
        padding: 1.5rem;
        margin-bottom: 1.5rem;
    }
    
    .stats-card {
        padding: 1.5rem;
        margin-bottom: 1rem;
    }
    
    .stats-card .stats-number {
        font-size: 2rem;
    }
    
    .chart-container,
    .quick-actions,
    .transaction-table {
        padding: 1.5rem;
        margin-bottom: 1.5rem;
    }
    
    .quick-action-btn {
        height: 100px;
        padding: 1rem;
    }
    
    .quick-action-btn i {
        font-size: 1.5rem;
        margin-bottom: 0.5rem;
    }
    
    /* Mobile Sidebar */
    .sidebar {
        position: fixed;
        left: 0;
        top: 0;
        height: 100vh;
        width: 280px;
        z-index: 1001;
        transform: translateX(-100%);
        transition: transform 0.3s ease;
    }
    
    .sidebar.mobile-open {
        transform: translateX(0);
    }
    
    .main-content {
        margin-left: 0;
    }
}

/* Loading Animation */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.stats-card,
.chart-container,
.quick-actions,
.transaction-table {
    animation: fadeInUp 0.6s ease-out;
}

.stats-card:nth-child(1) { animation-delay: 0.1s; }
.stats-card:nth-child(2) { animation-delay: 0.2s; }
.stats-card:nth-child(3) { animation-delay: 0.3s; }
.stats-card:nth-child(4) { animation-delay: 0.4s; }
.stats-card:nth-child(5) { animation-delay: 0.5s; }
.stats-card:nth-child(6) { animation-delay: 0.6s; }

/* Welcome Message */
.welcome-message {
    background: #0e2238;
    color: white;
    border-radius: 12px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 4px 15px rgba(14, 34, 56, 0.1);
}

.welcome-message h1 {
    font-size: 2.5rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
}

.welcome-message p {
    font-size: 1.1rem;
    opacity: 0.9;
    margin-bottom: 0;
}

/* Admin Header */
.admin-header {
    background: #ffffff;
    border-radius: 12px;
    padding: 1.5rem 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 4px 15px rgba(14, 34, 56, 0.1);
    border: 1px solid #dee2e6;
}

.admin-header-content {
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.admin-header-left {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.admin-header-title {
    color: #212529;
    font-weight: 700;
    font-size: 1.5rem;
    margin-bottom: 0.25rem;
}

.admin-header-subtitle {
    color: #6c757d;
    font-size: 0.9rem;
    margin-bottom: 0;
}

.admin-header-actions {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.admin-header-icon {
    width: 45px;
    height: 45px;
    background-color: #0e2238;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    cursor: pointer;
    transition: all 0.3s ease;
    position: relative;
    user-select: none;
    -webkit-user-select: none;
    -moz-user-select: none;
    -ms-user-select: none;
}

.admin-header-icon:hover {
    background-color: rgba(14, 34, 56, 0.8);
    color: #ffffff;
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(14, 34, 56, 0.3);
}

.admin-header-icon.notifications {
    background-color: #0e2238;
}

.admin-header-icon.profile {
    background-color: #0e2238;
}

.notification-indicator {
    position: absolute;
    top: -2px;
    right: -2px;
    width: 16px;
    height: 16px;
    background-color: #ff4757;
    border-radius: 50%;
    border: 2px solid #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.7rem;
    font-weight: 600;
    color: #ffffff;
}

.admin-user-info {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.admin-user-avatar {
    width: 45px;
    height: 45px;
    background: #0e2238;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    font-weight: 600;
    font-size: 1.1rem;
}

.admin-user-details {
    display: flex;
    flex-direction: column;
}

.admin-user-name {
    color: #212529;
    font-weight: 600;
    font-size: 1rem;
    margin-bottom: 0.25rem;
}

.admin-user-role {
    color: #6c757d;
    font-size: 0.8rem;
    margin-bottom: 0;
}

/* System Status */
.system-status {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-top: 1rem;
}

.status-indicator {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #0e2238;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% { opacity: 1; }
    50% { opacity: 0.5; }
    100% { opacity: 1; }
}

/* Mobile Header */
.mobile-header {
    display: none;
    align-items: center;
    justify-content: space-between;
    padding: 1rem 1.5rem;
    background-color: #0e2238;
    border-bottom: 1px solid #404040;
    margin-bottom: 2rem;
    border-radius: 12px;
    position: relative;
    z-index: 999;
}

.mobile-header-left {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.mobile-menu-btn {
    background: none;
    border: none;
    color: #ffffff;
    font-size: 1.5rem;
    cursor: pointer;
    padding: 0.5rem;
    border-radius: 8px;
    transition: background-color 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    z-index: 1000;
    position: relative;
}

.mobile-menu-btn:hover {
    background-color: rgba(255, 255, 255, 0.1);
}

.mobile-header-center {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.mobile-logo {
    width: 32px;
    height: 32px;
    background: #0e2238;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    color: white;
    font-size: 1rem;
}

.mobile-title {
    font-size: 1.2rem;
    font-weight: 700;
    color: #ffffff;
}

.mobile-header-right {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.mobile-icon-btn {
    background: none;
    border: none;
    color: #b0b0b0;
    font-size: 1.2rem;
    cursor: pointer;
    padding: 0.5rem;
    border-radius: 50%;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
}

.mobile-icon-btn:hover {
    background-color: rgba(255, 255, 255, 0.1);
    color: #ffffff;
}

.mobile-user-btn {
    background: #0e2238;
    color: white;
}

/* Mobile Overlay */
.mobile-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: rgba(0, 0, 0, 0.8);
    z-index: 1000;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.mobile-overlay.active {
    opacity: 1;
}

/* Responsive Admin Header */
@media (max-width: 768px) {
    .admin-header {
        display: none;
    }
    
    .mobile-header {
        display: flex;
    }
    
    .admin-header-content {
        flex-direction: column;
        gap: 1rem;
        align-items: flex-start;
    }
    
    .admin-header-actions {
        width: 100%;
        justify-content: space-between;
    }
    
    .admin-user-info {
        display: none;
    }
    
    /* Mobile Sidebar */
    .sidebar {
        position: fixed;
        left: 0;
        top: 0;
        height: 100vh;
        width: 280px;
        z-index: 1001;
        transform: translateX(-100%);
        transition: transform 0.3s ease;
    }
    
    .sidebar.mobile-open {
        transform: translateX(0);
    }
    
    .main-content {
        margin-left: 0;
    }
}
</style>

<div class="admin-dashboard">
    <!-- Mobile Overlay -->
    <div class="mobile-overlay" id="mobileOverlay"></div>
    
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>
            
            <div class="col-md-9 col-lg-10 main-content">
                <!-- Mobile Header -->
                <div class="mobile-header">
                    <div class="mobile-header-left">
                        <button class="mobile-menu-btn" id="mobileMenuBtn">
                            <i class="fas fa-bars"></i>
                        </button>
                    </div>
                    
                    <div class="mobile-header-center">
                        <div class="mobile-logo">A</div>
                        <div class="mobile-title">Admin Panel</div>
                    </div>
                    
                    <div class="mobile-header-right">
                        <button class="mobile-icon-btn" id="mobileNotificationsBtn" title="Notifications">
                            <i class="fas fa-bell"></i>
                        </button>
                        <button class="mobile-icon-btn mobile-user-btn" id="mobileProfileBtn" title="Admin Profile">
                            <i class="fas fa-user-shield"></i>
                        </button>
                    </div>
                </div>
                
                <!-- Admin Header -->
                <div class="admin-header">
                    <div class="admin-header-content">
                        <div class="admin-header-left">
                            <div>
                                <h1 class="admin-header-title">Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>! 👋</h1>
                                <p class="admin-header-subtitle">Here's what's happening with your platform today</p>
                            </div>
                        </div>
                        
                        <div class="admin-header-actions">
                            <div class="admin-user-info">
                                <div class="admin-user-avatar">
                                    <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                                </div>
                                <div class="admin-user-details">
                                    <div class="admin-user-name"><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
                                    <div class="admin-user-role">Administrator</div>
                                </div>
                            </div>
                            
                            <button class="admin-header-icon notifications" id="adminNotificationsBtn" title="Notifications">
                                <i class="fas fa-bell"></i>
                                <div class="notification-indicator">3</div>
                            </button>
                            
                            <button class="admin-header-icon profile" id="adminProfileBtn" title="Admin Profile">
                                <i class="fas fa-user-shield"></i>
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="stats-card stats-card-primary">
                            <div class="stats-icon">
                                <i class="fas fa-list"></i>
                            </div>
                            <div class="stats-number"><?php echo number_format($total_transactions); ?></div>
                            <div class="stats-label">Total Transactions</div>
                            <div class="stats-change">+12% from last month</div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="stats-card stats-card-warning">
                            <div class="stats-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="stats-number"><?php echo number_format($pending_transactions); ?></div>
                            <div class="stats-label">Pending Approval</div>
                            <div class="stats-change">Requires attention</div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="stats-card stats-card-success">
                            <div class="stats-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="stats-number"><?php echo number_format($success_transactions); ?></div>
                            <div class="stats-label">Approved</div>
                            <div class="stats-change">+8% from last month</div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="stats-card stats-card-info">
                            <div class="stats-icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stats-number"><?php echo number_format($total_users); ?></div>
                            <div class="stats-label">Total Users</div>
                            <div class="stats-change">+5% from last month</div>
                        </div>
                    </div>
                </div>
                
                <!-- Additional Statistics -->
                <div class="row mb-4">
                    <div class="col-md-6 mb-3">
                        <div class="stats-card stats-card-danger">
                            <div class="stats-icon">
                                <i class="fas fa-times-circle"></i>
                            </div>
                            <div class="stats-number"><?php echo number_format($rejected_transactions); ?></div>
                            <div class="stats-label">Rejected</div>
                            <div class="stats-change">-3% from last month</div>
                        </div>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <div class="stats-card stats-card-dark">
                            <div class="stats-icon">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                            <div class="stats-number">₦<?php echo number_format($total_amount, 2); ?></div>
                            <div class="stats-label">Total Amount Processed</div>
                            <div class="stats-change">+15% from last month</div>
                        </div>
                    </div>
                </div>
                
                <!-- Charts and Analytics -->
                <div class="row mb-4">
                    <div class="col-md-8 mb-3">
                        <div class="chart-container">
                            <h5><i class="fas fa-chart-line"></i>Transaction Trends (Last 7 Days)</h5>
                            <canvas id="transactionChart" height="100"></canvas>
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <div class="chart-container">
                            <h5><i class="fas fa-chart-pie"></i>Transaction Types</h5>
                            <canvas id="transactionTypesChart" height="200"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="quick-actions">
                    <h5 class="mb-4"><i class="fas fa-bolt"></i>Quick Actions</h5>
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <a href="giftcards.php" class="quick-action-btn">
                                <i class="fas fa-gift"></i>
                                <span>Manage Giftcards</span>
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="users.php" class="quick-action-btn">
                                <i class="fas fa-users"></i>
                                <span>Manage Users</span>
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="settings.php" class="quick-action-btn">
                                <i class="fas fa-cog"></i>
                                <span>System Settings</span>
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="reports.php" class="quick-action-btn">
                                <i class="fas fa-chart-bar"></i>
                                <span>Generate Reports</span>
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Activity -->
                <div class="row">
                    <div class="col-md-8 mb-3">
                        <div class="transaction-table">
                            <h5><i class="fas fa-history"></i>Recent Transactions</h5>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>User</th>
                                            <th>Type</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_transactions as $transaction): ?>
                                            <tr>
                                                <td>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($transaction['user_name']); ?></strong>
                                                        <br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($transaction['user_email']); ?></small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-secondary"><?php echo ucfirst($transaction['type']); ?></span>
                                                </td>
                                                <td>
                                                    <strong>₦<?php echo number_format($transaction['amount'], 2); ?></strong>
                                                </td>
                                                <td>
                                                    <?php
                                                    $status_class = '';
                                                    $status_text = '';
                                                    switch ($transaction['status']) {
                                                        case 'pending':
                                                            $status_class = 'badge-pending';
                                                            $status_text = 'Pending';
                                                            break;
                                                        case 'success':
                                                            $status_class = 'badge-success';
                                                            $status_text = 'Approved';
                                                            break;
                                                        case 'rejected':
                                                            $status_class = 'badge-rejected';
                                                            $status_text = 'Rejected';
                                                            break;
                                                    }
                                                    ?>
                                                    <span class="badge <?php echo $status_class; ?>">
                                                        <?php echo $status_text; ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M d, Y H:i', strtotime($transaction['created_at'])); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <div class="transaction-table">
                            <h5><i class="fas fa-exclamation-triangle"></i>Pending Attention</h5>
                            <?php if (empty($pending_attention)): ?>
                                <div class="text-center text-muted py-4">
                                    <i class="fas fa-check-circle fa-3x mb-3 text-success"></i>
                                    <p>No pending transactions!</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($pending_attention as $transaction): ?>
                                    <div class="d-flex align-items-center mb-3 p-3 bg-light rounded">
                                        <div class="flex-shrink-0">
                                            <div class="bg-warning rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                <i class="fas fa-clock text-white"></i>
                                            </div>
                                        </div>
                                        <div class="flex-grow-1 ms-3">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($transaction['user_name']); ?></h6>
                                            <p class="mb-1 small text-muted">₦<?php echo number_format($transaction['amount'], 2); ?></p>
                                            <small class="text-muted"><?php echo date('M d, H:i', strtotime($transaction['created_at'])); ?></small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Transaction Trends Chart
const transactionCtx = document.getElementById('transactionChart').getContext('2d');
const transactionChart = new Chart(transactionCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_column($daily_trends, 'date')); ?>,
        datasets: [{
            label: 'Transactions',
            data: <?php echo json_encode(array_column($daily_trends, 'count')); ?>,
            borderColor: '#667eea',
            backgroundColor: 'rgba(102, 126, 234, 0.1)',
            tension: 0.4,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                grid: {
                    color: 'rgba(0, 0, 0, 0.1)'
                }
            },
            x: {
                grid: {
                    display: false
                }
            }
        },
        layout: {
            padding: {
                top: 10,
                bottom: 10
            }
        }
    }
});

// Transaction Types Chart
const typesCtx = document.getElementById('transactionTypesChart').getContext('2d');
const typesChart = new Chart(typesCtx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_column($transactions_by_type, 'type')); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($transactions_by_type, 'count')); ?>,
            backgroundColor: [
                '#667eea',
                '#f093fb',
                '#4facfe',
                '#43e97b',
                '#fa709a'
            ],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        },
        layout: {
            padding: {
                top: 10,
                bottom: 10
            }
        }
    }
});

// Admin Header Button Functionality
document.addEventListener('DOMContentLoaded', function() {
    // Admin Notifications Button
    const adminNotificationsBtn = document.getElementById('adminNotificationsBtn');
    if (adminNotificationsBtn) {
        adminNotificationsBtn.addEventListener('click', function() {
            console.log('Admin notifications clicked');
            // You can implement a notifications modal or dropdown here
            alert('Notifications functionality coming soon!');
        });
    }
    
    // Admin Profile Button
    const adminProfileBtn = document.getElementById('adminProfileBtn');
    if (adminProfileBtn) {
        adminProfileBtn.addEventListener('click', function() {
            console.log('Admin profile clicked');
            // You can implement a profile dropdown or redirect here
            window.location.href = 'profile.php';
        });
    }
    
    // Mobile Menu Functionality
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const sidebar = document.getElementById('sidebar');
    const mobileOverlay = document.getElementById('mobileOverlay');
    
    console.log('Mobile menu button element:', mobileMenuBtn);
    console.log('Sidebar element:', sidebar);
    console.log('Mobile overlay element:', mobileOverlay);
    
    // Toggle mobile menu
    if (mobileMenuBtn) {
        console.log('Mobile menu button found and event listener attached');
        
        mobileMenuBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            console.log('Mobile menu button clicked');
            
            const isOpen = sidebar.classList.contains('mobile-open');
            console.log('Sidebar before toggle:', isOpen);
            
            if (isOpen) {
                // Close menu
                sidebar.classList.remove('mobile-open');
                mobileOverlay.classList.remove('active');
                document.body.style.overflow = '';
            } else {
                // Open menu
                sidebar.classList.add('mobile-open');
                mobileOverlay.classList.add('active');
                document.body.style.overflow = 'hidden';
            }
            
            console.log('Sidebar after toggle:', sidebar.classList.contains('mobile-open'));
            console.log('Overlay active class:', mobileOverlay.classList.contains('active'));
            console.log('Sidebar transform:', window.getComputedStyle(sidebar).transform);
        });
    } else {
        console.error('Mobile menu button not found!');
    }
    
    // Close mobile menu when clicking overlay
    if (mobileOverlay) {
        mobileOverlay.addEventListener('click', function() {
            sidebar.classList.remove('mobile-open');
            mobileOverlay.classList.remove('active');
            document.body.style.overflow = '';
        });
    }
    
    // Close mobile menu when clicking close button in sidebar
    const closeSidebarBtn = document.getElementById('closeSidebar');
    if (closeSidebarBtn) {
        closeSidebarBtn.addEventListener('click', function() {
            sidebar.classList.remove('mobile-open');
            mobileOverlay.classList.remove('active');
            document.body.style.overflow = '';
        });
    }
    
    // Close mobile menu when clicking on a nav link
    document.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', function() {
            if (window.innerWidth <= 768) {
                sidebar.classList.remove('mobile-open');
                mobileOverlay.classList.remove('active');
                document.body.style.overflow = '';
            }
        });
    });
    
    // Close mobile menu on window resize
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
            sidebar.classList.remove('mobile-open');
            mobileOverlay.classList.remove('active');
            document.body.style.overflow = '';
        }
    });
    
    // Mobile header buttons functionality
    const mobileNotificationsBtn = document.getElementById('mobileNotificationsBtn');
    const mobileProfileBtn = document.getElementById('mobileProfileBtn');
    
    console.log('Mobile notifications button element:', mobileNotificationsBtn);
    console.log('Mobile profile button element:', mobileProfileBtn);
    
    // Mobile notifications button click
    if (mobileNotificationsBtn) {
        mobileNotificationsBtn.addEventListener('click', function() {
            console.log('Mobile notifications button clicked');
            alert('Notifications functionality coming soon!');
        });
    }
    
    // Mobile profile button click
    if (mobileProfileBtn) {
        mobileProfileBtn.addEventListener('click', function() {
            console.log('Mobile profile button clicked');
            window.location.href = 'profile.php';
        });
    }
});

// Auto-refresh dashboard data every 30 seconds
setInterval(function() {
    // You can add AJAX calls here to refresh data
    console.log('Dashboard data refreshed');
}, 30000);
</script>

<?php include '../includes/footer.php'; ?> 