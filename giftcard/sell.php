<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if (!is_logged_in()) {
    header("Location: ../auth/login.php");
    exit();
}

$success = '';
$error = '';

// Get available giftcards
$stmt = $pdo->prepare("SELECT * FROM giftcards WHERE is_active = 1 ORDER BY name");
$stmt->execute();
$giftcards = $stmt->fetchAll();

// Get user's bank accounts
$stmt = $pdo->prepare("SELECT * FROM bank_accounts WHERE user_id = ? AND is_active = 1 ORDER BY is_default DESC, created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$bank_accounts = $stmt->fetchAll();

// Get user's giftcard transaction history
$stmt = $pdo->prepare("
    SELECT t.*, JSON_EXTRACT(t.details, '$.giftcard_name') as giftcard_name,
           JSON_EXTRACT(t.details, '$.rate') as rate,
           JSON_EXTRACT(t.details, '$.description') as description
    FROM transactions t 
    WHERE t.user_id = ? AND t.type = 'giftcard' 
    ORDER BY t.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$transactions = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $giftcard_id = sanitize_input($_POST['giftcard_id'] ?? '');
    $amount = sanitize_input($_POST['amount'] ?? '');
    $description = sanitize_input($_POST['description'] ?? '');
    $bank_account_id = sanitize_input($_POST['bank_account_id'] ?? '');
    
    if (empty($giftcard_id) || empty($amount)) {
        $error = 'Please fill in all required fields.';
    } elseif (!is_numeric($amount) || $amount <= 0) {
        $error = 'Please enter a valid amount.';
    } elseif (empty($bank_account_id)) {
        $error = 'Please select a bank account for payment.';
    } else {
        // Handle file upload
        $image_path = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $file_type = $_FILES['image']['type'];
            
            if (in_array($file_type, $allowed_types)) {
                $upload_dir = '../uploads/giftcards/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $filename = uniqid() . '.' . $file_extension;
                $filepath = $upload_dir . $filename;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $filepath)) {
                    $image_path = 'uploads/giftcards/' . $filename;
                } else {
                    $error = 'Failed to upload image.';
                }
            } else {
                $error = 'Please upload a valid image file (JPEG, PNG, GIF).';
            }
        }
        
        if (empty($error)) {
            // Get giftcard details
            $stmt = $pdo->prepare("SELECT * FROM giftcards WHERE id = ?");
            $stmt->execute([$giftcard_id]);
            $giftcard = $stmt->fetch();
            
            // Verify bank account belongs to user
            $stmt = $pdo->prepare("SELECT * FROM bank_accounts WHERE id = ? AND user_id = ?");
            $stmt->execute([$bank_account_id, $_SESSION['user_id']]);
            $bank_account = $stmt->fetch();
            
            if ($giftcard && $bank_account) {
                // Calculate rate
                $rate = $giftcard['rate'];
                $total_amount = $amount * $rate;
                
                // Create transaction
                $details = json_encode([
                    'giftcard_id' => $giftcard_id,
                    'giftcard_name' => $giftcard['name'],
                    'rate' => $rate,
                    'description' => $description,
                    'image_path' => $image_path,
                    'usd_amount' => $amount,
                    'bank_account_name' => $bank_account['account_name'],
                    'bank_account_number' => $bank_account['account_number'],
                    'bank_name' => $bank_account['bank_name']
                ]);
                
                $stmt = $pdo->prepare("INSERT INTO transactions (user_id, type, amount, details, bank_account_id) VALUES (?, 'giftcard', ?, ?, ?)");
                
                if ($stmt->execute([$_SESSION['user_id'], $total_amount, $details, $bank_account_id])) {
                    $success = 'Giftcard trade submitted successfully. Status: Awaiting Approval.';
                    // Refresh transactions list
                    $stmt = $pdo->prepare("
                        SELECT t.*, JSON_EXTRACT(t.details, '$.giftcard_name') as giftcard_name,
                               JSON_EXTRACT(t.details, '$.rate') as rate,
                               JSON_EXTRACT(t.details, '$.description') as description
                        FROM transactions t 
                        WHERE t.user_id = ? AND t.type = 'giftcard' 
                        ORDER BY t.created_at DESC
                    ");
                    $stmt->execute([$_SESSION['user_id']]);
                    $transactions = $stmt->fetchAll();
                } else {
                    $error = 'Failed to submit trade. Please try again.';
                }
            } else {
                $error = 'Invalid giftcard or bank account selected.';
            }
        }
    }
}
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
    border-right: 1px solid #dee2e6;
    transition: transform 0.3s ease;
    z-index: 1001;
    position: relative;
    box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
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
    border-bottom: 1px solid #dee2e6;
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

