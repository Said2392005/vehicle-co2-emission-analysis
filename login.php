<?php
/**
 * Login & Registration Page
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Auth.php';

$auth = new Auth();
$error = '';
$success = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'login') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        $result = $auth->login($username, $password);
        
        if ($result['success']) {
            header('Location: ?page=dashboard');
            exit;
        } else {
            $error = $result['message'];
        }
    } 
    elseif (isset($_POST['action']) && $_POST['action'] === 'register') {
        $username = trim($_POST['reg_username'] ?? '');
        $email = trim($_POST['reg_email'] ?? '');
        $password = $_POST['reg_password'] ?? '';
        $confirm_password = $_POST['reg_confirm_password'] ?? '';
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        
        // Validate
        if (empty($username) || empty($email) || empty($password) || empty($first_name) || empty($last_name)) {
            $error = 'All fields are required';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match';
        } else {
            $result = $auth->register($username, $email, $password, $first_name, $last_name, 3); // Role 3 = Intern
            
            if ($result['success']) {
                $success = 'Registration successful! Please log in.';
            } else {
                $error = $result['message'];
            }
        }
    }
}

// If already logged in, redirect
if ($auth->isAuthenticated()) {
    header('Location: ?page=dashboard');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Vehicle Emission Assessment System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .auth-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            overflow: hidden;
            max-width: 900px;
            width: 100%;
        }
        
        .auth-row {
            display: flex;
            min-height: 600px;
        }
        
        .auth-left {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            flex: 1;
        }
        
        .auth-right {
            padding: 40px;
            flex: 1;
            overflow-y: auto;
        }
        
        .auth-logo {
            font-size: 2.5rem;
            margin-bottom: 20px;
        }
        
        .auth-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .auth-subtitle {
            font-size: 0.95rem;
            opacity: 0.9;
            margin-bottom: 20px;
        }
        
        .auth-features {
            margin-top: 40px;
        }
        
        .auth-feature {
            margin-bottom: 15px;
            display: flex;
            gap: 10px;
        }
        
        .auth-feature i {
            font-size: 1.2rem;
            flex-shrink: 0;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        
        .form-control {
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 10px 15px;
            font-size: 0.95rem;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 10px 20px;
            font-weight: 600;
            border-radius: 5px;
            width: 100%;
            cursor: pointer;
        }
        
        .btn-primary:hover {
            opacity: 0.9;
            color: white;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .nav-tabs {
            border-bottom: 2px solid #eee;
            margin-bottom: 30px;
        }
        
        .nav-link {
            color: #666;
            border: none;
            padding: 10px 20px;
            font-weight: 600;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
        }
        
        .nav-link.active {
            color: #667eea;
            border-bottom-color: #667eea;
        }
        
        .alert {
            border-radius: 5px;
            margin-bottom: 20px;
            border: none;
        }
        
        @media (max-width: 768px) {
            .auth-row {
                flex-direction: column;
                min-height: auto;
            }
            
            .auth-left {
                padding: 30px;
                text-align: center;
            }
            
            .auth-title {
                font-size: 1.5rem;
            }
            
            .auth-features {
                margin-top: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-row">
            <!-- Left Panel -->
            <div class="auth-left">
                <div class="auth-logo">🚗</div>
                <div class="auth-title">Emission Assessment</div>
                <div class="auth-subtitle">Enterprise-Grade System</div>
                
                <div class="auth-features">
                    <div class="auth-feature">
                        <i class="fas fa-brain"></i>
                        <div>
                            <strong>AI-Powered Predictions</strong>
                            <div style="font-size: 0.85rem; opacity: 0.8;">97.5% accuracy with Random Forest ML</div>
                        </div>
                    </div>
                    
                    <div class="auth-feature">
                        <i class="fas fa-shield-alt"></i>
                        <div>
                            <strong>Compliance Tracking</strong>
                            <div style="font-size: 0.85rem; opacity: 0.8;">CARB, EU6d, EPA standards</div>
                        </div>
                    </div>
                    
                    <div class="auth-feature">
                        <i class="fas fa-file-pdf"></i>
                        <div>
                            <strong>Professional Reports</strong>
                            <div style="font-size: 0.85rem; opacity: 0.8;">Generate HTML & PDF assessments</div>
                        </div>
                    </div>
                    
                    <div class="auth-feature">
                        <i class="fas fa-users"></i>
                        <div>
                            <strong>Multi-User Roles</strong>
                            <div style="font-size: 0.85rem; opacity: 0.8;">Admin, Engineer, Intern access levels</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Right Panel -->
            <div class="auth-right">
                <?php if ($error): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success" role="alert">
                        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Tabs Navigation -->
                <ul class="nav nav-tabs" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active" onclick="switchTab('login')">Login</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" onclick="switchTab('register')">Register</button>
                    </li>
                </ul>
                
                <!-- Login Tab -->
                <div id="login" class="tab-content active">
                    <form method="POST">
                        <input type="hidden" name="action" value="login">
                        
                        <div class="form-group">
                            <label class="form-label">Username or Email</label>
                            <input type="text" class="form-control" name="username" required placeholder="Enter your username or email">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" name="password" required placeholder="Enter your password">
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-sign-in-alt"></i> Login
                        </button>
                    </form>
                    
                    <div style="margin-top: 20px; text-align: center; font-size: 0.9rem; color: #666;">
                        Demo Credentials: <br>
                        <strong>Username:</strong> admin | <strong>Password:</strong> admin123
                    </div>
                </div>
                
                <!-- Register Tab -->
                <div id="register" class="tab-content">
                    <form method="POST">
                        <input type="hidden" name="action" value="register">
                        
                        <div class="form-group">
                            <label class="form-label">First Name</label>
                            <input type="text" class="form-control" name="first_name" required placeholder="First name">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Last Name</label>
                            <input type="text" class="form-control" name="last_name" required placeholder="Last name">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="reg_email" required placeholder="Email address">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" name="reg_username" required placeholder="Choose a username">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" name="reg_password" required placeholder="Min. 8 characters">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Confirm Password</label>
                            <input type="password" class="form-control" name="reg_confirm_password" required placeholder="Confirm password">
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-user-plus"></i> Create Account
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function switchTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.nav-link').forEach(el => el.classList.remove('active'));
            
            // Show selected tab
            document.getElementById(tabName).classList.add('active');
            event.target.classList.add('active');
        }
    </script>
</body>
</html>
