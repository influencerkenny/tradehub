<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if (!is_logged_in()) {
    header("Location: ../auth/login.php");
    exit();
}

// Get user statistics
$user_id = $_SESSION['user_id'];

// Count transactions by type
$stmt = $pdo->prepare("SELECT type, COUNT(*) as count FROM transactions WHERE user_id = ? GROUP BY type");
$stmt->execute([$user_id]);
$transaction_counts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Get recent transactions
$stmt = $pdo->prepare("
    SELECT t.*, u.name as user_name 
    FROM transactions t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.user_id = ? 
    ORDER BY t.created_at DESC 
    LIMIT 10
");
$stmt->execute([$user_id]);
$recent_transactions = $stmt->fetchAll();

// Get total amount processed
$stmt = $pdo->prepare("SELECT SUM(amount) as total_amount FROM transactions WHERE user_id = ? AND status = 'success'");
$stmt->execute([$user_id]);
$total_amount = $stmt->fetch()['total_amount'] ?? 0;

// Get pending transactions count
$stmt = $pdo->prepare("SELECT COUNT(*) as pending_count FROM transactions WHERE user_id = ? AND status = 'pending'");
$stmt->execute([$user_id]);
$pending_count = $stmt->fetch()['pending_count'];

// Get transaction statistics for charts
$stmt = $pdo->prepare("
    SELECT DATE(created_at) as date, COUNT(*) as count, SUM(amount) as total
    FROM transactions 
    WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at)
    ORDER BY date
");
$stmt->execute([$user_id]);
$weekly_stats = $stmt->fetchAll();

// Get transaction types distribution
$stmt = $pdo->prepare("
    SELECT type, COUNT(*) as count, SUM(amount) as total
    FROM transactions 
    WHERE user_id = ?
    GROUP BY type
");
$stmt->execute([$user_id]);
$type_distribution = $stmt->fetchAll();

// Get bank accounts count
$stmt = $pdo->prepare("SELECT COUNT(*) as bank_count FROM bank_accounts WHERE user_id = ?");
$stmt->execute([$user_id]);
$bank_count = $stmt->fetch()['bank_count'];
?>

<?php include '../includes/header.php'; ?>

<style>
/* Light Theme Trading Dashboard */
body {
    background-color: #f8f9fa;
    color: #212529;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

.dark-dashboard {
    background-color: #f8f9fa;
    min-height: 100vh;
    display: flex;
}

/* Sidebar Styling */
.sidebar {
    background-color: #0e2238;
    width: 280px;
    min-height: 100vh;
    padding: 2rem 1.5rem;
    border-right: 1px solid #404040;
    transition: transform 0.3s ease;
    z-index: 1001;
    position: relative;
}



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

.sidebar-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 2rem;
    padding-bottom: 1.5rem;
    border-bottom: 1px solid #404040;
}

.sidebar-close-btn {
    background: none;
    border: none;
    color: #ffffff;
    font-size: 1.2rem;
    cursor: pointer;
    padding: 0.5rem;
    border-radius: 50%;
    transition: all 0.3s ease;
    display: none;
}

.sidebar-close-btn:hover {
    background-color: rgba(255, 255, 255, 0.1);
    color: #ffffff;
}

.brand-section {
    display: flex;
    align-items: center;
    margin-bottom: 0;
    padding-bottom: 0;
    border-bottom: none;
}

.brand-logo {
    width: 40px;
    height: 40px;
    background: #0e2238;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 1rem;
    font-weight: bold;
    color: white;
    font-size: 1.2rem;
}

.brand-name {
    font-size: 1.5rem;
    font-weight: 700;
    color: #ffffff;
}

.nav-menu {
    list-style: none;
    padding: 0;
    margin: 0;
}

.nav-item {
    margin-bottom: 0.5rem;
}

.nav-link {
    display: flex;
    align-items: center;
    padding: 1rem 1.5rem;
    color: #e0e0e0;
    text-decoration: none;
    border-radius: 12px;
    transition: all 0.3s ease;
    font-weight: 500;
    font-size: 0.95rem;
}

.nav-link:hover {
    background-color: rgba(255, 255, 255, 0.1);
    color: #ffffff;
    transform: translateX(5px);
}

.nav-link.active {
    background: #0e2238;
    color: #ffffff;
    box-shadow: 0 4px 15px rgba(14, 34, 56, 0.3);
}

.nav-icon {
    margin-right: 1rem;
    font-size: 1.1rem;
    width: 20px;
    text-align: center;
    color: inherit;
}

.nav-text {
    flex: 1;
    font-weight: 500;
}

.dropdown-arrow {
    font-size: 0.8rem;
    transition: transform 0.3s ease;
    color: inherit;
}

.nav-link:hover .dropdown-arrow {
    transform: rotate(180deg);
}

.support-link {
    margin-top: auto;
    padding-top: 2rem;
    border-top: 1px solid #404040;
}

.support-link .nav-link {
    color: #b0b0b0;
    font-size: 0.9rem;
}

.support-link .nav-link:hover {
    color: #ffffff;
    background-color: rgba(255, 255, 255, 0.1);
}

/* Main Content Area */
.main-content {
    flex: 1;
    padding: 2rem;
    background-color: #f8f9fa;
}

/* Mobile Header */
    .mobile-header {
        display: none;
        align-items: center;
        justify-content: space-between;
        padding: 1rem;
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
        position: relative;
        z-index: 999;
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

/* Desktop Header */
.desktop-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    gap: 1rem;
    padding: 1rem 0;
    border-bottom: 1px solid #404040;
}

.mobile-header {
    display: none;
}

.header-brand {
    display: flex;
    align-items: center;
    gap: 1rem;
    flex: 1;
    justify-content: center;
}

.header-brand .brand-logo {
    width: 40px;
    height: 40px;
    background: #0e2238;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    color: white;
    font-size: 1.2rem;
}

.header-brand .brand-name {
    font-size: 1.5rem;
    font-weight: 700;
    color: #ffffff;
}

.header-actions {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.header-icon {
    width: 40px;
    height: 40px;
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

.header-icon:hover {
    background-color: rgba(14, 34, 56, 0.8);
    color: #ffffff;
}

.user-avatar {
    background: #0e2238;
    color: white;
}

.status-indicator {
    position: absolute;
    bottom: 2px;
    right: 2px;
    width: 12px;
    height: 12px;
    background-color: #0e2238;
    border-radius: 50%;
    border: 2px solid #f8f9fa;
}

/* User Dropdown Styles */
.user-dropdown {
    position: relative;
}

.user-dropdown-menu {
    position: absolute;
    top: 100%;
    right: 0;
    background: #ffffff;
    border: 1px solid #dee2e6;
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(14, 34, 56, 0.15);
    min-width: 220px;
    z-index: 1000;
    opacity: 0;
    visibility: hidden;
    transform: translateY(-10px);
    transition: all 0.3s ease;
    margin-top: 0.5rem;
}

.user-dropdown-menu.show {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}

.dropdown-header {
    padding: 1rem;
    border-bottom: 1px solid #dee2e6;
}

.user-info {
    text-align: center;
}

.user-name {
    font-weight: 600;
    color: #212529;
    font-size: 0.95rem;
    margin-bottom: 0.25rem;
}

.user-email {
    color: #6c757d;
    font-size: 0.85rem;
}

.dropdown-divider {
    height: 1px;
    background-color: #dee2e6;
    margin: 0.5rem 0;
}

.dropdown-item {
    display: flex;
    align-items: center;
    padding: 0.75rem 1rem;
    color: #495057;
    text-decoration: none;
    transition: all 0.3s ease;
    font-size: 0.9rem;
}

.dropdown-item:hover {
    background-color: #f8f9fa;
    color: #0e2238;
    text-decoration: none;
}

.dropdown-item i {
    margin-right: 0.75rem;
    width: 16px;
    text-align: center;
    font-size: 0.9rem;
}

.logout-item {
    color: #dc3545;
}

.logout-item:hover {
    background-color: #f8d7da;
    color: #dc3545;
}

/* Welcome Banner */
.welcome-banner {
    background: linear-gradient(135deg, #0e2238, #0e2238);
    color: white;
    padding: 1rem 1.5rem;
    border-radius: 12px;
    margin-bottom: 2rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.banner-text {
    font-weight: 600;
    font-size: 1.1rem;
}

.banner-close {
    background: none;
    border: none;
    color: white;
    font-size: 1.2rem;
    cursor: pointer;
    padding: 0;
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    transition: background-color 0.3s ease;
}

.banner-close:hover {
    background-color: rgba(255, 255, 255, 0.2);
}

/* Statistics Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background-color: #ffffff;
    border-radius: 12px;
    padding: 1.5rem;
    border: 1px solid #dee2e6;
    transition: all 0.3s ease;
    position: relative;
}

.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(14, 34, 56, 0.1);
    border-color: #0e2238;
}

.stat-header {
    display: flex;
    align-items: center;
    margin-bottom: 1rem;
}

.stat-bullet {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    margin-right: 0.75rem;
}

.stat-bullet.blue { background-color: #00d4ff; }
.stat-bullet.green { background-color: #00ff88; }
.stat-bullet.red { background-color: #ff4757; }
.stat-bullet.orange { background-color: #ffa502; }

.stat-title {
    font-size: 0.875rem;
    font-weight: 600;
    color: #6c757d;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.stat-content {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
}

.stat-value {
    font-size: 1.5rem;
    font-weight: 700;
    color: #212529;
    margin-bottom: 0.5rem;
}

.stat-link {
    font-size: 0.75rem;
    color: #0e2238;
    text-decoration: none;
    font-weight: 500;
}

.stat-link:hover {
    text-decoration: underline;
}

.stat-icon {
    width: 40px;
    height: 40px;
    background-color: #e9ecef;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #0e2238;
    font-size: 1.2rem;
}

/* Charts and Tables Section */
.dashboard-content {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 2rem;
    margin-bottom: 2rem;
}

.charts-section {
    display: flex;
    flex-direction: column;
    gap: 2rem;
}

.chart-card {
    background-color: #ffffff;
    border-radius: 12px;
    padding: 1.5rem;
    border: 1px solid #dee2e6;
}

.chart-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 1.5rem;
}

.chart-title {
    font-size: 1.1rem;
    font-weight: 600;
    color: #212529;
    display: flex;
    align-items: center;
}

.chart-title i {
    margin-right: 0.75rem;
    color: #0e2238;
}

.chart-container {
    height: 300px;
    position: relative;
}

/* Transactions Table */
.transactions-section {
    background-color: #ffffff;
    border-radius: 12px;
    padding: 1.5rem;
    border: 1px solid #dee2e6;
}

.transactions-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 1.5rem;
}

.transactions-title {
    font-size: 1.1rem;
    font-weight: 600;
    color: #212529;
    display: flex;
    align-items: center;
}

.transactions-title i {
    margin-right: 0.75rem;
    color: #0e2238;
}

.refresh-btn {
    background: linear-gradient(135deg, #0e2238, #0e2238);
    border: none;
    border-radius: 8px;
    padding: 0.5rem 1rem;
    color: white;
    font-weight: 500;
    font-size: 0.875rem;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.refresh-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 15px rgba(14, 34, 56, 0.3);
}

.transactions-table {
    border-radius: 8px;
    overflow: hidden;
}

.table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 0;
}

.table th {
    background-color: #f8f9fa;
    color: #212529;
    font-weight: 600;
    font-size: 0.875rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    padding: 1rem;
    text-align: left;
    border: none;
}

.table td {
    padding: 1rem;
    border-bottom: 1px solid #dee2e6;
    color: #495057;
    font-size: 0.875rem;
}

.table tbody tr:hover {
    background-color: #f8f9fa;
}

.badge {
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.badge-pending {
    background-color: #ffa502;
    color: #000000;
}

.badge-success {
    background-color: #00ff88;
    color: #000000;
}

.badge-rejected {
    background-color: #ff4757;
    color: #ffffff;
}

.badge-primary {
    background-color: #00d4ff;
    color: #000000;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 3rem 2rem;
    color: #6c757d;
}

.empty-state i {
    font-size: 4rem;
    margin-bottom: 1rem;
    color: #dee2e6;
}

.empty-state h3 {
    font-size: 1.25rem;
    margin-bottom: 0.5rem;
    color: #212529;
}

.empty-state p {
    color: #6c757d;
    margin-bottom: 2rem;
}

.quick-action-btn {
    background: linear-gradient(135deg, #0e2238, #0e2238);
    color: white;
    border: none;
    padding: 1rem 2rem;
    border-radius: 12px;
    font-weight: 600;
    font-size: 1rem;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-block;
}

.quick-action-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(14, 34, 56, 0.3);
    color: white;
    text-decoration: none;
}

/* Responsive Design */
@media (max-width: 1200px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .dashboard-content {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .dark-dashboard {
        flex-direction: column;
    }
    
    .desktop-header {
        display: none;
    }
    
    .mobile-header {
        display: flex;
    }
    

    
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
    
    .sidebar-close-btn {
        display: block;
    }
    
    .mobile-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: rgba(0, 0, 0, 0.8);
        z-index: 1000;
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.3s ease, visibility 0.3s ease;
    }
    
    .mobile-overlay.active {
        opacity: 1;
        visibility: visible;
    }
    
    .main-content {
        padding: 1rem;
        margin-left: 0;
    }
    
    .header {
        flex-direction: row;
        align-items: center;
        gap: 1rem;
    }
    
    .header-brand {
        flex: 1;
        justify-content: center;
    }
    
    .mobile-menu-btn {
        display: block !important;
        position: relative;
        z-index: 1000;
        background-color: #0e2238;
        border: 1px solid #404040;
        cursor: pointer;
        min-width: 40px;
        min-height: 40px;
        border-radius: 8px;
        transition: background-color 0.3s ease;
        user-select: none;
        -webkit-user-select: none;
        -moz-user-select: none;
        -ms-user-select: none;
    }
    
    .mobile-menu-btn:hover {
        background-color: rgba(14, 34, 56, 0.8);
    }
    
    .mobile-menu-btn:active {
        background-color: #404040;
        transform: scale(0.95);
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .dashboard-content {
        grid-template-columns: 1fr;
    }
    
    .welcome-section h1 {
        font-size: 1.5rem;
    }
    
    .welcome-banner {
        padding: 1rem;
        margin-bottom: 1.5rem;
    }
    
    .banner-text {
        font-size: 1rem;
    }
    
    .chart-card,
    .transactions-section {
        padding: 1rem;
    }
    
    .chart-container {
        height: 250px;
    }
    
    .table th,
    .table td {
        padding: 0.75rem 0.5rem;
        font-size: 0.8rem;
    }
    
    .badge {
        padding: 0.2rem 0.5rem;
        font-size: 0.7rem;
    }
    
    .stat-card {
        padding: 0.75rem;
    }
    
    .stat-value {
        font-size: 1.1rem;
    }
    
    .chart-container {
        height: 200px;
    }
}

@media (max-width: 480px) {
    .header-actions {
        gap: 0.5rem;
    }
    
    .header-icon {
        width: 35px;
        height: 35px;
    }
    
    .header-brand .brand-name {
        font-size: 1.25rem;
    }
    
    .stats-grid {
        gap: 1rem;
    }
    
    .stat-card {
        padding: 0.75rem;
    }
    
    .stat-value {
        font-size: 1.1rem;
    }
    
    .chart-container {
        height: 200px;
    }
}

/* Animation */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.stat-card, .chart-card, .transactions-section {
    animation: fadeInUp 0.6s ease-out;
}

.stat-card:nth-child(1) { animation-delay: 0.1s; }
.stat-card:nth-child(2) { animation-delay: 0.2s; }
.stat-card:nth-child(3) { animation-delay: 0.3s; }
.stat-card:nth-child(4) { animation-delay: 0.4s; }
</style>

<div class="dark-dashboard">
    <!-- Mobile Overlay -->
    <div class="mobile-overlay" id="mobileOverlay"></div>
    
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="brand-section">
                <div class="brand-logo">T</div>
                <div class="brand-name">TradeHub</div>
            </div>
            <button class="sidebar-close-btn" id="sidebarCloseBtn">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="index.php" class="nav-link active">
                    <i class="fas fa-home nav-icon"></i>
                    <span class="nav-text">Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="../giftcard/sell.php" class="nav-link">
                    <i class="fas fa-gift nav-icon"></i>
                    <span class="nav-text">Sell Giftcard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="../crypto/trade.php" class="nav-link">
                    <i class="fas fa-bitcoin nav-icon"></i>
                    <span class="nav-text">Crypto Swap</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="../bills/pay.php" class="nav-link">
                    <i class="fas fa-credit-card nav-icon"></i>
                    <span class="nav-text">Pay Bills</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="../loan/request.php" class="nav-link">
                    <i class="fas fa-hand-holding-usd nav-icon"></i>
                    <span class="nav-text">Request Loan</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="transactions.php" class="nav-link">
                    <i class="fas fa-history nav-icon"></i>
                    <span class="nav-text">Transaction History</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="../bank-accounts/" class="nav-link">
                    <i class="fas fa-university nav-icon"></i>
                    <span class="nav-text">Bank Accounts</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="profile.php" class="nav-link">
                    <i class="fas fa-user nav-icon"></i>
                    <span class="nav-text">Profile</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="../auth/logout.php" class="nav-link">
                    <i class="fas fa-sign-out-alt nav-icon"></i>
                    <span class="nav-text">Logout</span>
                </a>
            </li>
        </ul>
        
        <div class="support-link">
            <a href="support.php" class="nav-link">
                <i class="fas fa-question-circle nav-icon"></i>
                <span class="nav-text">Help & Support</span>
            </a>
        </div>
    </div>
    
        <!-- Main Content -->
    <div class="main-content">
        <!-- Desktop Header -->
        <div class="desktop-header">
            <div class="header-brand">
                <div class="brand-logo">T</div>
                <div class="brand-name">TradeHub</div>
            </div>
            <div class="header-actions">
                <button class="header-icon" id="desktopSettingsBtn">
                    <i class="fas fa-cog"></i>
                </button>
                <button class="header-icon" id="desktopNotificationsBtn">
                    <i class="fas fa-bell"></i>
                    <div class="status-indicator"></div>
                </button>
                <div class="user-dropdown">
                    <button class="header-icon user-avatar" id="desktopUserBtn">
                        <i class="fas fa-user"></i>
                    </button>
                    <div class="user-dropdown-menu" id="userDropdownMenu">
                        <div class="dropdown-header">
                            <div class="user-info">
                                <div class="user-name"><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
                                <div class="user-email"><?php echo htmlspecialchars($_SESSION['user_email']); ?></div>
                            </div>
                        </div>
                        <div class="dropdown-divider"></div>
                        <a href="profile.php" class="dropdown-item">
                            <i class="fas fa-user"></i>
                            <span>Profile</span>
                        </a>
                        <a href="settings.php" class="dropdown-item">
                            <i class="fas fa-cog"></i>
                            <span>Settings</span>
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="../auth/logout.php" class="dropdown-item logout-item">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Logout</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Mobile Header -->
        <div class="mobile-header">
            <div class="mobile-header-left">
                <button class="mobile-menu-btn" id="mobileMenuBtn">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
            
            
            
            <div class="mobile-header-right">
                <button class="mobile-icon-btn" id="settingsBtn">
                    <i class="fas fa-cog"></i>
                </button>
                <button class="mobile-icon-btn" id="notificationsBtn">
                    <i class="fas fa-bell"></i>
                </button>
                <button class="mobile-icon-btn mobile-user-btn" id="userBtn">
                    <i class="fas fa-user"></i>
                </button>
            </div>
        </div>
        
        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div class="banner-text">Welcome to TradeHub Pro</div>
            <button class="banner-close">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <!-- Statistics Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-bullet blue"></div>
                    <div class="stat-title">Total Transactions</div>
                </div>
                <div class="stat-content">
                    <div>
                        <div class="stat-value"><?php echo array_sum($transaction_counts); ?></div>
                        <a href="transactions.php" class="stat-link">View all transactions</a>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-bullet green"></div>
                    <div class="stat-title">Total Processed</div>
                </div>
                <div class="stat-content">
                    <div>
                        <div class="stat-value">₦<?php echo number_format($total_amount, 2); ?></div>
                        <a href="../giftcard/sell.php" class="stat-link">Start trading</a>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-bullet orange"></div>
                    <div class="stat-title">Pending Approval</div>
                </div>
                <div class="stat-content">
                    <div>
                        <div class="stat-value"><?php echo $pending_count; ?></div>
                        <a href="transactions.php" class="stat-link">View pending</a>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-bullet blue"></div>
                    <div class="stat-title">Bank Accounts</div>
                </div>
                <div class="stat-content">
                    <div>
                        <div class="stat-value"><?php echo $bank_count; ?></div>
                        <a href="../bank-accounts/" class="stat-link">Manage accounts</a>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-university"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Charts and Transactions -->
        <div class="dashboard-content">
            <div class="charts-section">
                <!-- Weekly Activity Chart -->
                <div class="chart-card">
                    <div class="chart-header">
                        <div class="chart-title">
                            <i class="fas fa-chart-area"></i>
                            Weekly Activity
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="weeklyChart"></canvas>
                    </div>
                </div>
                
                <!-- Transaction Types Chart -->
                <div class="chart-card">
                    <div class="chart-header">
                        <div class="chart-title">
                            <i class="fas fa-chart-pie"></i>
                            Transaction Types
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="typesChart"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Recent Transactions -->
            <div class="transactions-section">
                <div class="transactions-header">
                    <div class="transactions-title">
                        <i class="fas fa-history"></i>
                        Recent Transactions
                    </div>
                    <button class="refresh-btn" onclick="refreshTransactions()">
                        <i class="fas fa-sync-alt"></i>
                        Refresh
                    </button>
                </div>
                
                <div id="transactions-container">
                    <?php if (empty($recent_transactions)): ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <h3>No transactions yet</h3>
                            <p>Start by using one of our services to see your transaction history here!</p>
                            <a href="../giftcard/sell.php" class="quick-action-btn">Start Trading</a>
                        </div>
                    <?php else: ?>
                        <div class="transactions-table">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Type</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody id="transactions-tbody">
                                    <?php foreach ($recent_transactions as $transaction): ?>
                                        <tr data-transaction-id="<?php echo $transaction['id']; ?>" data-transaction-type="<?php echo $transaction['type']; ?>">
                                            <td>
                                                <span class="badge badge-primary">
                                                    <?php echo ucfirst($transaction['type']); ?>
                                                </span>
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
                                                <span class="badge <?php echo $status_class; ?>" id="status-<?php echo $transaction['id']; ?>">
                                                    <?php echo $status_text; ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M d, Y H:i', strtotime($transaction['created_at'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Wait for jQuery to be available
function initDashboard() {
    if (typeof jQuery !== 'undefined') {
        $(document).ready(function() {
    console.log('Document ready - initializing mobile menu functionality');
    
    // Banner close functionality
    $('.banner-close').click(function() {
        $('.welcome-banner').fadeOut();
    });
    
    // Mobile menu functionality
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const sidebar = document.getElementById('sidebar');
    const mobileOverlay = document.getElementById('mobileOverlay');
    
    console.log('Mobile menu button element:', mobileMenuBtn);
    console.log('Sidebar element:', sidebar);
    console.log('Mobile overlay element:', mobileOverlay);
    
    // Debug sidebar styles
    if (sidebar) {
        console.log('Sidebar initial styles:', {
            position: window.getComputedStyle(sidebar).position,
            transform: window.getComputedStyle(sidebar).transform,
            zIndex: window.getComputedStyle(sidebar).zIndex,
            left: window.getComputedStyle(sidebar).left
        });
    }
    
    // Toggle mobile menu
    if (mobileMenuBtn) {
        console.log('Mobile menu button found and event listener attached');
        
        // Test click functionality
        mobileMenuBtn.addEventListener('mousedown', function() {
            console.log('Mobile menu button mousedown detected');
        });
        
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
    
    // Close mobile menu when clicking close button
    const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');
    if (sidebarCloseBtn) {
        sidebarCloseBtn.addEventListener('click', function() {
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
    const settingsBtn = document.getElementById('settingsBtn');
    const notificationsBtn = document.getElementById('notificationsBtn');
    const userBtn = document.getElementById('userBtn');
    
    console.log('Settings button element:', settingsBtn);
    console.log('Notifications button element:', notificationsBtn);
    console.log('User button element:', userBtn);
    
    // Settings button click
    if (settingsBtn) {
        settingsBtn.addEventListener('click', function() {
            console.log('Settings button clicked');
            alert('Settings functionality coming soon!');
        });
    }
    
    // Notifications button click
    if (notificationsBtn) {
        notificationsBtn.addEventListener('click', function() {
            console.log('Notifications button clicked');
            alert('Notifications functionality coming soon!');
        });
    }
    
    // User button click
    if (userBtn) {
        userBtn.addEventListener('click', function() {
            console.log('User button clicked');
            // Show a simple confirmation dialog for mobile
            if (confirm('What would you like to do?')) {
                const choice = prompt('Enter 1 for Profile, 2 for Settings, 3 for Logout:');
                switch(choice) {
                    case '1':
                        window.location.href = 'profile.php';
                        break;
                    case '2':
                        alert('Settings functionality coming soon!');
                        break;
                    case '3':
                        if (confirm('Are you sure you want to logout?')) {
                            window.location.href = '../auth/logout.php';
                        }
                        break;
                    default:
                        alert('Invalid choice');
                }
            }
        });
    }
    
    // Desktop header buttons functionality
    const desktopSettingsBtn = document.getElementById('desktopSettingsBtn');
    const desktopNotificationsBtn = document.getElementById('desktopNotificationsBtn');
    const desktopUserBtn = document.getElementById('desktopUserBtn');
    
    console.log('Desktop settings button element:', desktopSettingsBtn);
    console.log('Desktop notifications button element:', desktopNotificationsBtn);
    console.log('Desktop user button element:', desktopUserBtn);
    
    // Desktop settings button click
    if (desktopSettingsBtn) {
        desktopSettingsBtn.addEventListener('click', function() {
            console.log('Desktop settings button clicked');
            alert('Settings functionality coming soon!');
        });
    }
    
    // Desktop notifications button click
    if (desktopNotificationsBtn) {
        desktopNotificationsBtn.addEventListener('click', function() {
            console.log('Desktop notifications button clicked');
            alert('Notifications functionality coming soon!');
        });
    }
    
    // Desktop user button click
    if (desktopUserBtn) {
        desktopUserBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            console.log('Desktop user button clicked');
            
            const dropdownMenu = document.getElementById('userDropdownMenu');
            dropdownMenu.classList.toggle('show');
        });
    }
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        const dropdown = document.querySelector('.user-dropdown');
        const dropdownMenu = document.getElementById('userDropdownMenu');
        
        if (!dropdown.contains(e.target)) {
            dropdownMenu.classList.remove('show');
        }
    });
    
    // Initialize charts
    initializeCharts();
    
    // Auto-refresh transactions every 30 seconds
    setInterval(function() {
        refreshTransactions();
    }, 30000);
    
    // Initial refresh after 5 seconds
    setTimeout(function() {
        refreshTransactions();
    }, 5000);
        });
    } else {
        console.error('jQuery is not loaded. Please ensure jQuery is included before this script.');
        // Fallback: try again in 100ms
        setTimeout(initDashboard, 100);
    }
}

// Start initialization
initDashboard();

// Initialize Charts
function initializeCharts() {
    // Weekly Activity Chart
    const weeklyCtx = document.getElementById('weeklyChart').getContext('2d');
    const weeklyChart = new Chart(weeklyCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode(array_column($weekly_stats, 'date')); ?>,
            datasets: [{
                label: 'Transactions',
                data: <?php echo json_encode(array_column($weekly_stats, 'count')); ?>,
                borderColor: '#00d4ff',
                backgroundColor: 'rgba(0, 212, 255, 0.1)',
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
                        color: 'rgba(255, 255, 255, 0.1)'
                    },
                    ticks: {
                        color: '#b0b0b0'
                    }
                },
                x: {
                    grid: {
                        color: 'rgba(255, 255, 255, 0.1)'
                    },
                    ticks: {
                        color: '#b0b0b0'
                    }
                }
            }
        }
    });
    
    // Transaction Types Chart
    const typesCtx = document.getElementById('typesChart').getContext('2d');
    const typesChart = new Chart(typesCtx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode(array_column($type_distribution, 'type')); ?>,
            datasets: [{
                data: <?php echo json_encode(array_column($type_distribution, 'count')); ?>,
                backgroundColor: [
                    '#00d4ff',
                    '#00ff88',
                    '#ffa502',
                    '#ff4757'
                ],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: '#b0b0b0',
                        padding: 20
                    }
                }
            }
        }
    });
}

