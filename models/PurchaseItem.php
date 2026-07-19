<?php
/**
 * PurchaseItem Entity Model Class
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class PurchaseItem extends BaseModel {
    private ?int $id = null;
    private int $purchaseId = 0;
    private int $productId = 0;
    private int $quantity = 0;
    private float $unitPrice = 0.00;
    private float $subtotal = 0.00;
    private ?string $createdAt = null;
    private ?string $updatedAt = null;

    public function __construct() {
        parent::__construct();
    }

    // Getters and Setters (Encapsulation)
    public function getId(): ?int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getPurchaseId(): int { return $this->purchaseId; }
    public function setPurchaseId(int $purchaseId): void { $this->purchaseId = $purchaseId; }

    public function getProductId(): int { return $this->productId; }
    public function setProductId(int $productId): void { $this->productId = $productId; }

    public function getQuantity(): int { return $this->quantity; }
    public function setQuantity(int $quantity): void { $this->quantity = $quantity; }

    public function getUnitPrice(): float { return $this->unitPrice; }
    public function setUnitPrice(float $unitPrice): void { $this->unitPrice = $unitPrice; }

    public function getSubtotal(): float { return $this->subtotal; }
    public function setSubtotal(float $subtotal): void { $this->subtotal = $subtotal; }

    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }

    /**
     * Find purchase item by ID.
     */
    public static function find(int $id): ?PurchaseItem {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM `purchase_items` WHERE `id` = :id LIMIT 1");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return self::mapRowToModel($row);
    }

    /**
     * Find purchase items by Purchase ID.
     *
     * @param int $purchaseId
     * @return PurchaseItem[]
     */
    public static function findByPurchaseId(int $purchaseId): array {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM `purchase_items` WHERE `purchase_id` = :purchase_id ORDER BY `id` ASC");
        $stmt->bindValue(':purchase_id', $purchaseId, PDO::PARAM_INT);
        $stmt->execute();

        $items = [];
        while ($row = $stmt->fetch()) {
            $items[] = self::mapRowToModel($row);
        }
        return $items;
    }

    /**
     * Save purchase item.
     */
    public function save(): bool {
        if ($this->purchaseId <= 0 || $this->productId <= 0 || $this->quantity <= 0) {
            return false;
        }

        // Auto-calculate subtotal
        $this->subtotal = $this->quantity * $this->unitPrice;

        if ($this->id === null) {
            $query = "INSERT INTO `purchase_items` (`purchase_id`, `product_id`, `quantity`, `unit_price`, `subtotal`) 
                      VALUES (:purchase_id, :product_id, :quantity, :unit_price, :subtotal)";
            $stmt = $this->db->prepare($query);
        } else {
            $query = "UPDATE `purchase_items` SET 
                        `purchase_id` = :purchase_id, 
                        `product_id` = :product_id, 
                        `quantity` = :quantity, 
                        `unit_price` = :unit_price, 
                        `subtotal` = :subtotal 
                      WHERE `id` = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':id', $this->id, PDO::PARAM_INT);
        }

        $stmt->bindValue(':purchase_id', $this->purchaseId, PDO::PARAM_INT);
        $stmt->bindValue(':product_id', $this->productId, PDO::PARAM_INT);
        $stmt->bindValue(':quantity', $this->quantity, PDO::PARAM_INT);
        $stmt->bindValue(':unit_price', $this->unitPrice);
        $stmt->bindValue(':subtotal', $this->subtotal);

        $result = $stmt->execute();

        if ($result && $this->id === null) {
            $this->id = (int)$this->db->lastInsertId();
        }

        return $result;
    }

    /**
     * Delete purchase item.
     */
    public function delete(): bool {
        if ($this->id === null) {
            return false;
        }

        $stmt = $this->db->prepare("DELETE FROM `purchase_items` WHERE `id` = :id");
        $stmt->bindValue(':id', $this->id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Map database row to PurchaseItem object.
     */
    /**
     * Find all purchase items.
     */
    public static function findAll(): array {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->query("SELECT * FROM `purchase_items` ORDER BY `id` ASC");
        $items = [];
        while ($row = $stmt->fetch()) {
            $items[] = self::mapRowToModel($row);
        }
        return $items;
    }
}
