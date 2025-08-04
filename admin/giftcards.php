<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    header("Location: ../auth/login.php");
    exit();
}

// Get giftcard transactions
$stmt = $pdo->prepare("
    SELECT t.*, u.name as user_name, u.email as user_email,
           JSON_EXTRACT(t.details, '$.giftcard_name') as giftcard_name,
           JSON_EXTRACT(t.details, '$.rate') as rate,
           JSON_EXTRACT(t.details, '$.usd_amount') as usd_amount
    FROM transactions t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.type = 'giftcard'
    ORDER BY t.created_at DESC
");
$stmt->execute();
$giftcard_transactions = $stmt->fetchAll();

// Get statistics
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM transactions WHERE type = 'giftcard'");
$stmt->execute();
$total_giftcards = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as pending FROM transactions WHERE type = 'giftcard' AND status = 'pending'");
$stmt->execute();
$pending_giftcards = $stmt->fetch()['pending'];

$stmt = $pdo->prepare("SELECT COUNT(*) as approved FROM transactions WHERE type = 'giftcard' AND status = 'success'");
$stmt->execute();
$approved_giftcards = $stmt->fetch()['approved'];

$stmt = $pdo->prepare("SELECT SUM(amount) as total_amount FROM transactions WHERE type = 'giftcard' AND status = 'success'");
$stmt->execute();
$total_amount = $stmt->fetch()['total_amount'] ?? 0;

// Get giftcard types for reference
$stmt = $pdo->prepare("SELECT * FROM giftcards ORDER BY name");
$stmt->execute();
$giftcard_types = $stmt->fetchAll();
?>

<?php include '../includes/header.php'; ?>

<style>
/* Light Theme Admin Dashboard */
.admin-dashboard {
    background-color: #f8f9fa;
    min-height: 100vh;
    max-width: 100%;
    overflow-x: hidden;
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

/* Ensure proper Bootstrap grid behavior */
.container-fluid {
    max-width: 100%;
    padding-left: 15px;
    padding-right: 15px;
}

.row {
    margin-left: -15px;
    margin-right: -15px;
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

/* Dashboard Header */
.dashboard-header {
    background: #ffffff;
    border-radius: 12px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 4px 15px rgba(14, 34, 56, 0.1);
    border: 1px solid #dee2e6;
}

.dashboard-header h1 {
    color: #212529;
    font-weight: 700;
    margin-bottom: 0.5rem;
}

.dashboard-header p {
    color: #6c757d;
    margin-bottom: 0;
}

/* Stats Cards */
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

/* Table Styling */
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

/* Action Buttons */
.action-btn {
    background: #0e2238;
    border: none;
    border-radius: 8px;
    padding: 0.5rem 1rem;
    color: white;
    font-weight: 500;
    font-size: 0.875rem;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    text-decoration: none;
}

.action-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 15px rgba(14, 34, 56, 0.3);
    color: white;
    text-decoration: none;
}

.action-btn.approve {
    background: #00ff88;
    color: #000000;
}

.action-btn.reject {
    background: #ff4757;
    color: #ffffff;
}

.action-btn.view {
    background: #00d4ff;
    color: #000000;
}

/* Desktop Header */
.desktop-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    gap: 1rem;
    padding: 1rem 0;
    border-bottom: 1px solid #dee2e6;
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
    color: #212529;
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
    border: 1px solid #dee2e6;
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
    border: 2px solid #ffffff;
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
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    min-width: 250px;
    z-index: 1000;
    opacity: 0;
    visibility: hidden;
    transform: translateY(-10px);
    transition: all 0.3s ease;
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

.user-info .user-name {
    font-weight: 600;
    color: #212529;
    margin-bottom: 0.25rem;
}

.user-info .user-email {
    font-size: 0.875rem;
    color: #6c757d;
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
    color: #212529;
    text-decoration: none;
    transition: all 0.3s ease;
    gap: 0.75rem;
}

.dropdown-item:hover {
    background-color: #f8f9fa;
    color: #0e2238;
    text-decoration: none;
}

.dropdown-item i {
    width: 16px;
    text-align: center;
}

.logout-item {
    color: #dc3545;
}

.logout-item:hover {
    background-color: #dc3545;
    color: #ffffff;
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

/* Responsive Design */
@media (max-width: 768px) {
    /* Desktop Header - Hide on mobile */
    .desktop-header {
        display: none;
    }
    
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
    
    /* Mobile Header */
    .mobile-header {
        display: flex;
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
.transaction-table {
    animation: fadeInUp 0.6s ease-out;
}

.stats-card:nth-child(1) { animation-delay: 0.1s; }
.stats-card:nth-child(2) { animation-delay: 0.2s; }
.stats-card:nth-child(3) { animation-delay: 0.3s; }
.stats-card:nth-child(4) { animation-delay: 0.4s; }
.stats-card:nth-child(5) { animation-delay: 0.5s; }
.stats-card:nth-child(6) { animation-delay: 0.6s; }

/* Action Buttons Styling */
.action-btn {
    display: inline-flex;
    align-items: center;
    padding: 0.5rem 1rem;
    margin: 0.25rem;
    border: none;
    border-radius: 8px;
    text-decoration: none;
    font-size: 0.875rem;
    font-weight: 500;
    transition: all 0.3s ease;
    cursor: pointer;
}

.action-btn i {
    margin-right: 0.5rem;
}

.action-btn.view {
    background-color: #0e2238;
    color: #ffffff;
}

.action-btn.view:hover {
    background-color: rgba(14, 34, 56, 0.8);
    color: #ffffff;
    transform: translateY(-2px);
}

.action-btn.approve {
    background-color: #28a745;
    color: #ffffff;
}

.action-btn.approve:hover {
    background-color: #218838;
    color: #ffffff;
    transform: translateY(-2px);
}

.action-btn.reject {
    background-color: #dc3545;
    color: #ffffff;
}

.action-btn.reject:hover {
    background-color: #c82333;
    color: #ffffff;
    transform: translateY(-2px);
}

/* Modal Styling */
.modal-content {
    border: none;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
}

.modal-header {
    background-color: #0e2238;
    color: #ffffff;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 15px 15px 0 0;
}

.modal-header .btn-close {
    filter: invert(1);
}

.modal-body {
    padding: 2rem;
}

.modal-footer {
    border-top: 1px solid #e9ecef;
    padding: 1rem 2rem;
}

/* Status Badge Styling */
.badge-pending {
    background-color: #ffc107;
    color: #212529;
}

.badge-success {
    background-color: #28a745;
    color: #ffffff;
}

.badge-rejected {
    background-color: #dc3545;
    color: #ffffff;
}

/* Giftcard Image Styling */
.giftcard-image-container {
    transition: all 0.3s ease;
}

.giftcard-image-container:hover {
    transform: scale(1.02);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
}

.giftcard-image-container img {
    transition: all 0.3s ease;
}

.giftcard-image-container:hover img {
    transform: scale(1.05);
}

/* Enhanced Modal Styles */
.modal-content {
    border: none;
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
}

.modal-header {
    border-bottom: none;
    padding: 1.5rem;
}

.modal-body {
    padding: 2rem;
}

.modal-footer {
    border-top: 1px solid #e9ecef;
    padding: 1.5rem;
}

/* Card Enhancements */
.card {
    border: none;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
    transition: all 0.3s ease;
}

.card:hover {
    box-shadow: 0 4px 20px rgba(0,0,0,0.12);
}

.card-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-bottom: 1px solid #dee2e6;
    font-weight: 600;
}

/* Badge Enhancements */
.badge {
    font-weight: 500;
    padding: 0.5em 0.75em;
}

.badge-pending {
    background: linear-gradient(135deg, #ffc107 0%, #ffb300 100%);
    color: #000;
}

.badge-success {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    color: #fff;
}

.badge-rejected {
    background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
    color: #fff;
}

/* Button Enhancements */
.btn-lg {
    padding: 0.75rem 1.5rem;
    font-weight: 500;
    border-radius: 8px;
}

.btn-success {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    border: none;
    box-shadow: 0 2px 8px rgba(40, 167, 69, 0.3);
}

.btn-success:hover {
    background: linear-gradient(135deg, #218838 0%, #1ea085 100%);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(40, 167, 69, 0.4);
}

.btn-danger {
    background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
    border: none;
    box-shadow: 0 2px 8px rgba(220, 53, 69, 0.3);
}

.btn-danger:hover {
    background: linear-gradient(135deg, #c82333 0%, #a71e2a 100%);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(220, 53, 69, 0.4);
}

/* Text Enhancements */
.text-success {
    color: #28a745 !important;
}

.text-primary {
    color: #0e2238 !important;
}

/* Scrollbar Styling */
.modal-body::-webkit-scrollbar {
    width: 8px;
}

.modal-body::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 4px;
}

.modal-body::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 4px;
}

.modal-body::-webkit-scrollbar-thumb:hover {
    background: #a8a8a8;
}
</style>

<div class="admin-dashboard">
    <!-- Mobile Overlay -->
    <div class="mobile-overlay" id="mobileOverlay"></div>
    
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>
            
            <div class="col-md-9 col-lg-10 main-content">
                <!-- Desktop Header -->
                <div class="desktop-header">
                    <div class="header-brand">
                        <div class="brand-logo">A</div>
                        <div class="brand-name">Admin Dashboard</div>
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
                                <i class="fas fa-user-shield"></i>
                            </button>
                            <div class="user-dropdown-menu" id="userDropdownMenu">
                                <div class="dropdown-header">
                                    <div class="user-info">
                                        <div class="user-name"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?></div>
                                        <div class="user-email"><?php echo htmlspecialchars($_SESSION['user_email'] ?? 'admin@tradehub.com'); ?></div>
                                    </div>
                                </div>
                                <div class="dropdown-divider"></div>
                                <a href="profile.php" class="dropdown-item">
                                    <i class="fas fa-user-shield"></i>
                                    <span>Admin Profile</span>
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
                    
                    <div class="mobile-header-center">
                        <div class="mobile-logo">A</div>
                        <div class="mobile-title">Giftcards</div>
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
                
                <!-- Dashboard Header -->
                <div class="dashboard-header">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h1><i class="fas fa-gift me-3"></i>Giftcard Management</h1>
                            <p class="mb-0">Manage and monitor all giftcard transactions on the platform</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <a href="giftcard_types.php" class="action-btn">
                                <i class="fas fa-cog"></i>
                                Manage Types
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="stats-card stats-card-primary">
                            <div class="stats-icon">
                                <i class="fas fa-gift"></i>
                            </div>
                            <div class="stats-number"><?php echo number_format($total_giftcards); ?></div>
                            <div class="stats-label">Total Giftcard Trades</div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="stats-card stats-card-warning">
                            <div class="stats-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="stats-number"><?php echo number_format($pending_giftcards); ?></div>
                            <div class="stats-label">Pending Approval</div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="stats-card stats-card-success">
                            <div class="stats-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="stats-number"><?php echo number_format($approved_giftcards); ?></div>
                            <div class="stats-label">Approved Trades</div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="stats-card stats-card-info">
                            <div class="stats-icon">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                            <div class="stats-number">₦<?php echo number_format((float)($total_amount ?? 0), 2); ?></div>
                            <div class="stats-label">Total Amount Processed</div>
                        </div>
                    </div>
                </div>
                
                <!-- Giftcard Transactions Table -->
                <div class="transaction-table">
                    <h5><i class="fas fa-list"></i>All Giftcard Transactions</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Giftcard Type</th>
                                    <th>USDT Amount</th>
                                    <th>Rate (₦)</th>
                                    <th>Naira Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($giftcard_transactions)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-4">
                                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                            <p class="text-muted">No giftcard transactions found</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($giftcard_transactions as $transaction): ?>
                                        <tr>
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($transaction['user_name']); ?></strong>
                                                    <br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($transaction['user_email']); ?></small>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary">
                                                    <?php echo htmlspecialchars($transaction['giftcard_name'] ?? 'Unknown'); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <strong>USDT <?php echo number_format((float)($transaction['usd_amount'] ?? 0), 2); ?></strong>
                                            </td>
                                            <td>
                                                <span class="text-muted">₦<?php echo number_format((float)($transaction['rate'] ?? 0), 2); ?></span>
                                            </td>
                                            <td>
                                                <strong>₦<?php echo number_format((float)($transaction['amount'] ?? 0), 2); ?></strong>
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
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="#" class="action-btn view" onclick="viewTransaction(<?php echo $transaction['id']; ?>)">
                                                        <i class="fas fa-eye"></i>
                                                        View
                                                    </a>
                                                    <?php if ($transaction['status'] == 'pending'): ?>
                                                        <a href="approve.php?id=<?php echo $transaction['id']; ?>" class="action-btn approve">
                                                            <i class="fas fa-check"></i>
                                                            Approve
                                                        </a>
                                                        <a href="reject.php?id=<?php echo $transaction['id']; ?>" class="action-btn reject">
                                                            <i class="fas fa-times"></i>
                                                            Reject
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                                <!-- Giftcard Types Reference -->
                <div class="transaction-table">
                    <h5><i class="fas fa-tags"></i>Available Giftcard Types</h5>
                    <div class="row">
                        <?php foreach ($giftcard_types as $type): ?>
                            <div class="col-md-4 mb-3">
                                <div class="card border-0 shadow-sm">
                                    <div class="card-body">
                                        <h6 class="card-title"><?php echo htmlspecialchars($type['name']); ?></h6>
                                        <p class="card-text text-muted">
                                            Rate: ₦<?php echo number_format((float)($type['rate'] ?? 0), 2); ?><br>
                                            Min: $<?php echo number_format((float)($type['min_amount'] ?? 0), 2); ?><br>
                                            Max: $<?php echo number_format((float)($type['max_amount'] ?? 0), 2); ?>
                                        </p>
                                        <span class="badge <?php echo $type['status'] == 'active' ? 'badge-success' : 'badge-rejected'; ?>">
                                            <?php echo ucfirst($type['status']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Transaction View Modal -->
<div class="modal fade" id="transactionModal" tabindex="-1" aria-labelledby="transactionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header bg-gradient-primary text-white" style="background: linear-gradient(135deg, #0e2238 0%, #1a3a5a 100%); border-radius: 16px 16px 0 0;">
                <h5 class="modal-title" id="transactionModalLabel">
                    <i class="fas fa-receipt me-2"></i> Transaction Details
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="transactionModalBody" style="max-height: 70vh; overflow-y: auto;">
                <!-- Transaction details will be loaded here -->
            </div>
            <div class="modal-footer bg-light border-top">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-2"></i>Close
                </button>
                <div id="transactionActions">
                    <!-- Action buttons will be loaded here -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Success/Error Messages -->
<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show position-fixed" style="top: 20px; right: 20px; z-index: 9999; min-width: 300px;" role="alert">
        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_GET['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (isset($_GET['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show position-fixed" style="top: 20px; right: 20px; z-index: 9999; min-width: 300px;" role="alert">
        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($_GET['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<script>
// Transaction view functionality
function viewTransaction(transactionId) {
    // Show loading state
    document.getElementById('transactionModalBody').innerHTML = `
        <div class="text-center py-4">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-2">Loading transaction details...</p>
        </div>
    `;
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('transactionModal'));
    modal.show();
    
    // Fetch transaction details via AJAX
    fetch(`get_transaction_alt.php?id=${transactionId}`)
        .then(response => {
            console.log('Response status:', response.status);
            console.log('Response headers:', response.headers);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('Response data:', data);
            if (data.success) {
                const transaction = data.transaction;
                
                // Build comprehensive transaction details HTML in table format
                let detailsHtml = `
                    <!-- Transaction Header -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="mb-1">
                                        <i class="fas fa-receipt text-primary"></i> 
                                        Transaction #${transaction.id}
                                    </h5>
                                    <p class="text-muted mb-0">
                                        <i class="fas fa-calendar-alt"></i> 
                                        ${new Date(transaction.created_at).toLocaleString()}
                                    </p>
                                </div>
                                <div class="text-end">
                                    <span class="badge ${getStatusClass(transaction.status)} fs-6">
                                        ${getStatusText(transaction.status)}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Transaction Details Table -->
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th colspan="2" class="text-center bg-primary text-white">
                                        <i class="fas fa-info-circle me-2"></i>Transaction Information
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="fw-bold" style="width: 40%;">Transaction ID</td>
                                    <td>#${transaction.id}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Status</td>
                                    <td><span class="badge ${getStatusClass(transaction.status)}">${getStatusText(transaction.status)}</span></td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Date Created</td>
                                    <td>${new Date(transaction.created_at).toLocaleString()}</td>
                                </tr>
                            </tbody>
                        </table>

                        <!-- User Information Table -->
                        <table class="table table-bordered table-hover mt-3">
                            <thead class="table-light">
                                <tr>
                                    <th colspan="2" class="text-center bg-success text-white">
                                        <i class="fas fa-user me-2"></i>User Information
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="fw-bold" style="width: 40%;">Full Name</td>
                                    <td>${transaction.user_name}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Email Address</td>
                                    <td>${transaction.user_email}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Phone Number</td>
                                    <td>${transaction.user_phone || 'Not provided'}</td>
                                </tr>
                            </tbody>
                        </table>

                        <!-- Giftcard Transaction Details Table -->
                        <table class="table table-bordered table-hover mt-3">
                            <thead class="table-light">
                                <tr>
                                    <th colspan="2" class="text-center bg-warning text-dark">
                                        <i class="fas fa-gift me-2"></i>Giftcard Transaction Details
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="fw-bold" style="width: 40%;">Giftcard Type</td>
                                    <td>${transaction.giftcard_name}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">USDT Amount</td>
                                    <td class="text-success fw-bold">USDT ${parseFloat(transaction.usd_amount).toFixed(2)}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Exchange Rate</td>
                                    <td>₦${parseFloat(transaction.rate).toFixed(2)}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Naira Amount</td>
                                    <td class="text-primary fw-bold">₦${parseFloat(transaction.amount).toFixed(2)}</td>
                                </tr>
                                ${transaction.instructions ? `
                                <tr>
                                    <td class="fw-bold">Special Instructions</td>
                                    <td>${transaction.instructions}</td>
                                </tr>
                                ` : ''}
                            </tbody>
                        </table>

                        <!-- Bank Account Information Table -->
                        ${transaction.has_bank_account ? `
                        <table class="table table-bordered table-hover mt-3">
                            <thead class="table-light">
                                <tr>
                                    <th colspan="2" class="text-center bg-info text-white">
                                        <i class="fas fa-university me-2"></i>Bank Account Details
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="fw-bold" style="width: 40%;">Account Name</td>
                                    <td>${transaction.bank_info.account_name}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Bank Name</td>
                                    <td>${transaction.bank_info.bank_name}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Account Number</td>
                                    <td>${transaction.bank_info.account_number}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Account Type</td>
                                    <td class="text-capitalize">${transaction.bank_info.account_type}</td>
                                </tr>
                            </tbody>
                        </table>
                        ` : `
                        <table class="table table-bordered table-hover mt-3">
                            <thead class="table-light">
                                <tr>
                                    <th colspan="2" class="text-center bg-secondary text-white">
                                        <i class="fas fa-university me-2"></i>Bank Account Details
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="2" class="text-center text-muted">
                                        <i class="fas fa-info-circle me-2"></i>No bank account information available for this transaction
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        `}
                    </div>
                `;
                
                // Add giftcard image section
                console.log('Giftcard image path:', transaction.giftcard_image);
                console.log('Image path type:', typeof transaction.giftcard_image);
                console.log('Image path length:', transaction.giftcard_image ? transaction.giftcard_image.length : 0);
                
                detailsHtml += `
                    <!-- Giftcard Image Table -->
                    <table class="table table-bordered table-hover mt-3">
                        <thead class="table-light">
                            <tr>
                                <th colspan="2" class="text-center bg-dark text-white">
                                    <i class="fas fa-image me-2"></i>Giftcard Image
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="2" class="text-center p-4">
                `;
                
                if (transaction.giftcard_image && transaction.giftcard_image.trim() !== '') {
                    console.log('Adding image to modal with path:', transaction.giftcard_image);
                    detailsHtml += `
                        <div class="giftcard-image-container" style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); border-radius: 16px; padding: 20px; border: 2px dashed #dee2e6; position: relative;">
                            <img src="${transaction.giftcard_image}" 
                                 alt="Giftcard" 
                                 class="img-fluid rounded shadow-lg" 
                                 style="max-height: 300px; max-width: 100%; object-fit: contain; border-radius: 12px;" 
                                 onerror="console.log('Image failed to load:', this.src); this.style.display='none'; this.nextElementSibling.style.display='block';" 
                                 onload="console.log('Image loaded successfully:', this.src); this.style.border='3px solid #28a745';">
                            <div style="display: none; color: #dc3545; font-size: 0.9rem; margin-top: 10px;">
                                <i class="fas fa-exclamation-triangle"></i> Image could not be loaded
                            </div>
                        </div>
                        <div class="mt-3">
                            <span class="badge bg-light text-dark me-2">
                                <i class="fas fa-upload"></i> Uploaded for verification
                            </span>
                            <span class="badge bg-info text-white">
                                <i class="fas fa-eye"></i> Admin Review
                            </span>
                        </div>
                        <p class="text-muted mt-2 mb-0 small">
                            <i class="fas fa-info-circle"></i> Image path: ${transaction.giftcard_image}
                        </p>
                    `;
                } else {
                    detailsHtml += `
                        <div class="giftcard-image-container" style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); border-radius: 16px; padding: 40px; border: 2px dashed #dee2e6;">
                            <i class="fas fa-image text-muted" style="font-size: 3rem; opacity: 0.3;"></i>
                            <p class="text-muted mt-3 mb-0">No giftcard image uploaded</p>
                            <p class="text-muted small">User did not provide a giftcard image for this transaction</p>
                        </div>
                        <div class="mt-3">
                            <span class="badge bg-warning text-dark">
                                <i class="fas fa-exclamation-triangle"></i> No Image Available
                            </span>
                        </div>
                    `;
                }
                
                detailsHtml += `
                                </td>
                            </tr>
                        </tbody>
                    </table>
                `;
                
                document.getElementById('transactionModalBody').innerHTML = detailsHtml;
                
                // Build professional action buttons
                let actionsHtml = '';
                if (transaction.status === 'pending') {
                    actionsHtml = `
                        <div class="d-flex gap-2">
                            <a href="approve.php?id=${transaction.id}" 
                               class="btn btn-success btn-lg" 
                               onclick="return confirm('Are you sure you want to approve this transaction? This action cannot be undone.')"
                               style="min-width: 120px;">
                                <i class="fas fa-check-circle me-2"></i> Approve
                            </a>
                            <a href="reject.php?id=${transaction.id}" 
                               class="btn btn-danger btn-lg" 
                               onclick="return confirm('Are you sure you want to reject this transaction? This action cannot be undone.')"
                               style="min-width: 120px;">
                                <i class="fas fa-times-circle me-2"></i> Reject
                            </a>
                        </div>
                    `;
                } else if (transaction.status === 'success') {
                    actionsHtml = `
                        <div class="d-flex align-items-center">
                            <span class="badge bg-success fs-6 me-3">
                                <i class="fas fa-check-circle me-1"></i> Transaction Approved
                            </span>
                            <small class="text-muted">This transaction has been approved and processed</small>
                        </div>
                    `;
                } else if (transaction.status === 'rejected') {
                    actionsHtml = `
                        <div class="d-flex align-items-center">
                            <span class="badge bg-danger fs-6 me-3">
                                <i class="fas fa-times-circle me-1"></i> Transaction Rejected
                            </span>
                            <small class="text-muted">This transaction has been rejected</small>
                        </div>
                    `;
                }
                document.getElementById('transactionActions').innerHTML = actionsHtml;
                
            } else {
                document.getElementById('transactionModalBody').innerHTML = `
                    <div class="text-center py-4">
                        <i class="fas fa-exclamation-triangle text-warning fa-3x mb-3"></i>
                        <p class="text-muted">${data.message || 'Error loading transaction details'}</p>
                    </div>
                `;
                document.getElementById('transactionActions').innerHTML = '';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            console.error('Error details:', error.message);
            document.getElementById('transactionModalBody').innerHTML = `
                <div class="text-center py-4">
                    <i class="fas fa-exclamation-triangle text-danger fa-3x mb-3"></i>
                    <p class="text-muted">Error loading transaction details: ${error.message}</p>
                    <p class="text-muted">Please check the console for more details.</p>
                </div>
            `;
            document.getElementById('transactionActions').innerHTML = '';
        });
}

function getStatusClass(status) {
    switch (status) {
        case 'pending': return 'badge-pending';
        case 'success': return 'badge-success';
        case 'rejected': return 'badge-rejected';
        default: return 'badge-secondary';
    }
}

function getStatusText(status) {
    switch (status) {
        case 'pending': return 'Pending';
        case 'success': return 'Approved';
        case 'rejected': return 'Rejected';
        default: return 'Unknown';
    }
}

// Desktop Header Functionality
document.addEventListener('DOMContentLoaded', function() {
    // Desktop user dropdown functionality
    const desktopUserBtn = document.getElementById('desktopUserBtn');
    const userDropdownMenu = document.getElementById('userDropdownMenu');
    
    if (desktopUserBtn && userDropdownMenu) {
        desktopUserBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            userDropdownMenu.classList.toggle('show');
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!desktopUserBtn.contains(e.target) && !userDropdownMenu.contains(e.target)) {
                userDropdownMenu.classList.remove('show');
            }
        });
    }
    
    // Desktop header buttons functionality
    const desktopSettingsBtn = document.getElementById('desktopSettingsBtn');
    const desktopNotificationsBtn = document.getElementById('desktopNotificationsBtn');
    
    if (desktopSettingsBtn) {
        desktopSettingsBtn.addEventListener('click', function() {
            window.location.href = 'settings.php';
        });
    }
    
    if (desktopNotificationsBtn) {
        desktopNotificationsBtn.addEventListener('click', function() {
            alert('Notifications functionality coming soon!');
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

// Auto-refresh data every 30 seconds
setInterval(function() {
    // You can add AJAX calls here to refresh data
    console.log('Giftcard data refreshed');
}, 30000);
</script>

<?php include '../includes/footer.php'; ?> 