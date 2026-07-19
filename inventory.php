<?php
/**
 * Inventory Stock Levels & Adjustments Management
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/models/Inventory.php';

$db = Database::getInstance()->getConnection();

// Process manual adjustments POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'adjust') {
    // Validate CSRF
    $token = $_POST['csrf_token'] ?? '';
    if (!SessionManager::verifyCsrfToken($token)) {
        SessionManager::setFlash('error', 'Security check failed. Invalid CSRF token.');
        Utility::redirect('inventory.php');
    }

    $productId = (int)($_POST['product_id'] ?? 0);
    $type = $_POST['type'] ?? 'Adjustment';
    $qty = (int)($_POST['quantity'] ?? 0);
    $reason = trim($_POST['reason'] ?? '');

    $validator = new Validator($_POST);
    $validator->required('product_id', 'Product is required.')
              ->required('type', 'Adjustment type is required.')
              ->integer('quantity', 'Quantity must be an integer.')
              ->positive('quantity')
              ->required('reason', 'Reason is required.');

    if (!$validator->isValid()) {
        $_SESSION['errors'] = $validator->getErrors();
        Utility::redirect('inventory.php');
    }

    // Attempt to log transaction
    $userId = (int)($_SESSION['user_id'] ?? 0);
    if (Inventory::logAdjustment($productId, $userId, $type, $qty, $reason)) {
        SessionManager::setFlash('success', 'Stock level adjusted successfully.');
    } else {
        SessionManager::setFlash('error', 'Unable to adjust stock level. Check product availability.');
    }
    Utility::redirect('inventory.php');
}

// Toggle filters
$lowStockOnly = isset($_GET['low_stock']) && $_GET['low_stock'] === '1';
$tab = $_GET['tab'] ?? 'list'; // 'list' or 'logs'

// Search and category filters
$search = trim($_GET['search'] ?? '');

// Pagination
$limit = 10;
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Load statistics
$stmt = $db->query("SELECT COUNT(*) FROM `products` WHERE `status` = 'Active'");
$totalActiveProducts = (int)$stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) FROM `products` WHERE `stock_quantity` <= `low_stock_threshold` AND `status` = 'Active'");
$totalLowStockCount = (int)$stmt->fetchColumn();

// Compile Product list query based on filters
if ($tab === 'logs') {
    // ---------------------------------
    // LOGS VIEW
    // ---------------------------------
    $countQuery = "SELECT COUNT(*) FROM `inventory_adjustments`";
    $listQuery = "SELECT a.*, p.`name` as product_name, p.`sku`, u.`username` 
                  FROM `inventory_adjustments` a 
                  JOIN `products` p ON a.`product_id` = p.`id` 
                  JOIN `users` u ON a.`user_id` = u.`id` 
                  ORDER BY a.`id` DESC LIMIT :limit OFFSET :offset";

    $countStmt = $db->query($countQuery);
    $totalRecords = (int)$countStmt->fetchColumn();
    $totalPages = (int)ceil($totalRecords / $limit);

    $listStmt = $db->prepare($listQuery);
    $listStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $listStmt->execute();
    $logs = $listStmt->fetchAll();
} else {
    // ---------------------------------
    // INVENTORY STOCK LIST VIEW
    // ---------------------------------
    $whereClauses = [];
    $params = [];

    if ($lowStockOnly) {
        $whereClauses[] = "p.`stock_quantity` <= p.`low_stock_threshold` AND p.`status` = 'Active'";
    }
    if (!empty($search)) {
        $whereClauses[] = "(p.`name` LIKE :search OR p.`sku` LIKE :search)";
        $params[':search'] = '%' . $search . '%';
    }

    $whereString = !empty($whereClauses) ? "WHERE " . implode(" AND ", $whereClauses) : "";

    $countQuery = "SELECT COUNT(*) FROM `products` p {$whereString}";
    $countStmt = $db->prepare($countQuery);
    foreach ($params as $key => $val) {
        $countStmt->bindValue($key, $val);
    }
    $countStmt->execute();
    $totalRecords = (int)$countStmt->fetchColumn();
    $totalPages = (int)ceil($totalRecords / $limit);

    $listQuery = "SELECT p.*, c.`name` as category_name 
                  FROM `products` p 
                  JOIN `categories` c ON p.`category_id` = c.`id` 
                  {$whereString} 
                  ORDER BY p.`stock_quantity` ASC LIMIT :limit OFFSET :offset";

    $listStmt = $db->prepare($listQuery);
    foreach ($params as $key => $val) {
        $listStmt->bindValue($key, $val);
    }
    $listStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $listStmt->execute();
    $products = $listStmt->fetchAll();

    // Fetch active products list for manual adjustment modal selection
    $adjustProducts = $db->query("SELECT `id`, `name`, `sku`, `stock_quantity` FROM `products` WHERE `status` = 'Active' ORDER BY `name` ASC")->fetchAll();
}

$errors = $_SESSION['errors'] ?? [];
unset($_SESSION['errors']);
?>

<!-- Title Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="h3 mb-0 text-dark fw-bold"><i class="fas fa-warehouse text-primary me-2"></i>Inventory Management</h2>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#adjustStockModal">
        <i class="fas fa-sliders me-2"></i>Adjust Stock Level
    </button>
</div>

<!-- Tabs -->
<ul class="nav nav-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link <?php echo $tab === 'list' ? 'active font-weight-bold text-primary' : 'text-muted'; ?>" href="inventory.php?tab=list">
            <i class="fas fa-boxes-stacked me-1"></i>Stock Levels List
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $tab === 'logs' ? 'active font-weight-bold text-primary' : 'text-muted'; ?>" href="inventory.php?tab=logs">
            <i class="fas fa-history-time me-1"></i>Audit Adjustment Logs
        </a>
    </li>
</ul>

<?php if ($tab === 'list'): ?>
    <!-- KPI alert statistics -->
    <div class="row g-3 mb-4 no-print">
        <div class="col-md-6">
            <a href="inventory.php?low_stock=0" class="text-decoration-none">
                <div class="card p-3 bg-white <?php echo !$lowStockOnly ? 'border-primary' : ''; ?>">
                    <div class="d-flex align-items-center">
                        <div class="p-3 bg-light text-primary rounded-3 me-3"><i class="fas fa-box-open fa-2x"></i></div>
                        <div>
                            <h6 class="text-muted mb-0 uppercase small">Total Active Catalog Products</h6>
                            <h4 class="fw-bold mb-0 text-dark"><?php echo $totalActiveProducts; ?></h4>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-6">
            <a href="inventory.php?low_stock=1" class="text-decoration-none">
                <div class="card p-3 bg-white <?php echo $lowStockOnly ? 'border-danger pulse-warning' : ''; ?>">
                    <div class="d-flex align-items-center">
                        <div class="p-3 bg-light text-danger rounded-3 me-3"><i class="fas fa-triangle-exclamation fa-2x"></i></div>
                        <div>
                            <h6 class="text-muted mb-0 uppercase small">Low Stock Alert Flags</h6>
                            <h4 class="fw-bold mb-0 text-danger"><?php echo $totalLowStockCount; ?></h4>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- Filter Controls -->
    <div class="card p-3 mb-4 bg-white">
        <form action="inventory.php" method="GET" class="row g-2 align-items-center">
            <input type="hidden" name="tab" value="list">
            <input type="hidden" name="low_stock" value="<?php echo $lowStockOnly ? '1' : '0'; ?>">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                    <input type="text" class="form-control" name="search" placeholder="Search by name, SKU..." value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-outline-primary w-100">Search</button>
            </div>
            <?php if (!empty($search) || $lowStockOnly): ?>
                <div class="col-md-2">
                    <a href="inventory.php?tab=list" class="btn btn-outline-secondary w-100">Clear</a>
                </div>
            <?php endif; ?>
        </form>
    </div>

    <!-- Stock Levels List table -->
    <div class="card p-3 mb-4 bg-white shadow-sm">
        <?php if (empty($products)): ?>
            <div class="text-center text-muted py-5">No inventory lines found matching parameters.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Product Details</th>
                            <th>Category</th>
                            <th class="text-end">Cost Price</th>
                            <th class="text-end">Selling Price</th>
                            <th class="text-center" style="width: 130px;">Stock Level</th>
                            <th class="text-center" style="width: 150px;">Safe Threshold</th>
                            <th class="text-center" style="width: 140px;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        foreach ($products as $p): 
                            $isLow = (int)$p['stock_quantity'] <= (int)$p['low_stock_threshold'];
                        ?>
                            <tr>
                                <td>
                                    <strong class="text-dark d-block"><?php echo htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <small class="text-muted">SKU: <?php echo htmlspecialchars($p['sku'], ENT_QUOTES, 'UTF-8'); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($p['category_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="text-end"><?php echo Utility::formatCurrency($p['purchase_price']); ?></td>
                                <td class="text-end fw-bold"><?php echo Utility::formatCurrency($p['sale_price']); ?></td>
                                <td class="text-center">
                                    <span class="badge <?php echo $isLow ? 'bg-danger pulse-warning' : 'bg-success'; ?> fs-6">
                                        <?php echo $p['stock_quantity']; ?>
                                    </span>
                                </td>
                                <td class="text-center text-muted fw-bold"><?php echo $p['low_stock_threshold']; ?></td>
                                <td class="text-center">
                                    <?php if ($isLow): ?>
                                        <span class="badge bg-light text-danger border border-danger">Low Stock Alert</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-success border border-success">Safe Level</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <nav class="mt-4">
                    <ul class="pagination justify-content-center">
                        <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                            <a class="page-link" href="inventory.php?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&low_stock=<?php echo $lowStockOnly ? '1' : '0'; ?>&tab=list">Previous</a>
                        </li>
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?php echo $page === $i ? 'active' : ''; ?>">
                                <a class="page-link" href="inventory.php?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&low_stock=<?php echo $lowStockOnly ? '1' : '0'; ?>&tab=list"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                            <a class="page-link" href="inventory.php?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&low_stock=<?php echo $lowStockOnly ? '1' : '0'; ?>&tab=list">Next</a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
<?php else: ?>
    <!-- Adjustment Audit Logs table -->
    <div class="card p-3 mb-4 bg-white shadow-sm">
        <h6 class="fw-bold mb-3 text-muted"><i class="fas fa-list me-2"></i>Adjustment History Logs (Audit Trail)</h6>
        <?php if (empty($logs)): ?>
            <div class="text-center text-muted py-5">No inventory adjustment logs found.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-sm">
                    <thead>
                        <tr class="table-light">
                            <th>Date & Time</th>
                            <th>Product Name</th>
                            <th>SKU</th>
                            <th class="text-center">Adj. Type</th>
                            <th class="text-center">Qty Delta</th>
                            <th>Authorized By</th>
                            <th>Reason Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><small class="text-muted"><?php echo Utility::formatDate($log['created_at']); ?></small></td>
                                <td><strong><?php echo htmlspecialchars($log['product_name'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                                <td><?php echo htmlspecialchars($log['sku'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="text-center">
                                    <span class="badge <?php 
                                        echo $log['type'] === 'Addition' ? 'bg-success' : ($log['type'] === 'Subtraction' ? 'bg-danger' : 'bg-secondary'); 
                                    ?>">
                                        <?php echo $log['type']; ?>
                                    </span>
                                </td>
                                <td class="text-center fw-bold <?php echo $log['type'] === 'Subtraction' ? 'text-danger' : 'text-success'; ?>">
                                    <?php echo $log['type'] === 'Subtraction' ? '-' : '+'; ?><?php echo $log['quantity']; ?>
                                </td>
                                <td><span class="text-dark"><i class="fas fa-user-circle me-1 text-muted"></i><?php echo htmlspecialchars($log['username'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                                <td class="text-muted small"><?php echo htmlspecialchars($log['reason'], ENT_QUOTES, 'UTF-8'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <nav class="mt-4">
                    <ul class="pagination justify-content-center">
                        <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                            <a class="page-link" href="inventory.php?page=<?php echo $page - 1; ?>&tab=logs">Previous</a>
                        </li>
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?php echo $page === $i ? 'active' : ''; ?>">
                                <a class="page-link" href="inventory.php?page=<?php echo $i; ?>&tab=logs"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                            <a class="page-link" href="inventory.php?page=<?php echo $page + 1; ?>&tab=logs">Next</a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
<?php endif; ?>

<!-- ==========================================
     MODALS SECTION
     ========================================== -->

<!-- Adjust Stock Modal -->
<div class="modal fade" id="adjustStockModal" tabindex="-1" aria-labelledby="adjustModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form action="inventory.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="adjust">
                
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold" id="adjustModalLabel">Adjust Inventory Stock</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <!-- Product selection -->
                    <div class="mb-3">
                        <label for="product_id" class="form-label">Product Item *</label>
                        <select class="form-select" id="product_id" name="product_id" required>
                            <option value="">Select Product</option>
                            <?php foreach ($adjustProducts as $ap): ?>
                                <option value="<?php echo $ap['id']; ?>">
                                    <?php echo htmlspecialchars($ap['name'], ENT_QUOTES, 'UTF-8'); ?> (SKU: <?php echo htmlspecialchars($ap['sku'], ENT_QUOTES, 'UTF-8'); ?>, Current: <?php echo $ap['stock_quantity']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Adjustment direction -->
                    <div class="mb-3">
                        <label for="type" class="form-label">Adjustment Type *</label>
                        <select class="form-select" id="type" name="type" required>
                            <option value="Addition">Addition (+) (Restocking / Stock Returns)</option>
                            <option value="Subtraction">Subtraction (-) (Damages / Theft / Write-off)</option>
                            <option value="Adjustment">Direct Correction (+/-) (Physical Audit Adjustments)</option>
                        </select>
                    </div>

                    <!-- Quantity delta -->
                    <div class="mb-3">
                        <label for="quantity" class="form-label">Quantity Changed *</label>
                        <input type="number" class="form-control" id="quantity" name="quantity" min="1" value="1" required>
                    </div>

                    <!-- Reason -->
                    <div class="mb-3">
                        <label for="reason" class="form-label">Adjustment Reason *</label>
                        <textarea class="form-control" id="reason" name="reason" rows="3" required placeholder="e.g. Annual physical count difference correction / Found 2 broken units"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Process Correction</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php 
require_once __DIR__ . '/includes/footer.php';
?>