.support-link {
    margin-top: auto;
    padding-top: 2rem;
    border-top: 1px solid #dee2e6;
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
    border-bottom: 1px solid #dee2e6;
    margin-bottom: 2rem;
    border-radius: 12px;
    position: relative;
    z-index: 999;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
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
/* Giftcard Specific Styling */
.giftcard-item {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
    border: 1px solid #dee2e6 !important;
    overflow: hidden;
    border-radius: 16px !important;
    color: #212529;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.giftcard-item:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 24px rgba(14, 34, 56, 0.15) !important;
    border-color: #0e2238 !important;
}

.giftcard-item::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: #0e2238;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.giftcard-item:hover::before {
    opacity: 1;
}

/* Card Image Container */
.giftcard-icon {
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 1.5rem;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-radius: 12px;
    margin-bottom: 1rem;
    transition: all 0.3s ease;
    min-height: 120px;
}

.giftcard-item:hover .giftcard-icon {
    background: #0e2238;
    transform: scale(1.02);
}

.giftcard-icon img {
    transition: all 0.3s ease;
}

.giftcard-item:hover .giftcard-icon img {
    transform: scale(1.05);
}

.giftcard-icon .fa-gift {
    transition: all 0.3s ease;
    color: #0e2238;
}

.giftcard-item:hover .giftcard-icon .fa-gift {
    transform: scale(1.1);
    color: #ffffff !important;
}

/* Card Title */
.giftcard-item .card-title {
    color: #212529;
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.giftcard-item .card-text {
    color: #6c757d;
    font-size: 0.9rem;
}

.giftcard-item .card-text strong {
    color: #0e2238;
}

.sell-giftcard-btn {
    background: #0e2238;
    border: none;
    color: white;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-weight: 600;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-block;
    cursor: pointer;
}

.sell-giftcard-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0, 212, 255, 0.3);
    color: white;
    text-decoration: none;
}

.sell-giftcard-btn:disabled {
    background: #6c757d;
    color: #adb5bd;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
}

/* Alert Styling */
.alert {
    border-radius: 12px;
    border: none;
    margin-bottom: 1rem;
}

.alert-success {
    background: linear-gradient(135deg, #00ff88, #00cc6a);
    color: #000000;
}

.alert-danger {
    background: linear-gradient(135deg, #ff4757, #ff3742);
    color: #ffffff;
}

.alert-warning {
    background: linear-gradient(135deg, #ffa502, #ff9500);
    color: #000000;
}

.alert-info {
    background: #0e2238;
    color: #ffffff;
}

/* Table Styling */
.table {
    background-color: #ffffff;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.table th {
    background-color: #f8f9fa;
    color: #212529;
    border: none;
    font-weight: 600;
}

.table td {
    color: #495057;
    border-color: #dee2e6;
}

.table tbody tr:hover {
    background-color: #f8f9fa;
}

/* Badge Styling */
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

/* Modal Styling */
.modal-content {
    background-color: #ffffff;
    border: 1px solid #dee2e6;
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
}

.modal-header {
    background: #0e2238;
    border-bottom: 1px solid #dee2e6;
    border-radius: 12px 12px 0 0;
}

.modal-title {
    color: #ffffff;
}

.btn-close-white {
    filter: invert(1);
}

.modal-body {
    color: #212529;
}

.form-label {
    color: #212529;
    font-weight: 600;
}

.form-control, .form-select {
    background-color: #ffffff;
    border: 1px solid #dee2e6;
    color: #495057;
    border-radius: 8px;
}

.form-control:focus, .form-select:focus {
    background-color: #ffffff;
    border-color: #0e2238;
    color: #495057;
    box-shadow: 0 0 0 0.2rem rgba(14, 34, 56, 0.25);
}

.input-group-text {
    background-color: #f8f9fa;
    border: 1px solid #dee2e6;
    color: #6c757d;
}

/* Responsive Design */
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
    
    .mobile-menu-btn {
        display: block !important;
        position: relative;
        z-index: 1000;
        background-color: #0e2238;
        border: 1px solid #dee2e6;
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
        background-color: #dee2e6;
        transform: scale(0.95);
    }
    
    .giftcard-icon {
        padding: 1rem;
        min-height: 100px;
    }
    
    .giftcard-item .card-title {
        font-size: 1rem;
    }
    
    .sell-giftcard-btn {
        padding: 0.4rem 1rem;
        font-size: 0.8rem;
    }
}

.giftcard-item:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 24px rgba(0, 212, 255, 0.2) !important;
    border-color: rgba(0, 212, 255, 0.2) !important;
}

.giftcard-item::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: #0e2238;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.giftcard-item:hover::before {
    opacity: 1;
}

