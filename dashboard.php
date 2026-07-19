<?php
/**
 * Main Management Dashboard
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/models/Dashboard.php';

$dashboard = new Dashboard();
$kpis = $dashboard->getKpiSummary();
$recentSales = $dashboard->getRecentSales(5);
$topProducts = $dashboard->getTopSellingProducts(5);

// Fetch weekly/monthly data for chart.js
$weeklyChart = $dashboard->getWeeklySalesChartData();
$monthlyChart = $dashboard->getMonthlySalesChartData();
?>

<!-- Title Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="h3 mb-0 text-dark fw-bold">Dashboard Overview</h2>
    <span class="text-muted fs-6">Today: <?php echo date('l, M d, Y'); ?></span>
</div>

<!-- KPI Cards Grid -->
<div class="row g-3 mb-4">
    <!-- Total Revenue -->
    <div class="col-md-3">
        <div class="card p-3 h-100 bg-white">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-muted uppercase mb-1">Total Sales</h6>
                    <h3 class="fw-bold mb-0 text-primary"><?php echo Utility::formatCurrency($kpis['total_sales']); ?></h3>
                </div>
                <div class="stat-card-icon text-primary bg-light p-3 rounded-3">
                    <i class="fas fa-wallet"></i>
                </div>
            </div>
            <div class="mt-2"><small class="text-muted"><?php echo $kpis['sales_count']; ?> paid invoices</small></div>
        </div>
    </div>
    
    <!-- Total Purchase Procurement -->
    <div class="col-md-3">
        <div class="card p-3 h-100 bg-white">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-muted uppercase mb-1">Total Purchases</h6>
                    <h3 class="fw-bold mb-0 text-success"><?php echo Utility::formatCurrency($kpis['total_purchases']); ?></h3>
                </div>
                <div class="stat-card-icon text-success bg-light p-3 rounded-3">
                    <i class="fas fa-truck-loading"></i>
                </div>
            </div>
            <div class="mt-2"><small class="text-muted">Procured goods cost</small></div>
        </div>
    </div>
    
    <!-- Active Products count -->
    <div class="col-md-3">
        <div class="card p-3 h-100 bg-white">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-muted uppercase mb-1">Active Products</h6>
                    <h3 class="fw-bold mb-0 text-info"><?php echo $kpis['products_count']; ?></h3>
                </div>
                <div class="stat-card-icon text-info bg-light p-3 rounded-3">
                    <i class="fas fa-boxes-stacked"></i>
                </div>
            </div>
            <div class="mt-2"><small class="text-muted">Active items catalog</small></div>
        </div>
    </div>

    <!-- Low Stock warning count -->
    <div class="col-md-3">
        <div class="card p-3 h-100 bg-white <?php echo $kpis['low_stock_alerts'] > 0 ? 'pulse-warning' : ''; ?>">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-muted uppercase mb-1">Stock Alerts</h6>
                    <h3 class="fw-bold mb-0 <?php echo $kpis['low_stock_alerts'] > 0 ? 'text-warning' : 'text-secondary'; ?>">
                        <?php echo $kpis['low_stock_alerts']; ?>
                    </h3>
                </div>
                <div class="stat-card-icon <?php echo $kpis['low_stock_alerts'] > 0 ? 'text-warning' : 'text-secondary'; ?> bg-light p-3 rounded-3">
                    <i class="fas fa-triangle-exclamation"></i>
                </div>
            </div>
            <div class="mt-2"><small class="text-muted">Below safe stock thresholds</small></div>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="row g-4 mb-4">
    <!-- Weekly Sales Chart -->
    <div class="col-lg-7">
        <div class="card h-100 p-3 bg-white">
            <h6 class="fw-bold mb-3"><i class="fas fa-chart-area text-primary me-2"></i>Weekly Sales Trend</h6>
            <div style="position: relative; height: 300px; width: 100%;">
                <canvas id="weeklySalesChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Top selling products list -->
    <div class="col-lg-5">
        <div class="card h-100 p-3 bg-white">
            <h6 class="fw-bold mb-3"><i class="fas fa-fire text-danger me-2"></i>Top Selling Products</h6>
            <?php if (empty($topProducts)): ?>
                <div class="text-center text-muted py-5">No sales transaction records yet.</div>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($topProducts as $prod): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <div>
                                <h6 class="mb-0 text-dark font-weight-bold"><?php echo htmlspecialchars($prod['name'], ENT_QUOTES, 'UTF-8'); ?></h6>
                                <small class="text-muted">SKU: <?php echo htmlspecialchars($prod['sku'], ENT_QUOTES, 'UTF-8'); ?></small>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-primary rounded-pill"><?php echo $prod['total_qty']; ?> sold</span>
                                <div class="small text-muted mt-1"><?php echo Utility::formatCurrency($prod['total_revenue']); ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Bottom Section: Transactions -->
<div class="card p-3 mb-4 bg-white">
    <h6 class="fw-bold mb-3"><i class="fas fa-clock text-info me-2"></i>Recent Sales Orders</h6>
    <?php if (empty($recentSales)): ?>
        <div class="text-center text-muted py-4">No recent invoice records found.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Invoice No</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Payment</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentSales as $sale): ?>
                        <tr>
                            <td><strong class="text-primary"><?php echo htmlspecialchars($sale['invoice_no'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                            <td><?php echo htmlspecialchars($sale['customer_name'] ?? 'Walk-in Customer', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo Utility::formatDateOnly($sale['sale_date']); ?></td>
                            <td><?php echo htmlspecialchars($sale['payment_method'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="fw-bold"><?php echo Utility::formatCurrency($sale['net_amount']); ?></td>
                            <td>
                                <span class="badge <?php echo $sale['status'] === 'Paid' ? 'bg-success' : 'bg-danger'; ?>">
                                    <?php echo $sale['status']; ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="printInvoiceReceipt(<?php echo $sale['id']; ?>)">
                                    <i class="fas fa-eye me-1"></i> View
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Print invoice modal markup injection -->
<?php include_once __DIR__ . '/includes/invoice_receipt_modal.php'; ?>

<!-- Chart Loading script -->
<script>
    document.addEventListener("DOMContentLoaded", function () {
        // 1. Weekly Chart
        const weeklyCtx = document.getElementById('weeklySalesChart');
        if (weeklyCtx) {
            const weeklyLabels = <?php echo json_encode(array_column($weeklyChart, 'label')); ?>;
            const weeklyData = <?php echo json_encode(array_column($weeklyChart, 'value')); ?>;

            new Chart(weeklyCtx, {
                type: 'line',
                data: {
                    labels: weeklyLabels,
                    datasets: [{
                        label: 'Sales Revenue ($)',
                        data: weeklyData,
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        borderColor: '#2563eb',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.3
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: '#f1f5f9' }
                        },
                        x: {
                            grid: { display: false }
                        }
                    }
                }
            });
        }
    });
</script>

<?php 
require_once __DIR__ . '/includes/footer.php';
?>
