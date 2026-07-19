<?php
/**
 * Sale Entity Model Class
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';
require_once __DIR__ . '/SaleItem.php';

class Sale extends BaseModel {
    private ?int $id = null;
    private ?int $customerId = null;
    private int $userId = 0;
    private string $invoiceNo = '';
    private float $totalAmount = 0.00;
    private float $discountAmount = 0.00;
    private float $taxAmount = 0.00;
    private float $netAmount = 0.00;
    private string $paymentMethod = 'Cash';
    private string $status = 'Paid';
    private string $saleDate = '';
    private ?string $createdAt = null;
    private ?string $updatedAt = null;

    public function __construct() {
        parent::__construct();
        $this->saleDate = date('Y-m-d');
    }

    // Getters and Setters (Encapsulation)
    public function getId(): ?int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getCustomerId(): ?int { return $this->customerId; }
    public function setCustomerId(?int $customerId): void { $this->customerId = $customerId; }

    public function getUserId(): int { return $this->userId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }

    public function getInvoiceNo(): string { return $this->invoiceNo; }
    public function setInvoiceNo(string $invoiceNo): void { $this->invoiceNo = $invoiceNo; }

    public function getTotalAmount(): float { return $this->totalAmount; }
    public function setTotalAmount(float $totalAmount): void { $this->totalAmount = $totalAmount; }

    public function getDiscountAmount(): float { return $this->discountAmount; }
    public function setDiscountAmount(float $discountAmount): void { $this->discountAmount = $discountAmount; }

    public function getTaxAmount(): float { return $this->taxAmount; }
    public function setTaxAmount(float $taxAmount): void { $this->taxAmount = $taxAmount; }

    public function getNetAmount(): float { return $this->netAmount; }
    public function setNetAmount(float $netAmount): void { $this->netAmount = $netAmount; }

    public function getPaymentMethod(): string { return $this->paymentMethod; }
    public function setPaymentMethod(string $paymentMethod): void { $this->paymentMethod = $paymentMethod; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }

    public function getSaleDate(): string { return $this->saleDate; }
    public function setSaleDate(string $saleDate): void { $this->saleDate = $saleDate; }

    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }

    /**
     * Find sale by ID.
     */
    public static function find(int $id): ?Sale {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM `sales` WHERE `id` = :id LIMIT 1");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return self::mapRowToModel($row);
    }

    /**
     * Find all sales.
     */
    public static function findAll(): array {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->query("SELECT * FROM `sales` ORDER BY `sale_date` DESC, `id` DESC");
        
        $sales = [];
        while ($row = $stmt->fetch()) {
            $sales[] = self::mapRowToModel($row);
        }
        return $sales;
    }

    /**
     * Get line items for this sale.
     *
     * @return SaleItem[]
     */
    public function getItems(): array {
        if ($this->id === null) {
            return [];
        }
        return SaleItem::findBySaleId($this->id);
    }

    /**
     * Save Sale invoice headers (Insert or Update).
     */
    public function save(): bool {
        if ($this->userId <= 0 || empty($this->invoiceNo)) {
            return false;
        }

        // Auto calculate net amount
        $this->netAmount = ($this->totalAmount - $this->discountAmount) + $this->taxAmount;

        if ($this->id === null) {
            $query = "INSERT INTO `sales` 
                        (`customer_id`, `user_id`, `invoice_no`, `total_amount`, `discount_amount`, `tax_amount`, `net_amount`, `payment_method`, `status`, `sale_date`) 
                      VALUES 
                        (:customer_id, :user_id, :invoice_no, :total_amount, :discount_amount, :tax_amount, :net_amount, :payment_method, :status, :sale_date)";
            $stmt = $this->db->prepare($query);
        } else {
            $query = "UPDATE `sales` SET 
                        `customer_id` = :customer_id, 
                        `user_id` = :user_id, 
                        `invoice_no` = :invoice_no, 
                        `total_amount` = :total_amount, 
                        `discount_amount` = :discount_amount, 
                        `tax_amount` = :tax_amount, 
                        `net_amount` = :net_amount, 
                        `payment_method` = :payment_method, 
                        `status` = :status, 
                        `sale_date` = :sale_date 
                      WHERE `id` = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':id', $this->id, PDO::PARAM_INT);
        }

        $stmt->bindValue(':customer_id', $this->customerId, PDO::PARAM_NULL | PDO::PARAM_INT);
        $stmt->bindValue(':user_id', $this->userId, PDO::PARAM_INT);
        $stmt->bindValue(':invoice_no', $this->invoiceNo);
        $stmt->bindValue(':total_amount', $this->totalAmount);
        $stmt->bindValue(':discount_amount', $this->discountAmount);
        $stmt->bindValue(':tax_amount', $this->taxAmount);
        $stmt->bindValue(':net_amount', $this->netAmount);
        $stmt->bindValue(':payment_method', $this->paymentMethod);
        $stmt->bindValue(':status', $this->status);
        $stmt->bindValue(':sale_date', $this->saleDate);

        $result = $stmt->execute();

        if ($result && $this->id === null) {
            $this->id = (int)$this->db->lastInsertId();
        }

        return $result;
    }

    /**
     * Delete sale.
     */
    public function delete(): bool {
        if ($this->id === null) {
            return false;
        }

        $stmt = $this->db->prepare("DELETE FROM `sales` WHERE `id` = :id");
        $stmt->bindValue(':id', $this->id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Map database row to Sale object.
     */
    private static function mapRowToModel(array $row): Sale {
        $sale = new Sale();
        $sale->id = (int)$row['id'];
        $sale->customerId = $row['customer_id'] !== null ? (int)$row['customer_id'] : null;
        $sale->userId = (int)$row['user_id'];
        $sale->invoiceNo = $row['invoice_no'];
        $sale->totalAmount = (float)$row['total_amount'];
        $sale->discountAmount = (float)$row['discount_amount'];
        $sale->taxAmount = (float)$row['tax_amount'];
        $sale->netAmount = (float)$row['net_amount'];
        $sale->paymentMethod = $row['payment_method'];
        $sale->status = $row['status'];
        $sale->saleDate = $row['sale_date'];
        $sale->createdAt = $row['created_at'];
        $sale->updatedAt = $row['updated_at'];
        return $sale;
    }
}
