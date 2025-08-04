<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../config/database.php';

// Redirect if already logged in as admin
if (is_logged_in() && is_admin()) {
    header("Location: ../admin/index.php");
    exit();
}

$error = '';
$show_progress = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = sanitize_input($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id, name, email, password, role FROM users WHERE email = ? AND role = 'admin'");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                
                $show_progress = true;
            } else {
                $error = 'Invalid admin credentials or insufficient privileges.';
            }
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - TradeHub</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-bg: #F8F9FA;
            --sidebar-bg: #1A2B3C;
            --accent-blue: #20B2AA;
            --admin-accent: #DC3545;
            --text-dark: #2C3E50;
            --text-light: #6C757D;
            --white: #FFFFFF;
            --shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        * {
            font-family: 'Inter', sans-serif;
        }
        
        body {
            background-color: var(--primary-bg);
            margin: 0;
            padding: 0;
            min-height: 100vh;
        }
        
        .admin-login-container {
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: 300px;
            background: var(--sidebar-bg);
            padding: 2rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            color: var(--white);
        }
        
        .sidebar-logo {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .sidebar-logo h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin: 0;
            color: var(--admin-accent);
        }
        
        .sidebar-logo p {
            font-size: 1rem;
            opacity: 0.8;
            margin: 0.5rem 0 0 0;
        }
        
        .sidebar-features {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .sidebar-features li {
            margin: 1rem 0;
            display: flex;
            align-items: center;
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .sidebar-features i {
            margin-right: 0.75rem;
            color: var(--admin-accent);
            width: 20px;
        }
        
        .main-content {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        
        .admin-login-card {
            background: var(--white);
            border-radius: 15px;
            box-shadow: var(--shadow);
            padding: 3rem;
            width: 100%;
            max-width: 450px;
        }
        
        .admin-login-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }
        
        .admin-login-header h2 {
            font-size: 2rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }
        
        .admin-login-header p {
            color: var(--text-light);
            font-size: 1rem;
            margin: 0;
        }
        
        .admin-badge {
            background: var(--admin-accent);
            color: var(--white);
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-left: 0.5rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            font-weight: 500;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }
        
        .form-control {
            border: 2px solid #E9ECEF;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: var(--admin-accent);
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
        }
        
        .input-group-text {
            background: transparent;
            border: 2px solid #E9ECEF;
            border-right: none;
            color: var(--text-light);
        }
        
        .input-group .form-control {
            border-left: none;
        }
        
        .btn-admin-login {
            background: var(--admin-accent);
            border: none;
            border-radius: 10px;
            padding: 0.75rem 2rem;
            font-weight: 600;
            font-size: 1rem;
            color: var(--white);
            width: 100%;
            transition: all 0.3s ease;
        }
        
        .btn-admin-login:hover {
            background: #C82333;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
        }
        
        .alert {
            border-radius: 10px;
            border: none;
            font-weight: 500;
        }
        
        .alert-danger {
            background: #FEE;
            color: #DC3545;
        }
        
        .user-login-link {
            text-align: center;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid #E9ECEF;
        }
        
        .user-login-link a {
            color: var(--accent-blue);
            text-decoration: none;
            font-weight: 500;
        }
        
        .user-login-link a:hover {
            text-decoration: underline;
        }
        
        .demo-credentials {
            text-align: center;
            margin-top: 1.5rem;
            padding: 1rem;
            background: #F8F9FA;
            border-radius: 10px;
            border: 1px solid #E9ECEF;
        }
        
        .demo-credentials small {
            color: var(--text-light);
            font-size: 0.85rem;
        }
        
        .progress-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(26, 43, 60, 0.9);
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .progress-content {
            background: var(--white);
            padding: 3rem;
            border-radius: 15px;
            text-align: center;
            max-width: 400px;
            width: 90%;
            box-shadow: var(--shadow);
        }
        
        .progress-bar {
            height: 8px;
            background-color: #E9ECEF;
            border-radius: 4px;
            overflow: hidden;
            margin: 1.5rem 0;
        }
        
        .progress-fill {
            height: 100%;
            background: var(--admin-accent);
            width: 0%;
            transition: width 0.3s ease;
        }
        
        .welcome-text {
            color: var(--text-dark);
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }
        
        .admin-login-icon {
            font-size: 3rem;
            color: var(--admin-accent);
            margin-bottom: 1rem;
        }
        
        @media (max-width: 768px) {
            .admin-login-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                padding: 1.5rem;
            }
            
            .main-content {
                padding: 1rem;
            }
            
            .admin-login-card {
                padding: 2rem;
            }
        }
    </style>
</head>
<body>
    <?php if ($show_progress): ?>
    <div class="progress-container" id="progressContainer">
        <div class="progress-content">
            <div class="admin-login-icon">
                <i class="fas fa-user-shield"></i>
            </div>
            <div class="welcome-text">Admin Access Granted!</div>
            <p>Logging you in to the admin dashboard...</p>
            <div class="progress-bar">
                <div class="progress-fill" id="progressFill"></div>
            </div>
            <p id="progressText">Authenticating...</p>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="admin-login-container">
        <div class="sidebar">
            <div class="sidebar-logo">
                <h1><i class="fas fa-user-shield"></i></h1>
                <h2>TradeHub <span class="admin-badge">ADMIN</span></h2>
                <p>Administrative Control Panel</p>
            </div>
            
            <ul class="sidebar-features">
                <li><i class="fas fa-shield-alt"></i> Advanced Security</li>
                <li><i class="fas fa-chart-line"></i> Analytics Dashboard</li>
                <li><i class="fas fa-users-cog"></i> User Management</li>
                <li><i class="fas fa-cog"></i> System Settings</li>
                <li><i class="fas fa-database"></i> Data Management</li>
            </ul>
        </div>
        
        <div class="main-content">
            <div class="admin-login-card">
                <div class="admin-login-header">
                    <h2>Admin Access</h2>
                    <p>Sign in to access the administrative dashboard</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="email" class="form-label">Admin Email</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-envelope"></i>
                            </span>
                            <input type="email" class="form-control" id="email" name="email" placeholder="Enter admin email" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="password" class="form-label">Admin Password</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-lock"></i>
                            </span>
                            <input type="password" class="form-control" id="password" name="password" placeholder="Enter admin password" required>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-admin-login">
                        <i class="fas fa-user-shield me-2"></i>Admin Sign In
                    </button>
                </form>
                
                
                
                <div class="demo-credentials">
                    <small>
                        <strong>Demo Admin:</strong> admin@tradehub.com / admin123
                    </small>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <?php if ($show_progress): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const progressFill = document.getElementById('progressFill');
            const progressText = document.getElementById('progressText');
            let progress = 0;
            
            const messages = [
                'Authenticating admin...',
                'Loading admin profile...',
                'Preparing admin dashboard...',
                'Almost there...',
                'Welcome to Admin Panel!'
            ];
            
            const interval = setInterval(() => {
                progress += 2;
                progressFill.style.width = progress + '%';
                
                if (progress <= 20) {
                    progressText.textContent = messages[0];
                } else if (progress <= 40) {
                    progressText.textContent = messages[1];
                } else if (progress <= 60) {
                    progressText.textContent = messages[2];
                } else if (progress <= 80) {
                    progressText.textContent = messages[3];
                } else {
                    progressText.textContent = messages[4];
                }
                
                if (progress >= 100) {
                    clearInterval(interval);
                    setTimeout(() => {
                        window.location.href = '../admin/index.php';
                    }, 500);
                }
            }, 50);
        });
    </script>
    <?php endif; ?>
</body>
</html> 