/* Card Image Container */
.giftcard-icon {
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 1.5rem;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-radius: 12px;
    margin-bottom: 1rem;
    transition: all 0.3s ease;
    min-height: 120px;
}

.giftcard-item:hover .giftcard-icon {
    background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
    transform: scale(1.02);
}

.giftcard-icon img {
    transition: all 0.3s ease;
}

.giftcard-item:hover .giftcard-icon img {
    transform: scale(1.05);
}

.giftcard-icon .fa-gift {
    transition: all 0.3s ease;
}

.giftcard-item:hover .giftcard-icon .fa-gift {
    transform: scale(1.1);
    color: #0e2238 !important;
}

/* Card Title */
.giftcard-item .card-title {
    font-size: 1.1rem;
    font-weight: 700;
    color: #212529;
    margin-bottom: 1rem;
    line-height: 1.3;
}

/* Rate Display */
.giftcard-item .card-text {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-radius: 12px;
    padding: 1rem;
    margin: 1rem 0;
    border: 1px solid rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
}

.giftcard-item:hover .card-text {
    background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
    border-color: rgba(0, 212, 255, 0.2);
    transform: scale(1.02);
}

.giftcard-item .card-text strong {
    color: #0e2238;
    font-size: 1.1rem;
    font-weight: 700;
}

/* Sell Button */
.sell-giftcard-btn {
    transition: all 0.3s ease;
    font-weight: 600;
    font-size: 0.875rem;
    border-width: 2px;
    border-radius: 25px !important;
    padding: 0.5rem 1.5rem;
    background: #0e2238;
    border-color: #0e2238;
    color: white;
    box-shadow: 0 4px 8px rgba(14, 34, 56, 0.3);
}

.sell-giftcard-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 12px rgba(14, 34, 56, 0.4);
    background: #0e2238;
    border-color: #0e2238;
    color: white;
}

