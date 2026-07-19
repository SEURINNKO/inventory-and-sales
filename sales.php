<?php
/**
 * Sales and POS Terminal Management
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/controllers/SaleController.php';

// Route action posts
$saleController = new SaleController();
$saleController->handleRequest();

// Check if rendering POS terminal view
$posMode = isset($_GET['pos']) && $_GET['pos'] === '1';

$db = Database::getInstance()->getConnection();

if ($posMode) {
    // POS Terminal checkout preparations
    $customers = $db->query("SELECT `id`, `name` FROM `customers` ORDER BY `name` ASC")->fetchAll();
    
    // Fetch tax rate setting
    $taxRate = (float)DEFAULT_TAX_RATE;
    $stmt = $db->query("SELECT `setting_value` FROM `settings` WHERE `setting_key` = 'tax_rate' LIMIT 1");
    $fetchedTax = $stmt->fetchColumn();
    if ($fetchedTax !== false) {
        $taxRate = (float)$fetchedTax;
    }
} else {
    // Normal Sales History Pagination
    $limit = 10;
    $page = (int)($_GET['page'] ?? 1);
    if ($page < 1) $page = 1;
    $offset = ($page - 1) * $limit;

    $search = trim($_GET['search'] ?? '');

    if (!empty($search)) {
        $countQuery = "SELECT COUNT(*) FROM `sales` WHERE `invoice_no` LIKE :search";
        $listQuery = "SELECT s.*, c.`name` as customer_name, u.`username` 
                      FROM `sales` s 
                      LEFT JOIN `customers` c ON s.`customer_id` = c.`id`
                      JOIN `users` u ON s.`user_id` = u.`id`
                      WHERE s.`invoice_no` LIKE :search 
                      ORDER BY s.`id` DESC LIMIT :limit OFFSET :offset";
    } else {
        $countQuery = "SELECT COUNT(*) FROM `sales`";
        $listQuery = "SELECT s.*, c.`name` as customer_name, u.`username` 
                      FROM `sales` s 
                      LEFT JOIN `customers` c ON s.`customer_id` = c.`id`
                      JOIN `users` u ON s.`user_id` = u.`id`
                      ORDER BY s.`id` DESC LIMIT :limit OFFSET :offset";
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
    $salesList = $listStmt->fetchAll();
}
?>

<!-- View Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <?php if ($posMode): ?>
        <h2 class="h3 mb-0 text-dark fw-bold"><i class="fas fa-cash-register text-primary me-2"></i>POS Checkout Terminal</h2>
        <a href="sales.php" class="btn btn-outline-secondary">
            <i class="fas fa-history me-2"></i>Sales History
        </a>
    <?php else: ?>
        <h2 class="h3 mb-0 text-dark fw-bold"><i class="fas fa-receipt text-primary me-2"></i>Sales Orders History</h2>
        <a href="sales.php?pos=1" class="btn btn-primary">
            <i class="fas fa-cash-register me-2"></i>Open POS Terminal
        </a>
    <?php endif; ?>
</div>

<?php if ($posMode): ?>
    <!-- POS Terminal Screen Layout -->
    <div class="row g-3">
        <!-- POS Left: Product lookup & search -->
        <div class="col-lg-6">
            <div class="card p-3 mb-3 bg-white shadow-sm h-100">
                <h6 class="fw-bold border-bottom pb-2 mb-3">Product Catalog Lookups</h6>
                
                <!-- Autocomplete & Barcode Scan field -->
                <div class="row g-2 mb-3">
                    <div class="col-md-9">
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                            <input type="text" class="form-control" id="pos-search-input" placeholder="Search by SKU, barcode, or name..." autocomplete="off">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <!-- Simulated Barcode Scanning button trigger -->
                        <button type="button" class="btn btn-outline-primary w-100" id="barcode-mock-scan" onclick="simulateBarcodeScan()">
                            <i class="fas fa-barcode me-1"></i> Scan Mock
                        </button>
                    </div>
                </div>

                <!-- Autocomplete Search Result list -->
                <div class="list-group shadow-sm d-none mb-3" id="pos-autocomplete-results" style="position: absolute; z-index: 1000; width: calc(100% - 30px); max-height: 250px; overflow-y: auto;">
                    <!-- Appended dynamically via JS -->
                </div>

                <!-- Quick product listing grid -->
                <div class="row row-cols-1 row-cols-md-2 g-2 mt-2 overflow-y-auto" style="max-height: 480px;">
                    <?php
                    // Fetch top 8 active products for fast clicking selection
                    $fastProducts = $db->query("SELECT * FROM `products` WHERE `status` = 'Active' ORDER BY `stock_quantity` DESC LIMIT 8")->fetchAll();
                    foreach ($fastProducts as $fp):
                    ?>
                        <div class="col">
                            <div class="card pos-product-card p-2 h-100 bg-light" onclick='addPosItem(<?php echo json_encode($fp); ?>)'>
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <strong class="d-block text-dark small text-truncate" style="max-width: 170px;"><?php echo htmlspecialchars($fp['name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                        <small class="text-muted text-xs">SKU: <?php echo htmlspecialchars($fp['sku'], ENT_QUOTES, 'UTF-8'); ?></small>
                                        <span class="badge bg-secondary d-block mt-1 w-fit" style="font-size: 10px; width: fit-content;"><?php echo $fp['stock_quantity']; ?> in stock</span>
                                    </div>
                                    <strong class="text-primary small"><?php echo Utility::formatCurrency($fp['sale_price']); ?></strong>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- POS Right: Cart items basket and checkout summaries -->
        <div class="col-lg-6">
            <div class="card p-3 mb-3 bg-white shadow-sm">
                <h6 class="fw-bold border-bottom pb-2 mb-3">Invoice Basket Items</h6>
                
                <!-- Cart items list -->
                <div class="cart-table-container">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr class="table-light">
                                <th>Product Details</th>
                                <th class="text-end" style="width: 100px;">Price</th>
                                <th class="text-center" style="width: 90px;">Qty</th>
                                <th class="text-end" style="width: 110px;">Subtotal</th>
                                <th class="text-center" style="width: 60px;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="pos-cart-body">
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No items added to sale.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Totals and Checkout actions -->
                <div class="border-top pt-3 mt-3">
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small">Customer Name</label>
                            <select class="form-select form-select-sm" id="pos-customer">
                                <?php foreach ($customers as $c): ?>
                                    <option value="<?php echo $c['id']; ?>" <?php echo (int)$c['id'] === 1 ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Payment Method</label>
                            <select class="form-select form-select-sm" id="pos-payment-method">
                                <option value="Cash">Cash Payment</option>
                                <option value="Card">Credit/Debit Card</option>
                                <option value="Mobile Payment">Mobile Wallet</option>
                            </select>
                        </div>
                        
                        <div class="col-6">
                            <label class="form-label small">Discount Amount ($)</label>
                            <input type="number" class="form-control form-control-sm" id="pos-discount" step="0.01" min="0" value="0.00" onchange="renderPosCart()">
                        </div>
                        <div class="col-6">
                            <label class="form-label small">VAT/Tax rate (%)</label>
                            <input type="number" class="form-control form-control-sm bg-light" id="pos-tax-rate" value="<?php echo $taxRate; ?>" readonly>
                        </div>
                    </div>

                    <div class="bg-light p-3 rounded-3 mb-3 small font-monospace">
                        <div class="d-flex justify-content-between mb-1">
                            <span>Subtotal:</span>
                            <span id="pos-subtotal">$0.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span>VAT/Tax:</span>
                            <span id="pos-tax">$0.00</span>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between font-weight-bold fs-5 text-dark">
                            <span>Net Total:</span>
                            <span id="pos-net-total" class="text-primary">$0.00</span>
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="button" class="btn btn-primary btn-lg" onclick="checkoutPosSale()">
                            <i class="fas fa-cart-check me-2"></i>Complete Checkout
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <!-- Sales History Table View -->
    <div class="card p-3 mb-4 bg-white shadow-sm">
        <form action="sales.php" method="GET" class="row g-2 align-items-center">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                    <input type="text" class="form-control" name="search" placeholder="Search by invoice number..." value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-outline-primary w-100">Search</button>
            </div>
            <?php if (!empty($search)): ?>
                <div class="col-md-2">
                    <a href="sales.php" class="btn btn-outline-secondary w-100">Clear</a>
                </div>
            <?php endif; ?>
        </form>
    </div>

    <div class="card p-3 mb-4 bg-white shadow-sm">
        <?php if (empty($salesList)): ?>
            <div class="text-center text-muted py-5">No sales invoice records found.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Invoice No</th>
                            <th>Customer</th>
                            <th>Sale Date</th>
                            <th class="text-end">Tax</th>
                            <th class="text-end">Discount</th>
                            <th class="text-end">Net Total</th>
                            <th>Recorded By</th>
                            <th>Status</th>
                            <th class="text-center" style="width: 220px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($salesList as $sale): ?>
                            <tr>
                                <td><strong class="text-primary"><?php echo htmlspecialchars($sale['invoice_no'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                                <td><?php echo htmlspecialchars($sale['customer_name'] ?? 'Walk-in Customer', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo Utility::formatDateOnly($sale['sale_date']); ?></td>
                                <td class="text-end text-muted small"><?php echo Utility::formatCurrency($sale['tax_amount']); ?></td>
                                <td class="text-end text-danger small">-<?php echo Utility::formatCurrency($sale['discount_amount']); ?></td>
                                <td class="text-end fw-bold"><?php echo Utility::formatCurrency($sale['net_amount']); ?></td>
                                <td><?php echo htmlspecialchars($sale['username'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td>
                                    <span class="badge <?php 
                                        echo $sale['status'] === 'Paid' ? 'bg-success' : 'bg-danger'; 
                                    ?>">
                                        <?php echo $sale['status']; ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-primary me-1" onclick="printInvoiceReceipt(<?php echo $sale['id']; ?>)">
                                        <i class="fas fa-receipt"></i> Receipt
                                    </button>
                                    
                                    <!-- Cancel / Refund Invoice (Admin only) -->
                                    <?php if ($sale['status'] === 'Paid' && ($_SESSION['role'] ?? '') === 'Administrator'): ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="cancelSaleInvoice(<?php echo $sale['id']; ?>)">
                                            <i class="fas fa-undo"></i> Refund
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
                            <a class="page-link" href="sales.php?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>">Previous</a>
                        </li>
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?php echo $page === $i ? 'active' : ''; ?>">
                                <a class="page-link" href="sales.php?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                            <a class="page-link" href="sales.php?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>">Next</a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
<?php endif; ?>

<!-- ==========================================
     INJECT PRINT INVOICE DIALOG
     ========================================== -->
<?php include_once __DIR__ . '/includes/invoice_receipt_modal.php'; ?>


<!-- POS Dynamic JS handlers -->
<script>
    document.addEventListener("DOMContentLoaded", function () {
        const searchInput = document.getElementById('pos-search-input');
        const resultsDiv = document.getElementById('pos-autocomplete-results');

        if (searchInput && resultsDiv) {
            searchInput.addEventListener('keyup', function () {
                const q = this.value.trim();
                if (q.length < 1) {
                    resultsDiv.classList.add('d-none');
                    return;
                }

                fetch(`products.php?action=search&query=${encodeURIComponent(q)}`)
                    .then(response => response.json())
                    .then(data => {
                        resultsDiv.innerHTML = '';
                        if (data.length === 0) {
                            resultsDiv.innerHTML = '<div class="list-group-item text-muted">No products found.</div>';
                            resultsDiv.classList.remove('d-none');
                            return;
                        }

                        data.forEach(prod => {
                            const btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center';
                            btn.innerHTML = `
                                <div>
                                    <strong>${prod.name}</strong><br>
                                    <small class="text-muted">SKU: ${prod.sku} | Barcode: ${prod.barcode || 'N/A'}</small>
                                </div>
                                <span class="badge bg-primary">$${prod.sale_price.toFixed(2)}</span>
                            `;
                            btn.addEventListener('click', function() {
                                addPosItem(prod);
                                searchInput.value = '';
                                resultsDiv.classList.add('d-none');
                            });
                            resultsDiv.appendChild(btn);
                        });

                        resultsDiv.classList.remove('d-none');
                    })
                    .catch(err => console.error("POS Search failure: ", err));
            });

            // Hide autocomplete list on outer clicks
            document.addEventListener('click', function (e) {
                if (e.target !== searchInput && e.target !== resultsDiv) {
                    resultsDiv.classList.add('d-none');
                }
            });
        }
    });

    // Simulate Scanning a Barcode
    function simulateBarcodeScan() {
        const codes = ["195949000123", "097855123456", "887255987654", "012345678901"];
        const randomCode = codes[Math.floor(Math.random() * codes.length)];
        
        const searchInput = document.getElementById('pos-search-input');
        if (searchInput) {
            searchInput.value = randomCode;
            // Dispatch keyup event programmatically to trigger searches
            searchInput.dispatchEvent(new Event('keyup'));
        }
    }

    // Cancel Sale invoice (Admin only)
    function cancelSaleInvoice(saleId) {
        if (!confirm("Are you sure you want to refund/cancel this sale? This will void the invoice and RESTORE product stock levels.")) {
            return;
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const formData = new FormData();
        formData.append('id', saleId);
        formData.append('action', 'cancel');
        formData.append('csrf_token', csrfToken);

        fetch('sales.php', {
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
                alert(data.error || "Failed to cancel sale transaction.");
            }
        })
        .catch(err => console.error("Error refunding sale: ", err));
    }
</script>

<?php 
require_once __DIR__ . '/includes/footer.php';
?>
