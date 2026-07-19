<?php
/**
 * Products Management Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/controllers/ProductController.php';

// Route action posts
$productController = new ProductController();
$productController->handleRequest();

// Search and category filter
$search = trim($_GET['search'] ?? '');
$catFilter = !empty($_GET['category_id']) ? (int)$_GET['category_id'] : 0;

// Pagination
$limit = 10;
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$db = Database::getInstance()->getConnection();

// Compile list query based on search & filters
$whereClauses = [];
$params = [];

if (!empty($search)) {
    $whereClauses[] = "(`name` LIKE :search OR `sku` LIKE :search OR `barcode` LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}
if ($catFilter > 0) {
    $whereClauses[] = "`category_id` = :category_id";
    $params[':category_id'] = $catFilter;
}

$whereString = !empty($whereClauses) ? "WHERE " . implode(" AND ", $whereClauses) : "";

// Get counts
$countQuery = "SELECT COUNT(*) FROM `products` {$whereString}";
$countStmt = $db->prepare($countQuery);
foreach ($params as $key => $val) {
    $countStmt->bindValue($key, $val);
}
$countStmt->execute();
$totalRecords = (int)$countStmt->fetchColumn();
$totalPages = (int)ceil($totalRecords / $limit);

// Get records list
$listQuery = "SELECT p.*, c.`name` as category_name 
              FROM `products` p 
              JOIN `categories` c ON p.`category_id` = c.`id` 
              {$whereString} 
              ORDER BY p.`id` DESC LIMIT :limit OFFSET :offset";

$listStmt = $db->prepare($listQuery);
foreach ($params as $key => $val) {
    $listStmt->bindValue($key, $val);
}
$listStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$listStmt->execute();
$products = $listStmt->fetchAll();

// Fetch drop-down selectors
$categories = $db->query("SELECT `id`, `name` FROM `categories` ORDER BY `name` ASC")->fetchAll();
$suppliers = $db->query("SELECT `id`, `name` FROM `suppliers` ORDER BY `name` ASC")->fetchAll();
?>

<!-- Title -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="h3 mb-0 text-dark fw-bold"><i class="fas fa-box text-primary me-2"></i>Product Catalog</h2>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">
        <i class="fas fa-plus me-2"></i>Add Product
    </button>
</div>

<!-- Search Controls -->
<div class="card p-3 mb-4 bg-white">
    <form action="products.php" method="GET" class="row g-2 align-items-center">
        <div class="col-md-4">
            <div class="input-group">
                <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                <input type="text" class="form-control" name="search" placeholder="Search by SKU, barcode, name..." value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
            </div>
        </div>
        <div class="col-md-3">
            <select class="form-select" name="category_id">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['id']; ?>" <?php echo $catFilter === (int)$cat['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-outline-primary w-100">Filter</button>
        </div>
        <?php if (!empty($search) || $catFilter > 0): ?>
            <div class="col-md-2">
                <a href="products.php" class="btn btn-outline-secondary w-100">Clear</a>
            </div>
        <?php endif; ?>
    </form>
</div>

<!-- Product Catalog List -->
<div class="card p-3 mb-4 bg-white">
    <?php if (empty($products)): ?>
        <div class="text-center text-muted py-5">No products found in database catalog.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 80px;">Image</th>
                        <th>Product Details</th>
                        <th>Category</th>
                        <th class="text-end">Purch. Price</th>
                        <th class="text-end">Sale Price</th>
                        <th class="text-center">Stock</th>
                        <th>Status</th>
                        <th class="text-center" style="width: 180px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    foreach ($products as $p): 
                        $isLowStock = (int)$p['stock_quantity'] <= (int)$p['low_stock_threshold'];
                    ?>
                        <tr>
                            <td>
                                <?php if (!empty($p['image_path'])): ?>
                                    <img src="<?php echo htmlspecialchars($p['image_path'], ENT_QUOTES, 'UTF-8'); ?>" alt="Product" class="rounded" style="width: 50px; height: 50px; object-fit: cover; border: 1px solid var(--border-color);">
                                <?php else: ?>
                                    <div class="bg-light rounded d-flex align-items-center justify-content-center text-muted border" style="width: 50px; height: 50px;">
                                        <i class="fas fa-image"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong class="text-dark d-block"><?php echo htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                <small class="text-muted d-block">SKU: <?php echo htmlspecialchars($p['sku'], ENT_QUOTES, 'UTF-8'); ?></small>
                                <?php if (!empty($p['barcode'])): ?>
                                    <small class="text-muted d-block"><i class="fas fa-barcode me-1"></i><?php echo htmlspecialchars($p['barcode'], ENT_QUOTES, 'UTF-8'); ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($p['category_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="text-end"><?php echo Utility::formatCurrency($p['purchase_price']); ?></td>
                            <td class="text-end fw-bold"><?php echo Utility::formatCurrency($p['sale_price']); ?></td>
                            <td class="text-center">
                                <span class="badge <?php echo $isLowStock ? 'bg-danger pulse-warning' : 'bg-success'; ?> fs-6">
                                    <?php echo $p['stock_quantity']; ?>
                                </span>
                                <?php if ($isLowStock): ?>
                                    <span class="d-block small text-danger mt-1">Low Stock!</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?php echo $p['status'] === 'Active' ? 'bg-light text-success border border-success' : 'bg-light text-danger border border-danger'; ?>">
                                    <?php echo $p['status']; ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-primary me-1" onclick="editProduct(<?php echo $p['id']; ?>)">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <?php if (($_SESSION['role'] ?? '') === 'Administrator'): ?>
                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteEntity('products.php', <?php echo $p['id']; ?>, 'products.php')">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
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
                        <a class="page-link" href="products.php?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&category_id=<?php echo $catFilter; ?>">Previous</a>
                    </li>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?php echo $page === $i ? 'active' : ''; ?>">
                            <a class="page-link" href="products.php?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category_id=<?php echo $catFilter; ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="products.php?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&category_id=<?php echo $catFilter; ?>">Next</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- ==========================================
     MODALS SECTION
     ========================================== -->

<!-- Add Product Modal -->
<div class="modal fade" id="addProductModal" tabindex="-1" aria-labelledby="addProdLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <form action="products.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="create">
                
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold" id="addProdLabel"><i class="fas fa-plus-circle me-2"></i>Add New Product</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <!-- Product Title / Name -->
                        <div class="col-md-6">
                            <label for="name" class="form-label">Product Name *</label>
                            <input type="text" class="form-control" id="name" name="name" required placeholder="e.g. Cordless Impact Drill">
                        </div>
                        
                        <!-- SKU Code -->
                        <div class="col-md-3">
                            <label for="sku" class="form-label">SKU Code *</label>
                            <input type="text" class="form-control" id="sku" name="sku" required placeholder="e.g. DRILL-M18">
                        </div>
                        
                        <!-- Barcode Field -->
                        <div class="col-md-3">
                            <label for="barcode" class="form-label">Barcode (EAN/UPC)</label>
                            <input type="text" class="form-control" id="barcode" name="barcode" placeholder="e.g. 74211118">
                        </div>

                        <!-- Category Selector -->
                        <div class="col-md-6">
                            <label for="category_id" class="form-label">Category *</label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>">
                                        <?php echo htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Supplier Selector -->
                        <div class="col-md-6">
                            <label for="supplier_id" class="form-label">Default Supplier</label>
                            <select class="form-select" id="supplier_id" name="supplier_id">
                                <option value="">Select Supplier (Optional)</option>
                                <?php foreach ($suppliers as $sup): ?>
                                    <option value="<?php echo $sup['id']; ?>">
                                        <?php echo htmlspecialchars($sup['name'], ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Purchase and Sale Prices -->
                        <div class="col-md-3">
                            <label for="purchase_price" class="form-label">Purchase Cost *</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" class="form-control" id="purchase_price" name="purchase_price" step="0.01" min="0" required placeholder="0.00">
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <label for="sale_price" class="form-label">Selling Price *</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" class="form-control" id="sale_price" name="sale_price" step="0.01" min="0" required placeholder="0.00">
                            </div>
                        </div>

                        <!-- Stock and Low Stock Thresholds -->
                        <div class="col-md-3">
                            <label for="stock_quantity" class="form-label">Initial Stock *</label>
                            <input type="number" class="form-control" id="stock_quantity" name="stock_quantity" min="0" required value="0">
                        </div>

                        <div class="col-md-3">
                            <label for="low_stock_threshold" class="form-label">Alert Threshold *</label>
                            <input type="number" class="form-control" id="low_stock_threshold" name="low_stock_threshold" min="0" required value="5">
                        </div>

                        <!-- Image File Upload -->
                        <div class="col-md-8">
                            <label for="product_image" class="form-label">Product Thumbnail Image (Max 2MB, JPEG/PNG/WEBP)</label>
                            <input type="file" class="form-control" id="product_image" name="product_image" accept="image/*">
                        </div>

                        <div class="col-md-4">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>

                        <!-- Description Box -->
                        <div class="col-md-12">
                            <label for="description" class="form-label">Description / Attributes</label>
                            <textarea class="form-control" id="description" name="description" rows="3" placeholder="Write catalog details..."></textarea>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save Product</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Product Modal -->
<div class="modal fade" id="editProductModal" tabindex="-1" aria-labelledby="editProdLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <form action="products.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="update">
                <input type="hidden" id="edit_id" name="id">
                
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold" id="editProdLabel"><i class="fas fa-edit me-2"></i>Edit Product Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="edit_name" class="form-label">Product Name *</label>
                            <input type="text" class="form-control" id="edit_name" name="name" required>
                        </div>
                        
                        <div class="col-md-3">
                            <label for="edit_sku" class="form-label">SKU Code *</label>
                            <input type="text" class="form-control" id="edit_sku" name="sku" required>
                        </div>
                        
                        <div class="col-md-3">
                            <label for="edit_barcode" class="form-label">Barcode (EAN/UPC)</label>
                            <input type="text" class="form-control" id="edit_barcode" name="barcode">
                        </div>

                        <div class="col-md-6">
                            <label for="edit_category_id" class="form-label">Category *</label>
                            <select class="form-select" id="edit_category_id" name="category_id" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>">
                                        <?php echo htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="edit_supplier_id" class="form-label">Default Supplier</label>
                            <select class="form-select" id="edit_supplier_id" name="supplier_id">
                                <option value="">Select Supplier (Optional)</option>
                                <?php foreach ($suppliers as $sup): ?>
                                    <option value="<?php echo $sup['id']; ?>">
                                        <?php echo htmlspecialchars($sup['name'], ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label for="edit_purchase_price" class="form-label">Purchase Cost *</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" class="form-control" id="edit_purchase_price" name="purchase_price" step="0.01" min="0" required>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <label for="edit_sale_price" class="form-label">Selling Price *</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" class="form-control" id="edit_sale_price" name="sale_price" step="0.01" min="0" required>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <!-- Stock level is disabled on edits to force stock adjustment log audits -->
                            <label for="edit_stock_quantity" class="form-label">Stock (Controlled) *</label>
                            <input type="number" class="form-control" id="edit_stock_quantity" name="stock_quantity" readonly>
                        </div>

                        <div class="col-md-3">
                            <label for="edit_low_stock_threshold" class="form-label">Alert Threshold *</label>
                            <input type="number" class="form-control" id="edit_low_stock_threshold" name="low_stock_threshold" min="0" required>
                        </div>

                        <div class="col-md-8">
                            <label for="edit_product_image" class="form-label">Change Thumbnail Image (Max 2MB)</label>
                            <input type="file" class="form-control" id="edit_product_image" name="product_image" accept="image/*">
                        </div>

                        <div class="col-md-4">
                            <label for="edit_status" class="form-label">Status</label>
                            <select class="form-select" id="edit_status" name="status">
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>

                        <div class="col-md-12">
                            <label for="edit_description" class="form-label">Description / Attributes</label>
                            <textarea class="form-control" id="edit_description" name="description" rows="3"></textarea>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-dark">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php 
require_once __DIR__ . '/includes/footer.php';
?>
