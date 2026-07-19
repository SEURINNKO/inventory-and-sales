<?php
/**
 * Common View Sidebar Navigation
 */

declare(strict_types=1);

$current_page = basename($_SERVER['PHP_SELF']);
$user_role = $_SESSION['role'] ?? 'Sales Staff';
?>
<!-- Sidebar -->
<nav id="sidebar">
    <div class="sidebar-header d-flex align-items-center justify-content-center">
        <i class="fas fa-boxes-stacked fa-2x text-primary me-2"></i>
        <h4>AlphaInv</h4>
    </div>

    <ul class="list-unstyled components">
        <!-- Dashboard Link -->
        <li class="<?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
            <a href="dashboard.php">
                <i class="fas fa-chart-line"></i> Dashboard
            </a>
        </li>

        <!-- POS Terminal Link -->
        <li class="<?php echo $current_page === 'sales.php' && isset($_GET['pos']) ? 'active' : ''; ?>">
            <a href="sales.php?pos=1">
                <i class="fas fa-cash-register"></i> POS Terminal
            </a>
        </li>

        <!-- Sales History Link -->
        <li class="<?php echo $current_page === 'sales.php' && !isset($_GET['pos']) ? 'active' : ''; ?>">
            <a href="sales.php">
                <i class="fas fa-receipt"></i> Sales History
            </a>
        </li>

        <!-- Purchases Link -->
        <li class="<?php echo $current_page === 'purchases.php' ? 'active' : ''; ?>">
            <a href="purchases.php">
                <i class="fas fa-truck-ramp-box"></i> Purchases
            </a>
        </li>

        <!-- Inventory Link -->
        <li class="<?php echo $current_page === 'inventory.php' ? 'active' : ''; ?>">
            <a href="inventory.php">
                <i class="fas fa-warehouse"></i> Inventory Stock
            </a>
        </li>

        <hr class="border-secondary mx-3">

        <!-- Products Link -->
        <li class="<?php echo $current_page === 'products.php' ? 'active' : ''; ?>">
            <a href="products.php">
                <i class="fas fa-box"></i> Products List
            </a>
        </li>

        <!-- Categories Link -->
        <li class="<?php echo $current_page === 'categories.php' ? 'active' : ''; ?>">
            <a href="categories.php">
                <i class="fas fa-tags"></i> Categories
            </a>
        </li>

        <!-- Suppliers Link -->
        <li class="<?php echo $current_page === 'suppliers.php' ? 'active' : ''; ?>">
            <a href="suppliers.php">
                <i class="fas fa-truck-field"></i> Suppliers
            </a>
        </li>

        <!-- Customers Link -->
        <li class="<?php echo $current_page === 'customers.php' ? 'active' : ''; ?>">
            <a href="customers.php">
                <i class="fas fa-users"></i> Customers
            </a>
        </li>

        <!-- Reports Link -->
        <li class="<?php echo $current_page === 'reports.php' ? 'active' : ''; ?>">
            <a href="reports.php">
                <i class="fas fa-file-invoice-dollar"></i> Reports
            </a>
        </li>

        <!-- Administrator Restricted Modules -->
        <?php if ($user_role === 'Administrator'): ?>
            <hr class="border-secondary mx-3">
            
            <li class="<?php echo $current_page === 'users.php' ? 'active' : ''; ?>">
                <a href="users.php">
                    <i class="fas fa-user-shield"></i> User Accounts
                </a>
            </li>

            <li class="<?php echo $current_page === 'settings.php' ? 'active' : ''; ?>">
                <a href="settings.php">
                    <i class="fas fa-sliders"></i> System Settings
                </a>
            </li>
        <?php endif; ?>
    </ul>

    <!-- Quick profile indicator on sidebar bottom -->
    <div class="sidebar-footer p-3 text-center" style="position: absolute; bottom: 0; width: 260px; background: #020617; border-top: 1px solid #1e293b;">
        <small class="d-block text-muted">Logged in as:</small>
        <span class="badge bg-secondary mt-1"><?php echo htmlspecialchars($user_role, ENT_QUOTES, 'UTF-8'); ?></span>
    </div>
</nav>
