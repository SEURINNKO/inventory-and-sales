<?php
/**
 * Dashboard Statistics Aggregator Model
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class Dashboard extends BaseModel {

    public function __construct() {
        parent::__construct();
    }

    /**
     * Get aggregate counts and values for KPI cards.
     *
     * @return array
     */
    public function getKpiSummary(): array {
        $kpis = [
            'total_sales' => 0.00,
            'sales_count' => 0,
            'total_purchases' => 0.00,
            'low_stock_alerts' => 0,
            'products_count' => 0,
            'customers_count' => 0
        ];

        try {
            // 1. Total Sales (Paid)
            $stmt = $this->db->query("SELECT SUM(`net_amount`) as total_net, COUNT(*) as scount FROM `sales` WHERE `status` = 'Paid'");
            $sales = $stmt->fetch();
            $kpis['total_sales'] = (float)($sales['total_net'] ?? 0.00);
            $kpis['sales_count'] = (int)($sales['scount'] ?? 0);

            // 2. Total Purchases (Received)
            $stmt = $this->db->query("SELECT SUM(`total_amount`) as total_purchase FROM `purchases` WHERE `status` = 'Received'");
            $kpis['total_purchases'] = (float)($stmt->fetchColumn() ?? 0.00);

            // 3. Low Stock Alerts count
            $stmt = $this->db->query("SELECT COUNT(*) FROM `products` WHERE `stock_quantity` <= `low_stock_threshold` AND `status` = 'Active'");
            $kpis['low_stock_alerts'] = (int)($stmt->fetchColumn() ?? 0);

            // 4. Products count
            $stmt = $this->db->query("SELECT COUNT(*) FROM `products` WHERE `status` = 'Active'");
            $kpis['products_count'] = (int)($stmt->fetchColumn() ?? 0);

            // 5. Customers count
            $stmt = $this->db->query("SELECT COUNT(*) FROM `customers`");
            $kpis['customers_count'] = (int)($stmt->fetchColumn() ?? 0);

        } catch (PDOException $e) {
            error_log("Dashboard::getKpiSummary failed: " . $e->getMessage());
        }

        return $kpis;
    }

    /**
     * Get sales data grouped by date for the last 7 days.
     *
     * @return array
     */
    public function getWeeklySalesChartData(): array {
        $data = [];
        try {
            $query = "SELECT DATE(`sale_date`) as sdate, SUM(`net_amount`) as total_daily 
                      FROM `sales` 
                      WHERE `sale_date` >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) 
                      AND `status` = 'Paid' 
                      GROUP BY DATE(`sale_date`) 
                      ORDER BY sdate ASC";
            $stmt = $this->db->query($query);
            $results = $stmt->fetchAll();

            // Populate last 7 days with 0 as base
            $chartDays = [];
            for ($i = 6; $i >= 0; $i--) {
                $d = date('Y-m-d', strtotime("-$i days"));
                $chartDays[$d] = 0.00;
            }

            // Fill actual values
            foreach ($results as $row) {
                if (isset($chartDays[$row['sdate']])) {
                    $chartDays[$row['sdate']] = (float)$row['total_daily'];
                }
            }

            foreach ($chartDays as $date => $total) {
                $data[] = [
                    'label' => date('D, M d', strtotime($date)),
                    'value' => $total
                ];
            }
        } catch (PDOException $e) {
            error_log("Dashboard::getWeeklySalesChartData failed: " . $e->getMessage());
        }

        return $data;
    }

    /**
     * Get monthly sales distribution for the current year.
     *
     * @return array
     */
    public function getMonthlySalesChartData(): array {
        $data = [];
        try {
            $year = date('Y');
            $query = "SELECT MONTH(`sale_date`) as smonth, SUM(`net_amount`) as total_monthly 
                      FROM `sales` 
                      WHERE YEAR(`sale_date`) = :year 
                      AND `status` = 'Paid' 
                      GROUP BY MONTH(`sale_date`) 
                      ORDER BY smonth ASC";
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':year', $year, PDO::PARAM_INT);
            $stmt->execute();
            $results = $stmt->fetchAll();

            $months = [
                1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'May', 6 => 'Jun',
                7 => 'Jul', 8 => 'Aug', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec'
            ];

            $monthlySales = array_fill_keys(array_keys($months), 0.00);

            foreach ($results as $row) {
                $monthlySales[(int)$row['smonth']] = (float)$row['total_monthly'];
            }

            foreach ($months as $num => $abbr) {
                $data[] = [
                    'label' => $abbr,
                    'value' => $monthlySales[$num]
                ];
            }
        } catch (PDOException $e) {
            error_log("Dashboard::getMonthlySalesChartData failed: " . $e->getMessage());
        }

        return $data;
    }

    /**
     * Get list of top-selling products based on quantity sold.
     *
     * @param int $limit
     * @return array
     */
    public function getTopSellingProducts(int $limit = 5): array {
        $products = [];
        try {
            $query = "SELECT p.`name`, p.`sku`, SUM(si.`quantity`) as total_qty, SUM(si.`subtotal`) as total_revenue 
                      FROM `sale_items` si 
                      JOIN `products` p ON si.`product_id` = p.`id`
                      JOIN `sales` s ON si.`sale_id` = s.`id`
                      WHERE s.`status` = 'Paid'
                      GROUP BY si.`product_id`
                      ORDER BY total_qty DESC 
                      LIMIT :limit";
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $products = $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Dashboard::getTopSellingProducts failed: " . $e->getMessage());
        }
        return $products;
    }

    /**
     * Get recent sales transactions.
     *
     * @param int $limit
     * @return array
     */
    public function getRecentSales(int $limit = 5): array {
        $sales = [];
        try {
            $query = "SELECT s.*, c.`name` as customer_name 
                      FROM `sales` s 
                      LEFT JOIN `customers` c ON s.`customer_id` = c.`id` 
                      ORDER BY s.`id` DESC 
                      LIMIT :limit";
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $sales = $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Dashboard::getRecentSales failed: " . $e->getMessage());
        }
        return $sales;
    }

    /**
     * Required by ModelInterface - Placeholder logic.
     */
    public static function find(int $id) { return null; }
    public static function findAll(): array { return []; }
    public function save(): bool { return false; }
    public function delete(): bool { return false; }
}
