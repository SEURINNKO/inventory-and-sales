<?php
/**
 * Purchase Entity Model Class
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';
require_once __DIR__ . '/PurchaseItem.php';

class Purchase extends BaseModel {
    private ?int $id = null;
    private int $supplierId = 0;
    private int $userId = 0;
    private string $purchaseNo = '';
    private float $totalAmount = 0.00;
    private string $status = 'Pending';
    private string $purchaseDate = '';
    private ?string $createdAt = null;
    private ?string $updatedAt = null;

    public function __construct() {
        parent::__construct();
        $this->purchaseDate = date('Y-m-d');
    }

    // Getters and Setters (Encapsulation)
    public function getId(): ?int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getSupplierId(): int { return $this->supplierId; }
    public function setSupplierId(int $supplierId): void { $this->supplierId = $supplierId; }

    public function getUserId(): int { return $this->userId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }

    public function getPurchaseNo(): string { return $this->purchaseNo; }
    public function setPurchaseNo(string $purchaseNo): void { $this->purchaseNo = $purchaseNo; }

    public function getTotalAmount(): float { return $this->totalAmount; }
    public function setTotalAmount(float $totalAmount): void { $this->totalAmount = $totalAmount; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }

    public function getPurchaseDate(): string { return $this->purchaseDate; }
    public function setPurchaseDate(string $purchaseDate): void { $this->purchaseDate = $purchaseDate; }

    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }

    /**
     * Find purchase by ID.
     */
    public static function find(int $id): ?Purchase {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM `purchases` WHERE `id` = :id LIMIT 1");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return self::mapRowToModel($row);
    }

    /**
     * Find all purchases.
     */
    public static function findAll(): array {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->query("SELECT * FROM `purchases` ORDER BY `purchase_date` DESC, `id` DESC");
        
        $purchases = [];
        while ($row = $stmt->fetch()) {
            $purchases[] = self::mapRowToModel($row);
        }
        return $purchases;
    }

    /**
     * Get items associated with this purchase.
     *
     * @return PurchaseItem[]
     */
    public function getItems(): array {
        if ($this->id === null) {
            return [];
        }
        return PurchaseItem::findByPurchaseId($this->id);
    }

    /**
     * Save purchase (Insert or Update).
     */
    public function save(): bool {
        if ($this->supplierId <= 0 || $this->userId <= 0 || empty($this->purchaseNo)) {
            return false;
        }

        if ($this->id === null) {
            $query = "INSERT INTO `purchases` (`supplier_id`, `user_id`, `purchase_no`, `total_amount`, `status`, `purchase_date`) 
                      VALUES (:supplier_id, :user_id, :purchase_no, :total_amount, :status, :purchase_date)";
            $stmt = $this->db->prepare($query);
        } else {
            $query = "UPDATE `purchases` SET 
                        `supplier_id` = :supplier_id, 
                        `user_id` = :user_id, 
                        `purchase_no` = :purchase_no, 
                        `total_amount` = :total_amount, 
                        `status` = :status, 
                        `purchase_date` = :purchase_date 
                      WHERE `id` = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':id', $this->id, PDO::PARAM_INT);
        }

        $stmt->bindValue(':supplier_id', $this->supplierId, PDO::PARAM_INT);
        $stmt->bindValue(':user_id', $this->userId, PDO::PARAM_INT);
        $stmt->bindValue(':purchase_no', $this->purchaseNo);
        $stmt->bindValue(':total_amount', $this->totalAmount);
        $stmt->bindValue(':status', $this->status);
        $stmt->bindValue(':purchase_date', $this->purchaseDate);

        $result = $stmt->execute();

        if ($result && $this->id === null) {
            $this->id = (int)$this->db->lastInsertId();
        }

        return $result;
    }

    /**
     * Delete purchase.
     */
    public function delete(): bool {
        if ($this->id === null) {
            return false;
        }

        $stmt = $this->db->prepare("DELETE FROM `purchases` WHERE `id` = :id");
        $stmt->bindValue(':id', $this->id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Map database row to Purchase object.
     */
    private static function mapRowToModel(array $row): Purchase {
        $purchase = new Purchase();
        $purchase->id = (int)$row['id'];
        $purchase->supplierId = (int)$row['supplier_id'];
        $purchase->userId = (int)$row['user_id'];
        $purchase->purchaseNo = $row['purchase_no'];
        $purchase->totalAmount = (float)$row['total_amount'];
        $purchase->status = $row['status'];
        $purchase->purchaseDate = $row['purchase_date'];
        $purchase->createdAt = $row['created_at'];
        $purchase->updatedAt = $row['updated_at'];
        return $purchase;
    }
}
