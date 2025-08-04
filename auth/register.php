<?php
session_start();
require_once '../config/database.php';

// Redirect if already logged in
if (is_logged_in()) {
    header("Location: ../dashboard/index.php");
    exit();
}

$error = '';
$success = '';
$show_progress = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize_input($_POST['name']);
    $email = sanitize_input($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'Please fill in all fields.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } else {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->fetch()) {
            $error = 'Email address already exists.';
        } else {
            // Create new user
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
            
            if ($stmt->execute([$name, $email, $hashed_password])) {
                $success = 'Registration successful! You can now login.';
                $show_progress = true;
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - TradeHub</title>
    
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
        
        .register-container {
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
            color: var(--accent-blue);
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
            color: var(--accent-blue);
            width: 20px;
        }
        
        .main-content {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        
        .register-card {
            background: var(--white);
            border-radius: 15px;
            box-shadow: var(--shadow);
            padding: 3rem;
            width: 100%;
            max-width: 500px;
        }
        
        .register-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }
        
        .register-header h2 {
            font-size: 2rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }
        
        .register-header p {
            color: var(--text-light);
            font-size: 1rem;
            margin: 0;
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
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 0.2rem rgba(32, 178, 170, 0.25);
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
        
        .btn-register {
            background: var(--accent-blue);
            border: none;
            border-radius: 10px;
            padding: 0.75rem 2rem;
            font-weight: 600;
            font-size: 1rem;
            color: var(--white);
            width: 100%;
            transition: all 0.3s ease;
        }
        
        .btn-register:hover {
            background: #1A9A94;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(32, 178, 170, 0.3);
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
        
        .alert-success {
            background: #D4EDDA;
            color: #155724;
        }
        
        .login-link {
            text-align: center;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid #E9ECEF;
        }
        
        .login-link a {
            color: var(--accent-blue);
            text-decoration: none;
            font-weight: 500;
        }
        
        .login-link a:hover {
            text-decoration: underline;
        }
        
        .password-hint {
            font-size: 0.85rem;
            color: var(--text-light);
            margin-top: 0.5rem;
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
            background: var(--accent-blue);
            width: 0%;
            transition: width 0.3s ease;
        }
        
        .congratulations {
            color: var(--text-dark);
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }
        
        .success-icon {
            font-size: 3rem;
            color: #28a745;
            margin-bottom: 1rem;
        }
        
        @media (max-width: 768px) {
            .register-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                padding: 1.5rem;
            }
            
            .main-content {
                padding: 1rem;
            }
            
            .register-card {
                padding: 2rem;
            }
        }
    </style>
</head>
<body>
    <?php if ($show_progress): ?>
    <div class="progress-container" id="progressContainer">
        <div class="progress-content">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="congratulations">Congratulations!</div>
            <p>Your account has been created successfully!</p>
            <div class="progress-bar">
                <div class="progress-fill" id="progressFill"></div>
            </div>
            <p id="progressText">Setting up your account...</p>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="register-container">
        <div class="sidebar">
            <div class="sidebar-logo">
                <h1><i class="fas fa-exchange-alt"></i></h1>
                <h2>TradeHub</h2>
                <p>Secure Trading Platform</p>
            </div>
            
            <ul class="sidebar-features">
                <li><i class="fas fa-shield-alt"></i> Advanced Security</li>
                <li><i class="fas fa-chart-line"></i> Real-time Analytics</li>
                <li><i class="fas fa-mobile-alt"></i> Mobile Responsive</li>
                <li><i class="fas fa-clock"></i> 24/7 Support</li>
                <li><i class="fas fa-lock"></i> Encrypted Data</li>
            </ul>
        </div>
        
        <div class="main-content">
            <div class="register-card">
                <div class="register-header">
                    <h2>Join TradeHub</h2>
                    <p>Create your account to start trading</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success && !$show_progress): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="name" class="form-label">Full Name</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-user"></i>
                            </span>
                            <input type="text" class="form-control" id="name" name="name" placeholder="Enter your full name" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="email" class="form-label">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-envelope"></i>
                            </span>
                            <input type="email" class="form-control" id="email" name="email" placeholder="Enter your email address" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-lock"></i>
                            </span>
                            <input type="password" class="form-control" id="password" name="password" placeholder="Create a password" required>
                        </div>
                        <div class="password-hint">Password must be at least 6 characters long.</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password" class="form-label">Confirm Password</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-lock"></i>
                            </span>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-register">
                        <i class="fas fa-user-plus me-2"></i>Create Account
                    </button>
                </form>
                
                <div class="login-link">
                    <p class="mb-0">Already have an account? 
                        <a href="login.php">Sign in here</a>
                    </p>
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
                'Setting up your account...',
                'Creating your profile...',
                'Preparing your dashboard...',
                'Almost ready...',
                'Redirecting to login...'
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
                        window.location.href = 'login.php';
                    }, 500);
                }
            }, 50);
        });
    </script>
    <?php endif; ?>
</body>
</html> 