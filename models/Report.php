<?php
/**
 * Analytical Reports Engine Model
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class Report extends BaseModel {

    public function __construct() {
        parent::__construct();
    }

    /**
     * Compile Sales report for a specific day.
     */
    public function getDailySalesReport(string $date): array {
        try {
            $query = "SELECT s.*, c.`name` as customer_name, u.`username` 
                      FROM `sales` s 
                      LEFT JOIN `customers` c ON s.`customer_id` = c.`id` 
                      JOIN `users` u ON s.`user_id` = u.`id` 
                      WHERE s.`sale_date` = :date AND s.`status` = 'Paid'
                      ORDER BY s.`id` ASC";
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':date', $date);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Report::getDailySalesReport failed: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Compile Sales report for a date range (Weekly / Custom).
     */
    public function getSalesRangeReport(string $startDate, string $endDate): array {
        try {
            $query = "SELECT s.*, c.`name` as customer_name, u.`username` 
                      FROM `sales` s 
                      LEFT JOIN `customers` c ON s.`customer_id` = c.`id` 
                      JOIN `users` u ON s.`user_id` = u.`id` 
                      WHERE s.`sale_date` BETWEEN :start_date AND :end_date AND s.`status` = 'Paid'
                      ORDER BY s.`sale_date` ASC, s.`id` ASC";
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':start_date', $startDate);
            $stmt->bindValue(':end_date', $endDate);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Report::getSalesRangeReport failed: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Compile Profit report (Sales price - Purchase cost) for a date range.
     */
    public function getProfitReport(string $startDate, string $endDate): array {
        try {
            $query = "SELECT 
                        s.`sale_date`, 
                        s.`invoice_no`, 
                        p.`name` as product_name,
                        si.`quantity`, 
                        si.`unit_price` as sale_unit_price, 
                        p.`purchase_price` as purchase_unit_price,
                        si.`subtotal` as sale_subtotal,
                        (p.`purchase_price` * si.`quantity`) as purchase_cost,
                        (si.`subtotal` - (p.`purchase_price` * si.`quantity`)) as profit_amount
                      FROM `sale_items` si 
                      JOIN `sales` s ON si.`sale_id` = s.`id` 
                      JOIN `products` p ON si.`product_id` = p.`id` 
                      WHERE s.`sale_date` BETWEEN :start_date AND :end_date 
                      AND s.`status` = 'Paid' 
                      ORDER BY s.`sale_date` ASC, s.`id` ASC";
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':start_date', $startDate);
            $stmt->bindValue(':end_date', $endDate);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Report::getProfitReport failed: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Compile Purchase orders report for a date range.
     */
    public function getPurchaseReport(string $startDate, string $endDate): array {
        try {
            $query = "SELECT p.*, sup.`name` as supplier_name, u.`username` 
                      FROM `purchases` p 
                      JOIN `suppliers` sup ON p.`supplier_id` = sup.`id` 
                      JOIN `users` u ON p.`user_id` = u.`id` 
                      WHERE p.`purchase_date` BETWEEN :start_date AND :end_date
                      ORDER BY p.`purchase_date` ASC, p.`id` ASC";
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':start_date', $startDate);
            $stmt->bindValue(':end_date', $endDate);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Report::getPurchaseReport failed: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Compile Purchase item summaries grouped by product for purchases.
     */
    public function getPurchaseItemsReport(string $startDate, string $endDate): array {
        try {
            $query = "SELECT 
                        pi.`product_id`,
                        pr.`name` as product_name,
                        pr.`sku`,
                        SUM(pi.`quantity`) as total_qty,
                        SUM(pi.`subtotal`) as total_spend
                      FROM `purchase_items` pi
                      JOIN `purchases` p ON pi.`purchase_id` = p.`id`
                      JOIN `products` pr ON pi.`product_id` = pr.`id`
                      WHERE p.`purchase_date` BETWEEN :start_date AND :end_date AND p.`status` = 'Received'
                      GROUP BY pi.`product_id`
                      ORDER BY total_spend DESC";
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':start_date', $startDate);
            $stmt->bindValue(':end_date', $endDate);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Report::getPurchaseItemsReport failed: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Compile customer orders.
     */
    public function getCustomerReport(int $customerId, string $startDate, string $endDate): array {
        try {
            $query = "SELECT s.*, u.`username` 
                      FROM `sales` s 
                      JOIN `users` u ON s.`user_id` = u.`id` 
                      WHERE s.`customer_id` = :customer_id 
                      AND s.`sale_date` BETWEEN :start_date AND :end_date
                      ORDER BY s.`sale_date` ASC, s.`id` ASC";
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':customer_id', $customerId, PDO::PARAM_INT);
            $stmt->bindValue(':start_date', $startDate);
            $stmt->bindValue(':end_date', $endDate);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Report::getCustomerReport failed: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Compile supplier procurement.
     */
    public function getSupplierReport(int $supplierId, string $startDate, string $endDate): array {
        try {
            $query = "SELECT p.*, u.`username` 
                      FROM `purchases` p 
                      JOIN `users` u ON p.`user_id` = u.`id` 
                      WHERE p.`supplier_id` = :supplier_id 
                      AND p.`purchase_date` BETWEEN :start_date AND :end_date
                      ORDER BY p.`purchase_date` ASC, p.`id` ASC";
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':supplier_id', $supplierId, PDO::PARAM_INT);
            $stmt->bindValue(':start_date', $startDate);
            $stmt->bindValue(':end_date', $endDate);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Report::getSupplierReport failed: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Compile general stock inventory valuation reports.
     *
     * @param int|null $categoryId
     * @return array
     */
    public function getStockReport(?int $categoryId = null): array {
        try {
            $query = "SELECT p.*, c.`name` as category_name 
                      FROM `products` p 
                      JOIN `categories` c ON p.`category_id` = c.`id` ";
            if ($categoryId !== null && $categoryId > 0) {
                $query .= "WHERE p.`category_id` = :category_id ";
            }
            $query .= "ORDER BY c.`name` ASC, p.`name` ASC";
            
            $stmt = $this->db->prepare($query);
            if ($categoryId !== null && $categoryId > 0) {
                $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
            }
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Report::getStockReport failed: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Implements ModelInterface CRUD requirements.
     */
    public static function find(int $id) { return null; }
    public static function findAll(): array { return []; }
    public function save(): bool { return false; }
    public function delete(): bool { return false; }
}
