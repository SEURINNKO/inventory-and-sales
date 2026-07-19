<?php
/**
 * User Login Page
 */

declare(strict_types=1);

require_once __DIR__ . '/classes/SessionManager.php';
require_once __DIR__ . '/classes/Authentication.php';
require_once __DIR__ . '/classes/Utility.php';
require_once __DIR__ . '/controllers/AuthController.php';

SessionManager::start();

// Redirect if already authenticated
if (Authentication::check()) {
    Utility::redirect('dashboard.php');
}

// Process POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $authController = new AuthController();
    $authController->handleLogin();
}

$csrfToken = SessionManager::generateCsrfToken();
$errors = $_SESSION['errors'] ?? [];
$errorMsg = SessionManager::getFlash('error');
$successMsg = SessionManager::getFlash('success');
unset($_SESSION['errors']); // Clean errors for next request
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Inventory & Sales System</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.3);
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            width: 100%;
            max-width: 420px;
            padding: 10px;
        }
        .login-header {
            text-align: center;
            padding: 20px 0 10px 0;
        }
        .login-header i {
            color: #2563eb;
            margin-bottom: 12px;
        }
        .btn-primary {
            background-color: #2563eb;
            border-color: #2563eb;
            padding: 12px;
            font-weight: 600;
            border-radius: 8px;
        }
        .btn-primary:hover {
            background-color: #1d4ed8;
            border-color: #1d4ed8;
        }
        .form-control {
            border-radius: 8px;
            padding: 12px;
        }
        .form-label {
            font-weight: 500;
            color: #475569;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="d-flex justify-content-center">
        <div class="card login-card">
            <div class="card-body p-4">
                
                <div class="login-header">
                    <i class="fas fa-boxes-stacked fa-3x"></i>
                    <h3 class="fw-bold text-dark">Welcome Back</h3>
                    <p class="text-muted">Log in to manage your inventory and sales</p>
                </div>

                <!-- Display Flash Alerts -->
                <?php 
                if ($errorMsg) {
                    echo Utility::renderAlert($errorMsg, 'danger');
                }
                if ($successMsg) {
                    echo Utility::renderAlert($successMsg, 'success');
                }
                ?>

                <!-- Login Form -->
                <form action="login.php" method="POST">
                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">

                    <!-- Username field -->
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0"><i class="text-muted fas fa-user"></i></span>
                            <input type="text" class="form-control border-start-0 <?php echo isset($errors['username']) ? 'is-invalid' : ''; ?>" id="username" name="username" placeholder="Enter username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username'], ENT_QUOTES, 'UTF-8') : ''; ?>" required autocomplete="off">
                            <?php if (isset($errors['username'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['username']; ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Password field -->
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0"><i class="text-muted fas fa-lock"></i></span>
                            <input type="password" class="form-control border-start-0 <?php echo isset($errors['password']) ? 'is-invalid' : ''; ?>" id="password" name="password" placeholder="Enter password" required>
                            <?php if (isset($errors['password'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['password']; ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Remember me Checkbox -->
                    <div class="mb-4 d-flex justify-content-between align-items-center">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="remember_me" name="remember_me">
                            <label class="form-check-label text-muted" for="remember_me">Remember Me</label>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="fas fa-sign-in-alt me-2"></i>Log In
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>

<!-- Bootstrap Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
