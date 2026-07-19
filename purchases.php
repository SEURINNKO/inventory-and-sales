<?php
/**
 * Supplier Procurement (Purchases) Management
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/controllers/PurchaseController.php';

// Route action posts
$purchaseController = new PurchaseController();
$purchaseController->handleRequest();

// Check if adding a purchase order
$addMode = isset($_GET['add']) && $_GET['add'] === '1';

$db = Database::getInstance()->getConnection();

if ($addMode) {
    // Fetch active suppliers and active products for the basket selection
    $suppliers = $db->query("SELECT `id`, `name` FROM `suppliers` ORDER BY `name` ASC")->fetchAll();
    $products = $db->query("SELECT `id`, `name`, `sku`, `purchase_price` FROM `products` WHERE `status` = 'Active' ORDER BY `name` ASC")->fetchAll();
} else {
    // Pagination & filters
    $limit = 10;
    $page = (int)($_GET['page'] ?? 1);
    if ($page < 1) $page = 1;
    $offset = ($page - 1) * $limit;

    $search = trim($_GET['search'] ?? '');

    if (!empty($search)) {
        $countQuery = "SELECT COUNT(*) FROM `purchases` WHERE `purchase_no` LIKE :search";
        $listQuery = "SELECT p.*, s.`name` as supplier_name, u.`username` 
                      FROM `purchases` p 
                      JOIN `suppliers` s ON p.`supplier_id` = s.`id`
                      JOIN `users` u ON p.`user_id` = u.`id`
                      WHERE p.`purchase_no` LIKE :search 
                      ORDER BY p.`id` DESC LIMIT :limit OFFSET :offset";
    } else {
        $countQuery = "SELECT COUNT(*) FROM `purchases`";
        $listQuery = "SELECT p.*, s.`name` as supplier_name, u.`username` 
                      FROM `purchases` p 
                      JOIN `suppliers` s ON p.`supplier_id` = s.`id`
                      JOIN `users` u ON p.`user_id` = u.`id`
                      ORDER BY p.`id` DESC LIMIT :limit OFFSET :offset";
    }

    $countStmt = $db->prepare($countQuery);
    $listStmt = $db->prepare($listQuery);

    if (!empty($search)) {
        $countStmt->bindValue(':search', '%' . $search . '%');
        $listStmt->bindValue(':search', '%' . $search . '%');
    }
    $listStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);

    $countStmt->execute();
    $totalRecords = (int)$countStmt->fetchColumn();
    $totalPages = (int)ceil($totalRecords / $limit);

    $listStmt->execute();
    $purchases = $listStmt->fetchAll();
}
?>

<!-- Module Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <?php if ($addMode): ?>
        <h2 class="h3 mb-0 text-dark fw-bold"><i class="fas fa-truck-loading text-primary me-2"></i>New Purchase Order</h2>
        <a href="purchases.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to List
        </a>
    <?php else: ?>
        <h2 class="h3 mb-0 text-dark fw-bold"><i class="fas fa-truck-ramp-box text-primary me-2"></i>Supplier Procurement</h2>
        <a href="purchases.php?add=1" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>Record Purchase
        </a>
    <?php endif; ?>
</div>

<?php if ($addMode): ?>
    <!-- Record purchase order basket view -->
    <div class="row g-4">
        <!-- Order header configuration -->
        <div class="col-lg-4">
            <div class="card p-3 mb-4 bg-white shadow-sm">
                <h6 class="fw-bold border-bottom pb-2 mb-3">Order Headers</h6>
                <div class="mb-3">
                    <label for="p-supplier" class="form-label">Supplier *</label>
                    <select class="form-select" id="p-supplier">
                        <option value="">Select Supplier</option>
                        <?php foreach ($suppliers as $sup): ?>
                            <option value="<?php echo $sup['id']; ?>">
                                <?php echo htmlspecialchars($sup['name'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="p-date" class="form-label">Purchase Date *</label>
                    <input type="date" class="form-control" id="p-date" value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="mb-4">
                    <label for="p-status" class="form-label">Default Status</label>
                    <select class="form-select" id="p-status">
                        <option value="Pending">Pending (Draft)</option>
                        <option value="Received">Received (Increments Stock)</option>
                    </select>
                </div>
                
                <div class="d-grid gap-2">
                    <button type="button" class="btn btn-success" onclick="submitPurchaseOrder()">
                        <i class="fas fa-check-circle me-2"></i>Save Purchase Order
                    </button>
                    <a href="purchases.php" class="btn btn-outline-danger">Cancel</a>
                </div>
            </div>
        </div>

        <!-- Order items builder -->
        <div class="col-lg-8">
            <!-- Add Item Row -->
            <div class="card p-3 mb-4 bg-white shadow-sm">
                <h6 class="fw-bold border-bottom pb-2 mb-3">Add Product Line</h6>
                <div class="row g-2 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label small">Product Item</label>
                        <select class="form-select" id="p-product" onchange="document.getElementById('p-price').value = this.options[this.selectedIndex].getAttribute('data-price') || ''">
                            <option value="">Select Product</option>
                            <?php foreach ($products as $p): ?>
                                <option value="<?php echo $p['id']; ?>" data-name="<?php echo htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8'); ?>" data-sku="<?php echo htmlspecialchars($p['sku'], ENT_QUOTES, 'UTF-8'); ?>" data-price="<?php echo $p['purchase_price']; ?>">
                                    <?php echo htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($p['sku'], ENT_QUOTES, 'UTF-8'); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Quantity</label>
                        <input type="number" class="form-control" id="p-qty" value="1" min="1">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Unit Cost Price</label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" class="form-control" id="p-price" step="0.01" min="0" placeholder="0.00">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-primary w-100" onclick="addPurchaseProduct()">
                            <i class="fas fa-plus"></i> Add
                        </button>
                    </div>
                </div>
            </div>

            <!-- Basket Table -->
            <div class="card p-3 mb-4 bg-white shadow-sm">
                <h6 class="fw-bold border-bottom pb-2 mb-3">Items Basket</h6>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Product Details</th>
                                <th class="text-center" style="width: 100px;">Qty</th>
                                <th class="text-end" style="width: 130px;">Unit Cost</th>
                                <th class="text-end" style="width: 150px;">Subtotal</th>
                                <th class="text-center" style="width: 80px;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="purchase-items-body">
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">No products added.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-end align-items-center mt-3 pt-3 border-top">
                    <span class="fs-5 me-2 text-muted">Grand Total:</span>
                    <strong class="fs-4 text-primary" id="purchase-total">$0.00</strong>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <!-- History View List -->
    <div class="card p-3 mb-4 bg-white">
        <form action="purchases.php" method="GET" class="row g-2 align-items-center">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                    <input type="text" class="form-control" name="search" placeholder="Search by PO number..." value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-outline-primary w-100">Search</button>
            </div>
            <?php if (!empty($search)): ?>
                <div class="col-md-2">
                    <a href="purchases.php" class="btn btn-outline-secondary w-100">Clear</a>
                </div>
            <?php endif; ?>
        </form>
    </div>

    <!-- Purchases History Table -->
    <div class="card p-3 mb-4 bg-white shadow-sm">
        <?php if (empty($purchases)): ?>
            <div class="text-center text-muted py-5">No purchase transactions logged yet.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>PO Number</th>
                            <th>Supplier</th>
                            <th>Purchase Date</th>
                            <th class="text-end">Total Amount</th>
                            <th>Recorded By</th>
                            <th>Status</th>
                            <th class="text-center" style="width: 200px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($purchases as $p): ?>
                            <tr>
                                <td><strong class="text-primary"><?php echo htmlspecialchars($p['purchase_no'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                                <td><?php echo htmlspecialchars($p['supplier_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo Utility::formatDateOnly($p['purchase_date']); ?></td>
                                <td class="text-end fw-bold"><?php echo Utility::formatCurrency($p['total_amount']); ?></td>
                                <td><?php echo htmlspecialchars($p['username'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td>
                                    <span class="badge <?php 
                                        echo $p['status'] === 'Received' ? 'bg-success' : ($p['status'] === 'Pending' ? 'bg-warning text-dark' : 'bg-danger'); 
                                    ?>">
                                        <?php echo $p['status']; ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-primary me-1" onclick="viewPurchaseDetails(<?php echo $p['id']; ?>)">
                                        <i class="fas fa-eye"></i> View
                                    </button>
                                    
                                    <!-- Receive button for pending orders -->
                                    <?php if ($p['status'] === 'Pending'): ?>
                                        <button type="button" class="btn btn-sm btn-success" onclick="receivePurchaseOrder(<?php echo $p['id']; ?>)">
                                            <i class="fas fa-check"></i> Receive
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
                            <a class="page-link" href="purchases.php?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>">Previous</a>
                        </li>
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?php echo $page === $i ? 'active' : ''; ?>">
                                <a class="page-link" href="purchases.php?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                            <a class="page-link" href="purchases.php?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>">Next</a>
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

<!-- Purchase details modal -->
<div class="modal fade" id="purchaseDetailsModal" tabindex="-1" aria-labelledby="poDetailsLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold" id="poDetailsLabel"><i class="fas fa-truck-ramp-box me-2"></i>Procurement Order Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3 small mb-4">
                    <div class="col-md-6">
                        <strong>Purchase No:</strong> <span id="po-no" class="text-primary fw-bold"></span><br>
                        <strong>Supplier Name:</strong> <span id="po-supplier-name"></span>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <strong>Order Date:</strong> <span id="po-date"></span><br>
                        <strong>Status:</strong> <span id="po-status" class="badge"></span>
                    </div>
                </div>

                <!-- PO Items list table -->
                <div class="table-responsive">
                    <table class="table table-hover align-middle small">
                        <thead>
                            <tr class="table-light">
                                <th>Product Details</th>
                                <th>SKU</th>
                                <th class="text-center">Quantity</th>
                                <th class="text-end">Unit Cost</th>
                                <th class="text-end">Line Subtotal</th>
                            </tr>
                        </thead>
                        <tbody id="po-items-list">
                            <!-- Injected via JS -->
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-end align-items-center mt-3 pt-3 border-top">
                    <span class="fs-6 me-2 text-muted">Grand Total:</span>
                    <strong class="fs-5 text-primary" id="po-total">$0.00</strong>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
    // View Purchase details modal
    function viewPurchaseDetails(purchaseId) {
        fetch(`purchases.php?action=get&id=${purchaseId}`)
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    alert(data.error);
                    return;
                }
                
                document.getElementById('po-no').innerText = data.purchase_no;
                document.getElementById('po-supplier-name').innerText = data.supplier_name;
                document.getElementById('po-date').innerText = data.purchase_date;
                
                const statusBadge = document.getElementById('po-status');
                statusBadge.innerText = data.status;
                statusBadge.className = 'badge ' + (data.status === 'Received' ? 'bg-success' : (data.status === 'Pending' ? 'bg-warning text-dark' : 'bg-danger'));

                const itemsBody = document.getElementById('po-items-list');
                itemsBody.innerHTML = '';

                data.items.forEach(item => {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td><strong>${item.product_name}</strong></td>
                        <td>${item.sku}</td>
                        <td class="text-center">${item.quantity}</td>
                        <td class="text-end">$${item.unit_price.toFixed(2)}</td>
                        <td class="text-end fw-bold">$${item.subtotal.toFixed(2)}</td>
                    `;
                    itemsBody.appendChild(tr);
                });

                document.getElementById('po-total').innerText = `$${data.total_amount.toFixed(2)}`;

                const detailsModal = new bootstrap.Modal(document.getElementById('purchaseDetailsModal'));
                detailsModal.show();
            })
            .catch(err => console.error("Error viewing PO: ", err));
    }

    // Receive purchase order (Pending -> Received)
    function receivePurchaseOrder(purchaseId) {
        if (!confirm("Are you sure you have received this shipment? Clicking OK will finalize quantities and update stock numbers.")) {
            return;
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const formData = new FormData();
        formData.append('id', purchaseId);
        formData.append('status', 'Received');
        formData.append('action', 'update_status');
        formData.append('csrf_token', csrfToken);

        fetch('purchases.php', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                window.location.reload();
            } else {
                alert(data.error || "Failed to update purchase order status.");
            }
        })
        .catch(err => console.error("Error finalizing PO status: ", err));
    }
</script>

<?php 
require_once __DIR__ . '/includes/footer.php';
?>
