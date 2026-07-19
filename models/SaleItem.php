<?php
/**
 * SaleItem Entity Model Class
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class SaleItem extends BaseModel {
    private ?int $id = null;
    private int $saleId = 0;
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

    public function getSaleId(): int { return $this->saleId; }
    public function setSaleId(int $saleId): void { $this->saleId = $saleId; }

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
     * Find sale item by ID.
     */
    public static function find(int $id): ?SaleItem {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM `sale_items` WHERE `id` = :id LIMIT 1");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return self::mapRowToModel($row);
    }

    /**
     * Find sale items by Sale ID.
     *
     * @param int $saleId
     * @return SaleItem[]
     */
    public static function findBySaleId(int $saleId): array {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM `sale_items` WHERE `sale_id` = :sale_id ORDER BY `id` ASC");
        $stmt->bindValue(':sale_id', $saleId, PDO::PARAM_INT);
        $stmt->execute();

        $items = [];
        while ($row = $stmt->fetch()) {
            $items[] = self::mapRowToModel($row);
        }
        return $items;
    }

    /**
     * Save sale item.
     */
    public function save(): bool {
        if ($this->saleId <= 0 || $this->productId <= 0 || $this->quantity <= 0) {
            return false;
        }

        // Auto calculate subtotal
        $this->subtotal = $this->quantity * $this->unitPrice;

        if ($this->id === null) {
            $query = "INSERT INTO `sale_items` (`sale_id`, `product_id`, `quantity`, `unit_price`, `subtotal`) 
                      VALUES (:sale_id, :product_id, :quantity, :unit_price, :subtotal)";
            $stmt = $this->db->prepare($query);
        } else {
            $query = "UPDATE `sale_items` SET 
                        `sale_id` = :sale_id, 
                        `product_id` = :product_id, 
                        `quantity` = :quantity, 
                        `unit_price` = :unit_price, 
                        `subtotal` = :subtotal 
                      WHERE `id` = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':id', $this->id, PDO::PARAM_INT);
        }

        $stmt->bindValue(':sale_id', $this->saleId, PDO::PARAM_INT);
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
     * Delete sale item.
     */
    public function delete(): bool {
        if ($this->id === null) {
            return false;
        }

        $stmt = $this->db->prepare("DELETE FROM `sale_items` WHERE `id` = :id");
        $stmt->bindValue(':id', $this->id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Map database row to SaleItem object.
     */
    private static function mapRowToModel(array $row): SaleItem {
        $item = new SaleItem();
        $item->id = (int)$row['id'];
        $item->saleId = (int)$row['sale_id'];
        $item->productId = (int)$row['product_id'];
        $item->quantity = (int)$row['quantity'];
        $item->unitPrice = (float)$row['unit_price'];
        $item->subtotal = (float)$row['subtotal'];
        $item->createdAt = $row['created_at'];
        $item->updatedAt = $row['updated_at'];
        return $item;
    }
    /**
     * Find all sale items.
     */
    public static function findAll(): array {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->query("SELECT * FROM `sale_items` ORDER BY `id` ASC");
        $items = [];
        while ($row = $stmt->fetch()) {
            $items[] = self::mapRowToModel($row);
        }
        return $items;
    }
}