.sell-giftcard-btn:disabled {
    background: linear-gradient(135deg, #6c757d, #5a6268);
    border-color: #6c757d;
    box-shadow: none;
    transform: none;
    opacity: 0.6;
}

/* Card Body */
.giftcard-item .card-body {
    padding: 1.5rem;
    text-align: center;
    position: relative;
}

/* Loading animation for cards */
@keyframes cardFadeIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.giftcard-item {
    animation: cardFadeIn 0.6s ease-out;
}

/* Stagger animation for multiple cards */
.giftcard-item:nth-child(1) { animation-delay: 0.1s; }
.giftcard-item:nth-child(2) { animation-delay: 0.2s; }
.giftcard-item:nth-child(3) { animation-delay: 0.3s; }
.giftcard-item:nth-child(4) { animation-delay: 0.4s; }
.giftcard-item:nth-child(5) { animation-delay: 0.5s; }
.giftcard-item:nth-child(6) { animation-delay: 0.6s; }

/* Responsive adjustments */
@media (max-width: 768px) {
    .giftcard-item {
        margin-bottom: 1rem;
    }
    
    .giftcard-item .card-body {
        padding: 1rem;
    }
    
    .giftcard-icon {
        padding: 1rem;
        min-height: 100px;
    }
    
    .giftcard-item .card-title {
        font-size: 1rem;
    }
    
    .sell-giftcard-btn {
        padding: 0.4rem 1rem;
        font-size: 0.8rem;
    }
}

/* Enhanced alert styling */
.alert-warning {
    background: linear-gradient(135deg, #fff3cd, #ffeaa7);
    border: 1px solid #ffeaa7;
    border-radius: 12px;
    box-shadow: 0 4px 8px rgba(255, 193, 7, 0.1);
}

.alert-warning .alert-link {
    color: #856404;
    font-weight: 600;
    text-decoration: none;
}

.alert-warning .alert-link:hover {
    text-decoration: underline;
}

/* Card grid improvements */
.row.g-4 {
    margin: 0 -0.75rem;
}

.row.g-4 > [class*="col-"] {
    padding: 0 0.75rem;
}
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
                <a href="../dashboard/index.php" class="nav-link">
                    <i class="fas fa-home nav-icon"></i>
                    <span class="nav-text">Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="sell.php" class="nav-link active">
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
                <a href="../dashboard/transactions.php" class="nav-link">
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
                <a href="../dashboard/profile.php" class="nav-link">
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
            <a href="../dashboard/support.php" class="nav-link">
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
                        <a href="../dashboard/profile.php" class="dropdown-item">
                            <i class="fas fa-user"></i>
                            <span>Profile</span>
                        </a>
                        <a href="../dashboard/settings.php" class="dropdown-item">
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
        
        <!-- Page Title -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-gift me-2"></i>Sell Giftcard</h2>
        </div>
            
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Bank Account Warning -->
            <?php if (empty($bank_accounts)): ?>
                <div class="alert alert-warning alert-dismissible fade show">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>No Bank Account Found!</strong> You need to add a bank account to receive payments. 
                    <a href="../bank-accounts/" class="alert-link">Add Bank Account</a>
                </div>
            <?php endif; ?>
            
            <!-- Available Giftcards -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-list me-2"></i>Available Giftcards</h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-4">
                                <?php foreach ($giftcards as $giftcard): ?>
                                    <div class="col-6 col-md-4 col-lg-3">
                                        <div class="card h-100 giftcard-item shadow-sm border-0">
                                            <div class="card-body text-center">
                                                <div class="giftcard-icon mb-3">
                                                    <?php if ($giftcard['image']): ?>
                                                        <img src="../<?php echo htmlspecialchars($giftcard['image']); ?>" 
                                                             alt="<?php echo htmlspecialchars($giftcard['name']); ?>" 
                                                             class="img-fluid" style="max-height: 80px;">
                                                    <?php else: ?>
                                                        <i class="fas fa-gift fa-3x text-primary"></i>
                                                    <?php endif; ?>
                                                </div>
                                                <h6 class="card-title"><?php echo htmlspecialchars($giftcard['name']); ?></h6>
                                                <p class="card-text">
                                                    <strong>Rate:</strong> ₦<?php echo number_format($giftcard['rate'], 2); ?><br>
                                                    <small class="text-muted">per $1 USD</small>
                                                </p>
                                                <button class="btn sell-giftcard-btn" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#sellGiftcardModal"
                                                        data-giftcard-id="<?php echo $giftcard['id']; ?>"
                                                        data-giftcard-name="<?php echo htmlspecialchars($giftcard['name']); ?>"
                                                        data-giftcard-rate="<?php echo $giftcard['rate']; ?>"
                                                        data-giftcard-image="<?php echo htmlspecialchars($giftcard['image'] ?? ''); ?>"
                                                        <?php echo empty($bank_accounts) ? 'disabled' : ''; ?>>
                                                    <i class="fas fa-sell me-1"></i>Sell Giftcard
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Transaction History -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-history me-2"></i>Transaction History</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($transactions)): ?>
                                <div class="text-center text-muted py-4">
                                    <i class="fas fa-inbox fa-3x mb-3"></i>
                                    <p>No giftcard transactions yet. Start by selling a giftcard above!</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Giftcard</th>
                                                <th>Amount (USD)</th>
                                                <th>Rate</th>
                                                <th>Amount to Receive</th>
                                                <th>Bank Account</th>
                                                <th>Status</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($transactions as $transaction): ?>
                                                <?php 
                                                $details = json_decode($transaction['details'], true);
                                                $usd_amount = $details['usd_amount'] ?? 0;
                                                $rate = $details['rate'] ?? 0;
                                                $giftcard_name = $details['giftcard_name'] ?? 'Unknown';
                                                $bank_account_name = $details['bank_account_name'] ?? 'Not specified';
                                                $bank_name = $details['bank_name'] ?? '';
                                                ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($giftcard_name); ?></strong>
                                                    </td>
                                                    <td>$<?php echo number_format($usd_amount, 2); ?></td>
                                                    <td>₦<?php echo number_format($rate, 2); ?></td>
                                                    <td>
                                                        <strong class="text-primary">
                                                            ₦<?php echo number_format($transaction['amount'], 2); ?>
                                                        </strong>
                                                    </td>
                                                    <td>
                                                        <small>
                                                            <strong><?php echo htmlspecialchars($bank_account_name); ?></strong><br>
                                                            <span class="text-muted"><?php echo htmlspecialchars($bank_name); ?></span>
                                                        </small>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $status_class = '';
                                                        $status_text = '';
                                                        switch ($transaction['status']) {
                                                            case 'pending':
                                                                $status_class = 'badge-pending';
                                                                $status_text = 'Awaiting Approval';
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
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced Sell Giftcard Modal -->
<div class="modal fade" id="sellGiftcardModal" tabindex="-1" aria-labelledby="sellGiftcardModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="sellGiftcardModalLabel">
                    <i class="fas fa-gift me-2"></i>Sell Giftcard
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data" id="sellGiftcardForm">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-8">
                            <input type="hidden" name="giftcard_id" id="modal_giftcard_id">
                            
                            <!-- Card Image Display -->
                            <div class="text-center mb-4">
                                <div id="modal_card_image" class="mb-3">
                                    <img id="giftcard_image" src="" alt="Giftcard" class="img-fluid rounded" style="max-height: 120px; display: none;">
                                    <div id="giftcard_placeholder" class="text-muted">
                                        <i class="fas fa-gift fa-4x"></i>
                                    </div>
                                </div>
                                <h4 id="modal_card_name" class="text-primary mb-0"></h4>
                            </div>
                            
                            <!-- Exchange Rate Display -->
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Exchange Rate</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light">₦</span>
                                        <input type="text" class="form-control fw-bold" id="modal_rate" readonly>
                                        <span class="input-group-text bg-light">per $1 USD</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Amount to Sell (USD)</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light">$</span>
                                        <input type="number" class="form-control" id="modal_amount" name="amount" step="0.01" min="1" required placeholder="Enter amount">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Amount Expected Calculation -->
                            <div class="alert alert-info mb-3">
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Rate:</strong> <span id="display_rate">₦0.00</span>
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Amount Expected:</strong> <span id="display_amount_expected" class="text-primary fw-bold">₦0.00</span>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <small><i class="fas fa-calculator me-1"></i>Formula: Rate × Amount to Sell = Amount to Receive</small>
                                </div>
                            </div>
                            
                            <!-- Bank Account Selection -->
                            <div class="mb-3">
                                <label for="bank_account_id" class="form-label fw-bold">Select Bank Account for Payment *</label>
                                <select class="form-select" id="bank_account_id" name="bank_account_id" required>
                                    <option value="">Choose your bank account</option>
                                    <?php if (empty($bank_accounts)): ?>
                                        <option value="" disabled>No bank accounts available</option>
                                    <?php else: ?>
                                        <?php foreach ($bank_accounts as $account): ?>
                                            <option value="<?php echo $account['id']; ?>" <?php echo $account['is_default'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($account['account_name']); ?> - 
                                                <?php echo htmlspecialchars($account['bank_name']); ?> 
                                                (<?php echo htmlspecialchars($account['account_number']); ?>)
                                                <?php echo $account['is_default'] ? ' - Default' : ''; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                                <small class="text-muted">
                                    <?php if (empty($bank_accounts)): ?>
                                        <span class="text-danger">You need to add a bank account first. <a href="../bank-accounts/" class="alert-link">Add Bank Account</a></span>
                                    <?php else: ?>
                                        Select the bank account where you want to receive your payment
                                    <?php endif; ?>
                                </small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="modal_description" class="form-label">Description (Optional)</label>
                                <textarea class="form-control" id="modal_description" name="description" rows="3" placeholder="Any additional details about your giftcard..."></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="modal_image" class="form-label">Giftcard Image</label>
                                <input type="file" class="form-control" id="modal_image" name="image" accept="image/*">
                                <small class="text-muted">Upload a clear image of your giftcard (optional but recommended)</small>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="card border-primary">
                                <div class="card-header bg-primary text-white">
                                    <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>Important Information</h6>
                                </div>
                                <div class="card-body">
                                    <div class="alert alert-warning mb-3">
                                        <small>
                                            <i class="fas fa-exclamation-triangle me-1"></i>
                                            <strong>Please recheck all details before selling!</strong>
                                        </small>
                                    </div>
                                    
                                    <div class="alert alert-info mb-3">
                                        <small>
                                            <i class="fas fa-clock me-1"></i>
                                            <strong>Status:</strong> Awaiting Approval
                                        </small>
                                    </div>
                                    
                                    <div class="alert alert-success">
                                        <small>
                                            <i class="fas fa-check-circle me-1"></i>
                                            Your payment will be processed after admin approval.
                                        </small>
                                    </div>
                                    
                                    <div class="text-center mt-3">
                                        <button type="submit" class="btn btn-primary btn-lg w-100">
                                            <i class="fas fa-paper-plane me-2"></i>Submit Trade
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Wait for jQuery to be available
function initGiftcardPage() {
    if (typeof jQuery !== 'undefined') {
        $(document).ready(function() {
            console.log('Document ready - initializing giftcard page functionality');
            
            // Mobile menu functionality
            const mobileMenuBtn = document.getElementById('mobileMenuBtn');
            const sidebar = document.getElementById('sidebar');
            const mobileOverlay = document.getElementById('mobileOverlay');
            
            // Toggle mobile menu
            if (mobileMenuBtn) {
                mobileMenuBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    const isOpen = sidebar.classList.contains('mobile-open');
                    if (isOpen) {
                        sidebar.classList.remove('mobile-open');
                        mobileOverlay.classList.remove('active');
                        document.body.style.overflow = '';
                    } else {
                        sidebar.classList.add('mobile-open');
                        mobileOverlay.classList.add('active');
                        document.body.style.overflow = 'hidden';
                    }
                });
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
            
            if (settingsBtn) {
                settingsBtn.addEventListener('click', function() {
                    alert('Settings functionality coming soon!');
                });
            }
            
            if (notificationsBtn) {
                notificationsBtn.addEventListener('click', function() {
                    alert('Notifications functionality coming soon!');
                });
            }
            
            if (userBtn) {
                userBtn.addEventListener('click', function() {
                    console.log('User button clicked');
                    // Show a simple confirmation dialog for mobile
                    if (confirm('What would you like to do?')) {
                        const choice = prompt('Enter 1 for Profile, 2 for Settings, 3 for Logout:');
                        switch(choice) {
                            case '1':
                                window.location.href = '../dashboard/profile.php';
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
            
            if (desktopSettingsBtn) {
                desktopSettingsBtn.addEventListener('click', function() {
                    alert('Settings functionality coming soon!');
                });
            }
            
            if (desktopNotificationsBtn) {
                desktopNotificationsBtn.addEventListener('click', function() {
                    alert('Notifications functionality coming soon!');
                });
            }
            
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
        });
    } else {
        console.error('jQuery is not loaded. Please ensure jQuery is included before this script.');
        // Fallback: try again in 100ms
        setTimeout(initGiftcardPage, 100);
    }
}

// Start initialization
initGiftcardPage();
$(document).ready(function() {
    console.log('Giftcard sell page loaded');
    
    // Check if user has bank accounts
    var hasBankAccounts = <?php echo !empty($bank_accounts) ? 'true' : 'false'; ?>;
    console.log('User has bank accounts:', hasBankAccounts);
    
    // Handle sell giftcard button click
    $(document).on('click', '.sell-giftcard-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        console.log('Sell giftcard button clicked');
        
        var giftcardId = $(this).data('giftcard-id');
        var giftcardName = $(this).data('giftcard-name');
        var giftcardRate = parseFloat($(this).data('giftcard-rate'));
        var giftcardImage = $(this).data('giftcard-image');
        
        console.log('Giftcard data:', {
            id: giftcardId,
            name: giftcardName,
            rate: giftcardRate,
            image: giftcardImage
        });
        
        // Validate data
        if (!giftcardId || !giftcardName || !giftcardRate || isNaN(giftcardRate)) {
            console.error('Invalid giftcard data:', {
                id: giftcardId,
                name: giftcardName,
                rate: giftcardRate
            });
            alert('Error: Invalid giftcard data. Please try again.');
            return;
        }
        
        // Store the original rate for calculations BEFORE form reset
        $('#modal_rate').data('original-rate', giftcardRate);
        
        // Reset form first
        $('#sellGiftcardForm')[0].reset();
        
        // Set modal values AFTER reset
        $('#modal_giftcard_id').val(giftcardId);
        $('#modal_card_name').text(giftcardName);
        
        // Format and set the rate properly
        var formattedRate = giftcardRate.toLocaleString('en-NG', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        $('#modal_rate').val(formattedRate);
        
        // Update display values
        $('#display_rate').text('₦' + formattedRate);
        $('#display_amount_expected').text('₦0.00');
        
        console.log('Rate setup:', {
            originalRate: giftcardRate,
            formattedRate: formattedRate,
            parsedRate: giftcardRate
        });
        
        // Verify elements are populated
        console.log('Modal elements verification:', {
            giftcardId: $('#modal_giftcard_id').val(),
            cardName: $('#modal_card_name').text(),
            rateInput: $('#modal_rate').val(),
            displayRate: $('#display_rate').text(),
            displayAmount: $('#display_amount_expected').text()
        });
        
        // Handle card image
        if (giftcardImage && giftcardImage.trim() !== '') {
            $('#giftcard_image').attr('src', '../' + giftcardImage).show();
            $('#giftcard_placeholder').hide();
        } else {
            $('#giftcard_image').hide();
            $('#giftcard_placeholder').show();
        }
        
        // Update modal title
        $('#sellGiftcardModalLabel').html('<i class="fas fa-gift me-2"></i>Sell ' + giftcardName);
        
        // Show the modal
        $('#sellGiftcardModal').modal('show');
        
        // Focus on amount input after modal is shown
        setTimeout(function() {
            $('#modal_amount').focus();
        }, 500);
    });
    
    // Calculate amount to receive immediately when user types
    $(document).on('input keyup change', '#modal_amount', function() {
        var amount = parseFloat($(this).val()) || 0;
        var rate = $('#modal_rate').data('original-rate') || 0;
        
        console.log('Amount calculation:', {
            amount: amount,
            rate: rate,
            rateElement: $('#modal_rate').data('original-rate'),
            inputValue: $(this).val()
        });
        
        var amountReceive = amount * rate;
        
        $('#display_amount_expected').text('₦' + amountReceive.toLocaleString('en-NG', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }));
        
        console.log('Calculated amount:', amountReceive);
    });
    
    // Form validation before submission
    $('#sellGiftcardForm').on('submit', function(e) {
        var bankAccountId = $('#bank_account_id').val();
        var amount = $('#modal_amount').val();
        
        console.log('Form submission - Bank Account ID:', bankAccountId, 'Amount:', amount);
        
        if (!bankAccountId) {
            e.preventDefault();
            alert('Please select a bank account for payment.');
            $('#bank_account_id').focus();
            return false;
        }
        
        if (!amount || parseFloat(amount) <= 0) {
            e.preventDefault();
            alert('Please enter a valid amount to sell.');
            $('#modal_amount').focus();
            return false;
        }
        
        // Show loading state
        $('button[type="submit"]').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Submitting...');
    });
    
    // Auto-hide alerts after 5 seconds (excluding modal alerts)
    setTimeout(function() {
        $('.alert').not('#sellGiftcardModal .alert').fadeOut();
    }, 5000);
    
    // Log all giftcard buttons for debugging
    console.log('Found giftcard buttons:', $('.sell-giftcard-btn').length);
    $('.sell-giftcard-btn').each(function(index) {
        console.log('Button', index + 1, ':', {
            id: $(this).data('giftcard-id'),
            name: $(this).data('giftcard-name'),
            rate: $(this).data('giftcard-rate'),
            image: $(this).data('giftcard-image')
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?> 