// Function to refresh transactions
function refreshTransactions() {
    $.ajax({
        url: 'get_transactions.php',
        method: 'GET',
        data: { user_id: <?php echo $user_id; ?> },
        success: function(data) {
            if (data.success) {
                updateTransactionsTable(data.transactions);
                updateStatistics(data.statistics);
                
                // Show notification for newly approved transactions
                if (data.newlyApproved && data.newlyApproved.length > 0) {
                    showApprovalNotification(data.newlyApproved);
                }
            }
        },
        error: function() {
            console.log('Error refreshing transactions');
        }
    });
}

// Function to update transactions table
function updateTransactionsTable(transactions) {
    if (transactions.length === 0) {
        $('#transactions-container').html(`
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h3>No transactions yet</h3>
                <p>Start by using one of our services to see your transaction history here!</p>
                <a href="../giftcard/sell.php" class="quick-action-btn">Start Trading</a>
            </div>
        `);
        return;
    }
    
    let tbody = '';
    transactions.forEach(function(transaction) {
        let statusClass = '';
        let statusText = '';
        
        switch (transaction.status) {
            case 'pending':
                statusClass = 'badge-pending';
                statusText = 'Pending';
                break;
            case 'success':
                statusClass = 'badge-success';
                statusText = 'Approved';
                break;
            case 'rejected':
                statusClass = 'badge-rejected';
                statusText = 'Rejected';
                break;
        }
        
        tbody += `
            <tr data-transaction-id="${transaction.id}" data-transaction-type="${transaction.type}">
                <td>
                    <span class="badge badge-primary">
                        ${transaction.type.charAt(0).toUpperCase() + transaction.type.slice(1)}
                    </span>
                </td>
                <td>
                    <strong>₦${parseFloat(transaction.amount).toLocaleString('en-NG', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</strong>
                </td>
                <td>
                    <span class="badge ${statusClass}" id="status-${transaction.id}">
                        ${statusText}
                    </span>
                </td>
                <td>${new Date(transaction.created_at).toLocaleDateString('en-NG', {
                    year: 'numeric',
                    month: 'short',
                    day: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                })}</td>
            </tr>
        `;
    });
    
    $('#transactions-tbody').html(tbody);
}

// Function to update statistics
function updateStatistics(statistics) {
    // Update relevant statistics here
    console.log('Statistics updated:', statistics);
}

// Function to show approval notification
function showApprovalNotification(approvedTransactions) {
    let message = '';
    if (approvedTransactions.length === 1) {
        message = `Your ${approvedTransactions[0].type} transaction has been approved!`;
    } else {
        message = `${approvedTransactions.length} of your transactions have been approved!`;
    }
    
    // Create notification
    let notification = `
        <div class="alert alert-success alert-dismissible fade show position-fixed" 
             style="top: 20px; right: 20px; z-index: 9999; min-width: 300px; background: #2d2d2d; border: 1px solid #00d4ff; color: white; border-radius: 12px;">
            <i class="fas fa-check-circle me-2" style="color: #00d4ff;"></i>
            <strong>Transaction Approved!</strong><br>
            ${message}
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    $('body').append(notification);
    
    // Auto-remove after 5 seconds
    setTimeout(function() {
        $('.alert').fadeOut();
    }, 5000);
}
</script>

<?php include '../includes/footer.php'; ?> 