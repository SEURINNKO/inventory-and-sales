<?php
/**
 * Reports Compilation Panel
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/models/Report.php';

$db = Database::getInstance()->getConnection();

// Fetch dynamic options
$customers = $db->query("SELECT `id`, `name` FROM `customers` ORDER BY `name` ASC")->fetchAll();
$suppliers = $db->query("SELECT `id`, `name` FROM `suppliers` ORDER BY `name` ASC")->fetchAll();
$categories = $db->query("SELECT `id`, `name` FROM `categories` ORDER BY `name` ASC")->fetchAll();

// Report Parameters
$reportType = $_GET['report_type'] ?? '';
$startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$endDate = $_GET['end_date'] ?? date('Y-m-d');
$customerId = !empty($_GET['customer_id']) ? (int)$_GET['customer_id'] : 0;
$supplierId = !empty($_GET['supplier_id']) ? (int)$_GET['supplier_id'] : 0;
$categoryId = !empty($_GET['category_id']) ? (int)$_GET['category_id'] : 0;

$reportModel = new Report();
$reportData = [];
$reportTitle = "Report System";

if (!empty($reportType)) {
    switch ($reportType) {
        case 'sales':
            $reportData = $reportModel->getSalesRangeReport($startDate, $endDate);
            $reportTitle = "Sales History Report (" . Utility::formatDateOnly($startDate) . " - " . Utility::formatDateOnly($endDate) . ")";
            break;
        case 'profit':
            $reportData = $reportModel->getProfitReport($startDate, $endDate);
            $reportTitle = "Gross Margin / Profit Report (" . Utility::formatDateOnly($startDate) . " - " . Utility::formatDateOnly($endDate) . ")";
            break;
        case 'purchases':
            $reportData = $reportModel->getPurchaseReport($startDate, $endDate);
            $reportTitle = "Purchases Procurement Report (" . Utility::formatDateOnly($startDate) . " - " . Utility::formatDateOnly($endDate) . ")";
            break;
        case 'stock':
            $reportData = $reportModel->getStockReport($categoryId);
            $catName = "All";
            if ($categoryId > 0) {
                $stmt = $db->prepare("SELECT `name` FROM `categories` WHERE `id` = :id LIMIT 1");
                $stmt->bindValue(':id', $categoryId, PDO::PARAM_INT);
                $stmt->execute();
                $catName = $stmt->fetchColumn() ?: "All";
            }
            $reportTitle = "Inventory Stock Valuation Report (Category: {$catName})";
            break;
        case 'customer':
            if ($customerId > 0) {
                $reportData = $reportModel->getCustomerReport($customerId, $startDate, $endDate);
                $stmt = $db->prepare("SELECT `name` FROM `customers` WHERE `id` = :id LIMIT 1");
                $stmt->bindValue(':id', $customerId, PDO::PARAM_INT);
                $stmt->execute();
                $custName = $stmt->fetchColumn() ?: "Unknown";
                $reportTitle = "Customer Ledger Report - {$custName} (" . Utility::formatDateOnly($startDate) . " - " . Utility::formatDateOnly($endDate) . ")";
            } else {
                SessionManager::setFlash('error', 'Please select a specific customer to generate their report.');
                Utility::redirect('reports.php');
            }
            break;
        case 'supplier':
            if ($supplierId > 0) {
                $reportData = $reportModel->getSupplierReport($supplierId, $startDate, $endDate);
                $stmt = $db->prepare("SELECT `name` FROM `suppliers` WHERE `id` = :id LIMIT 1");
                $stmt->bindValue(':id', $supplierId, PDO::PARAM_INT);
                $stmt->execute();
                $supName = $stmt->fetchColumn() ?: "Unknown";
                $reportTitle = "Supplier Purchase History Report - {$supName} (" . Utility::formatDateOnly($startDate) . " - " . Utility::formatDateOnly($endDate) . ")";
            } else {
                SessionManager::setFlash('error', 'Please select a specific supplier to generate their report.');
                Utility::redirect('reports.php');
            }
            break;
    }
}
?>

<!-- Title -->
<h2 class="h3 mb-4 text-dark fw-bold no-print"><i class="fas fa-file-invoice-dollar text-primary me-2"></i>Business Analytics & Reports</h2>

<!-- Filter Parameters panel (hidden during printing) -->
<div class="card p-3 mb-4 bg-white shadow-sm no-print">
    <h6 class="fw-bold border-bottom pb-2 mb-3"><i class="fas fa-filter text-muted me-2"></i>Filter Parameters</h6>
    <form action="reports.php" method="GET" class="row g-3">
        <!-- Report Type selection -->
        <div class="col-md-4">
            <label class="form-label small">Report Type</label>
            <select class="form-select" name="report_type" required onchange="toggleFilterFields(this.value)">
                <option value="">Select Report Type</option>
                <option value="sales" <?php echo $reportType === 'sales' ? 'selected' : ''; ?>>Sales Report</option>
                <option value="profit" <?php echo $reportType === 'profit' ? 'selected' : ''; ?>>Gross Profit Report</option>
                <option value="purchases" <?php echo $reportType === 'purchases' ? 'selected' : ''; ?>>Purchases Report</option>
                <option value="stock" <?php echo $reportType === 'stock' ? 'selected' : ''; ?>>Stock Valuation Report</option>
                <option value="customer" <?php echo $reportType === 'customer' ? 'selected' : ''; ?>>Customer activity Report</option>
                <option value="supplier" <?php echo $reportType === 'supplier' ? 'selected' : ''; ?>>Supplier activity Report</option>
            </select>
        </div>

        <!-- Start Date -->
        <div class="col-md-2 date-fields">
            <label class="form-label small">Start Date</label>
            <input type="date" class="form-control" name="start_date" value="<?php echo $startDate; ?>">
        </div>

        <!-- End Date -->
        <div class="col-md-2 date-fields">
            <label class="form-label small">End Date</label>
            <input type="date" class="form-control" name="end_date" value="<?php echo $endDate; ?>">
        </div>

        <!-- Categories dropdown -->
        <div class="col-md-4 selector-fields d-none" id="cat-selector">
            <label class="form-label small">Product Category</label>
            <select class="form-select" name="category_id">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['id']; ?>" <?php echo $categoryId === (int)$cat['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Customers dropdown -->
        <div class="col-md-4 selector-fields d-none" id="cust-selector">
            <label class="form-label small">Select Customer</label>
            <select class="form-select" name="customer_id">
                <option value="">Choose Customer</option>
                <?php foreach ($customers as $c): ?>
                    <option value="<?php echo $c['id']; ?>" <?php echo $customerId === (int)$c['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Suppliers dropdown -->
        <div class="col-md-4 selector-fields d-none" id="sup-selector">
            <label class="form-label small">Select Supplier</label>
            <select class="form-select" name="supplier_id">
                <option value="">Choose Supplier</option>
                <?php foreach ($suppliers as $s): ?>
                    <option value="<?php echo $s['id']; ?>" <?php echo $supplierId === (int)$s['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($s['name'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Submit control -->
        <div class="col-md-2 align-self-end">
            <button type="submit" class="btn btn-primary w-100"><i class="fas fa-cog me-1"></i>Generate</button>
        </div>
    </form>
</div>

<?php if (!empty($reportType)): ?>
    <!-- Generated report layout (Visible on screen and print) -->
    <div class="d-flex justify-content-end mb-3 no-print">
        <button type="button" class="btn btn-outline-dark" onclick="window.print()">
            <i class="fas fa-print me-2"></i>Print Report
        </button>
    </div>

    <div class="card p-4 bg-white shadow-sm" id="print-report-area">
        <!-- Printed business header -->
        <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
            <div>
                <h4 class="fw-bold mb-1"><?php echo htmlspecialchars(DEFAULT_STORE_NAME, ENT_QUOTES, 'UTF-8'); ?></h4>
                <p class="text-muted small mb-0">Operational Analysis & Financial Reporting</p>
            </div>
            <div class="text-end">
                <span class="small text-muted d-block">Report Generated: <?php echo date('Y-m-d H:i'); ?></span>
                <span class="small text-muted d-block">System: AlphaInv Core</span>
            </div>
        </div>

        <!-- Report Title header -->
        <h4 class="fw-bold text-dark text-center mb-4 py-2 bg-light rounded"><?php echo $reportTitle; ?></h4>

        <!-- Data grids rendering based on type -->
        <div class="table-responsive">
            <?php if ($reportType === 'sales' || $reportType === 'customer'): ?>
                <!-- 1. SALES / CUSTOMER HISTORY TABLE -->
                <table class="table table-striped table-bordered align-middle small">
                    <thead>
                        <tr class="table-dark text-white">
                            <th>Date</th>
                            <th>Invoice No</th>
                            <th>Customer</th>
                            <th>Payment</th>
                            <th class="text-end">Subtotal</th>
                            <th class="text-end">Discount</th>
                            <th class="text-end">VAT/Tax</th>
                            <th class="text-end">Net Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $totalNet = 0.00;
                        $totalTax = 0.00;
                        $totalDisc = 0.00;
                        $totalSub = 0.00;

                        if (empty($reportData)):
                        ?>
                            <tr><td colspan="8" class="text-center">No sales records found in selected range.</td></tr>
                        <?php 
                        else:
                            foreach ($reportData as $row):
                                $totalNet += (float)$row['net_amount'];
                                $totalTax += (float)$row['tax_amount'];
                                $totalDisc += (float)$row['discount_amount'];
                                $totalSub += (float)$row['total_amount'];
                        ?>
                                <tr>
                                    <td><?php echo Utility::formatDateOnly($row['sale_date']); ?></td>
                                    <td><strong><?php echo $row['invoice_no']; ?></strong></td>
                                    <td><?php echo htmlspecialchars($row['customer_name'] ?? 'Walk-in Customer', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo $row['payment_method']; ?></td>
                                    <td class="text-end"><?php echo Utility::formatCurrency($row['total_amount']); ?></td>
                                    <td class="text-end text-danger">-<?php echo Utility::formatCurrency($row['discount_amount']); ?></td>
                                    <td class="text-end"><?php echo Utility::formatCurrency($row['tax_amount']); ?></td>
                                    <td class="text-end fw-bold text-primary"><?php echo Utility::formatCurrency($row['net_amount']); ?></td>
                                </tr>
                        <?php 
                            endforeach; 
                        endif;
                        ?>
                    </tbody>
                    <tfoot>
                        <tr class="table-light font-weight-bold">
                            <td colspan="4" class="text-end font-weight-bold">Report Total:</td>
                            <td class="text-end fw-bold"><?php echo Utility::formatCurrency($totalSub); ?></td>
                            <td class="text-end fw-bold text-danger">-<?php echo Utility::formatCurrency($totalDisc); ?></td>
                            <td class="text-end fw-bold"><?php echo Utility::formatCurrency($totalTax); ?></td>
                            <td class="text-end fw-bold text-primary fs-6"><?php echo Utility::formatCurrency($totalNet); ?></td>
                        </tr>
                    </tfoot>
                </table>

            <?php elseif ($reportType === 'profit'): ?>
                <!-- 2. PROFIT / MARGINS REPORT TABLE -->
                <table class="table table-striped table-bordered align-middle small">
                    <thead>
                        <tr class="table-dark text-white">
                            <th>Date</th>
                            <th>Invoice No</th>
                            <th>Product Name</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end">Sold Price</th>
                            <th class="text-end">Procure Price</th>
                            <th class="text-end">Revenue</th>
                            <th class="text-end">Cost</th>
                            <th class="text-end">Gross Profit</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $sumRev = 0.00;
                        $sumCost = 0.00;
                        $sumProfit = 0.00;

                        if (empty($reportData)):
                        ?>
                            <tr><td colspan="9" class="text-center">No profit records found in selected range.</td></tr>
                        <?php 
                        else:
                            foreach ($reportData as $row):
                                $sumRev += (float)$row['sale_subtotal'];
                                $sumCost += (float)$row['purchase_cost'];
                                $sumProfit += (float)$row['profit_amount'];
                        ?>
                                <tr>
                                    <td><?php echo Utility::formatDateOnly($row['sale_date']); ?></td>
                                    <td><strong><?php echo $row['invoice_no']; ?></strong></td>
                                    <td><?php echo htmlspecialchars($row['product_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td class="text-center"><?php echo $row['quantity']; ?></td>
                                    <td class="text-end"><?php echo Utility::formatCurrency($row['sale_unit_price']); ?></td>
                                    <td class="text-end"><?php echo Utility::formatCurrency($row['purchase_unit_price']); ?></td>
                                    <td class="text-end"><?php echo Utility::formatCurrency($row['sale_subtotal']); ?></td>
                                    <td class="text-end"><?php echo Utility::formatCurrency($row['purchase_cost']); ?></td>
                                    <td class="text-end fw-bold text-success"><?php echo Utility::formatCurrency($row['profit_amount']); ?></td>
                                </tr>
                        <?php 
                            endforeach; 
                        endif;
                        ?>
                    </tbody>
                    <tfoot>
                        <tr class="table-light font-weight-bold">
                            <td colspan="6" class="text-end font-weight-bold">Report Total Summaries:</td>
                            <td class="text-end fw-bold"><?php echo Utility::formatCurrency($sumRev); ?></td>
                            <td class="text-end fw-bold"><?php echo Utility::formatCurrency($sumCost); ?></td>
                            <td class="text-end fw-bold text-success fs-6"><?php echo Utility::formatCurrency($sumProfit); ?></td>
                        </tr>
                    </tfoot>
                </table>

            <?php elseif ($reportType === 'purchases' || $reportType === 'supplier'): ?>
                <!-- 3. PURCHASES / SUPPLIER HISTORY TABLE -->
                <table class="table table-striped table-bordered align-middle small">
                    <thead>
                        <tr class="table-dark text-white">
                            <th>Date</th>
                            <th>PO Number</th>
                            <th>Supplier</th>
                            <th>Recorded By</th>
                            <th>Status</th>
                            <th class="text-end">Total Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $totalPOAmount = 0.00;

                        if (empty($reportData)):
                        ?>
                            <tr><td colspan="6" class="text-center">No purchases recorded in selected parameters.</td></tr>
                        <?php 
                        else:
                            foreach ($reportData as $row):
                                $totalPOAmount += (float)$row['total_amount'];
                        ?>
                                <tr>
                                    <td><?php echo Utility::formatDateOnly($row['purchase_date']); ?></td>
                                    <td><strong><?php echo $row['purchase_no']; ?></strong></td>
                                    <td><?php echo htmlspecialchars($row['supplier_name'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['username'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><span class="badge <?php echo $row['status'] === 'Received' ? 'bg-success' : 'bg-warning text-dark'; ?>"><?php echo $row['status']; ?></span></td>
                                    <td class="text-end fw-bold"><?php echo Utility::formatCurrency($row['total_amount']); ?></td>
                                </tr>
                        <?php 
                            endforeach; 
                        endif;
                        ?>
                    </tbody>
                    <tfoot>
                        <tr class="table-light font-weight-bold">
                            <td colspan="5" class="text-end font-weight-bold">Total Procurement Cost:</td>
                            <td class="text-end fw-bold text-primary fs-6"><?php echo Utility::formatCurrency($totalPOAmount); ?></td>
                        </tr>
                    </tfoot>
                </table>

            <?php elseif ($reportType === 'stock'): ?>
                <!-- 4. STOCK VALUATION REPORT TABLE -->
                <table class="table table-striped table-bordered align-middle small">
                    <thead>
                        <tr class="table-dark text-white">
                            <th>Product Name</th>
                            <th>SKU</th>
                            <th>Category</th>
                            <th class="text-end">Cost Price</th>
                            <th class="text-end">Selling Price</th>
                            <th class="text-center">Stock Level</th>
                            <th class="text-end">Cost Value</th>
                            <th class="text-end">Selling Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $sumQty = 0;
                        $sumCostValue = 0.00;
                        $sumRetailValue = 0.00;

                        if (empty($reportData)):
                        ?>
                            <tr><td colspan="8" class="text-center">No stock items cataloged.</td></tr>
                        <?php 
                        else:
                            foreach ($reportData as $row):
                                $qty = (int)$row['stock_quantity'];
                                $cVal = $qty * (float)$row['purchase_price'];
                                $rVal = $qty * (float)$row['sale_price'];

                                $sumQty += $qty;
                                $sumCostValue += $cVal;
                                $sumRetailValue += $rVal;
                        ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                                    <td><?php echo htmlspecialchars($row['sku'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['category_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td class="text-end"><?php echo Utility::formatCurrency($row['purchase_price']); ?></td>
                                    <td class="text-end"><?php echo Utility::formatCurrency($row['sale_price']); ?></td>
                                    <td class="text-center fw-bold"><?php echo $qty; ?></td>
                                    <td class="text-end"><?php echo Utility::formatCurrency($cVal); ?></td>
                                    <td class="text-end fw-bold text-primary"><?php echo Utility::formatCurrency($rVal); ?></td>
                                </tr>
                        <?php 
                            endforeach; 
                        endif;
                        ?>
                    </tbody>
                    <tfoot>
                        <tr class="table-light font-weight-bold">
                            <td colspan="5" class="text-end font-weight-bold">Total Stock Valuation:</td>
                            <td class="text-center fw-bold"><?php echo $sumQty; ?> items</td>
                            <td class="text-end fw-bold"><?php echo Utility::formatCurrency($sumCostValue); ?></td>
                            <td class="text-end fw-bold text-primary fs-6"><?php echo Utility::formatCurrency($sumRetailValue); ?></td>
                        </tr>
                    </tfoot>
                </table>
            <?php endif; ?>
        </div>

        <!-- Signature audit footer -->
        <div class="row mt-5 pt-4 text-center border-top">
            <div class="col-4">
                <div style="height: 50px;"></div>
                <div class="border-top border-secondary pt-1 small text-muted">Audited By</div>
            </div>
            <div class="col-4"></div>
            <div class="col-4">
                <div style="height: 50px;"></div>
                <div class="border-top border-secondary pt-1 small text-muted">Management Approval</div>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Script to handle selector toggles dynamically based on Report selection -->
<script>
    function toggleFilterFields(type) {
        // Hide all selectors first
        document.querySelectorAll('.selector-fields').forEach(f => f.classList.add('d-none'));
        document.querySelectorAll('.date-fields').forEach(f => f.classList.remove('d-none'));

        if (type === 'customer') {
            document.getElementById('cust-selector').classList.remove('d-none');
        } else if (type === 'supplier') {
            document.getElementById('sup-selector').classList.remove('d-none');
        } else if (type === 'stock') {
            document.getElementById('cat-selector').classList.remove('d-none');
            // Hide dates for stock valuation reports since it's a current snapshot
            document.querySelectorAll('.date-fields').forEach(f => f.classList.add('d-none'));
        }
    }

    // Run on startup to maintain values
    document.addEventListener("DOMContentLoaded", function () {
        const val = "<?php echo $reportType; ?>";
        if (val) {
            toggleFilterFields(val);
        }
    });
</script>

<?php 
require_once __DIR__ . '/includes/footer.php';
?>
