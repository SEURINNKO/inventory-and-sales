<?php
/**
 * Common View Header
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/classes/SessionManager.php';
require_once dirname(__DIR__) . '/classes/Authentication.php';
require_once dirname(__DIR__) . '/classes/Utility.php';
require_once dirname(__DIR__) . '/classes/Database.php';

SessionManager::start();

// Redirect to login if user is not authenticated
if (!Authentication::check()) {
    header("Location: login.php");
    exit;
}

// Generate CSRF Token for forms security
$csrfToken = SessionManager::generateCsrfToken();

// Load dynamic store settings if exists
$storeName = DEFAULT_STORE_NAME;
try {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("SELECT `setting_value` FROM `settings` WHERE `setting_key` = 'store_name' LIMIT 1");
    $stmt->execute();
    $fetchedName = $stmt->fetchColumn();
    if ($fetchedName !== false && !empty($fetchedName)) {
        $storeName = $fetchedName;
    }
} catch (Exception $e) {
    // Fallback to DEFAULT
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo $csrfToken; ?>">
    <title><?php echo htmlspecialchars($storeName, ENT_QUOTES, 'UTF-8'); ?> - Management System</title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/style.min.css" rel="stylesheet" integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" crossorigin="anonymous">
    <!-- Bootstrap CSS CDN Fallback (Wait, let's use standard clean Bootstrap CDN) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="wrapper">
    <!-- Include Sidebar Navigation -->
    <?php include_once __DIR__ . '/sidebar.php'; ?>

    <!-- Main Content wrapper -->
    <div id="content">
        
        <!-- Top Navbar -->
        <nav class="navbar navbar-expand-lg main-navbar">
            <div class="container-fluid">
                <button type="button" id="sidebarCollapse" class="btn btn-outline-secondary border-0 me-3">
                    <i class="fas fa-align-left"></i>
                </button>
                
                <span class="navbar-text d-none d-md-inline-block font-weight-bold text-dark fs-5">
                    <?php echo htmlspecialchars($storeName, ENT_QUOTES, 'UTF-8'); ?>
                </span>
                
                <div class="collapse navbar-collapse justify-content-end" id="navbarSupportedContent">
                    <ul class="nav navbar-nav ms-auto align-items-center">
                        <!-- Notifications/Alerts center if stock is low -->
                        <?php
                        $db = Database::getInstance()->getConnection();
                        $stmt = $db->query("SELECT COUNT(*) FROM `products` WHERE `stock_quantity` <= `low_stock_threshold` AND `status` = 'Active'");
                        $lowStockCount = (int)$stmt->fetchColumn();
                        if ($lowStockCount > 0):
                        ?>
                            <li class="nav-item me-3">
                                <a class="nav-link text-warning pulse-warning rounded-circle px-2" href="inventory.php" data-bs-toggle="tooltip" title="<?php echo $lowStockCount; ?> products are low in stock!">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </a>
                            </li>
                        <?php endif; ?>

                        <!-- User Profile Dropdown -->
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center text-dark" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 32px; height: 32px; font-weight: 600;">
                                    <?php echo strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)); ?>
                                </div>
                                <span><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'User', ENT_QUOTES, 'UTF-8'); ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2" aria-labelledby="navbarDropdown">
                                <li><a class="dropdown-item py-2" href="profile.php"><i class="fas fa-user-circle me-2"></i>My Profile</a></li>
                                <li><a class="dropdown-item py-2" href="profile.php#password-section"><i class="fas fa-key me-2"></i>Change Password</a></li>
                                <?php if (($_SESSION['role'] ?? '') === 'Administrator'): ?>
                                    <li><a class="dropdown-item py-2" href="settings.php"><i class="fas fa-cog me-2"></i>System Settings</a></li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item py-2 text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
        
        <!-- Opening Container for Content Body -->
        <div class="content-body">
            <!-- Flash Message display -->
            <?php 
            $errorFlash = SessionManager::getFlash('error');
            $successFlash = SessionManager::getFlash('success');
            if ($errorFlash) {
                echo Utility::renderAlert($errorFlash, 'danger');
            }
            if ($successFlash) {
                echo Utility::renderAlert($successFlash, 'success');
            }
            ?>
