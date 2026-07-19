<?php
/**
 * Inventory Adjustment Model Class
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';
require_once __DIR__ . '/Product.php';

class Inventory extends BaseModel {
    private ?int $id = null;
    private int $productId = 0;
    private int $userId = 0;
    private string $type = 'Adjustment'; // Addition, Subtraction, Adjustment
    private int $quantity = 0;
    private string $reason = '';
    private ?string $createdAt = null;

    public function __construct() {
        parent::__construct();
    }

    // Getters and Setters (Encapsulation)
    public function getId(): ?int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getProductId(): int { return $this->productId; }
    public function setProductId(int $productId): void { $this->productId = $productId; }

    public function getUserId(): int { return $this->userId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }

    public function getType(): string { return $this->type; }
    public function setType(string $type): void { $this->type = $type; }

    public function getQuantity(): int { return $this->quantity; }
    public function setQuantity(int $quantity): void { $this->quantity = $quantity; }

    public function getReason(): string { return $this->reason; }
    public function setReason(string $reason): void { $this->reason = $reason; }

    public function getCreatedAt(): ?string { return $this->createdAt; }

    /**
     * Required by ModelInterface - Find single adjustment.
     */
    public static function find(int $id): ?Inventory {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM `inventory_adjustments` WHERE `id` = :id LIMIT 1");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return self::mapRowToModel($row);
    }

    /**
     * Required by ModelInterface - Find all adjustments.
     */
    public static function findAll(): array {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->query("SELECT * FROM `inventory_adjustments` ORDER BY `created_at` DESC");
        
        $logs = [];
        while ($row = $stmt->fetch()) {
            $logs[] = self::mapRowToModel($row);
        }
        return $logs;
    }

    /**
     * Find adjustments for a specific product.
     *
     * @param int $productId
     * @return Inventory[]
     */
    public static function findByProductId(int $productId): array {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM `inventory_adjustments` WHERE `product_id` = :product_id ORDER BY `created_at` DESC");
        $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
        $stmt->execute();

        $logs = [];
        while ($row = $stmt->fetch()) {
            $logs[] = self::mapRowToModel($row);
        }
        return $logs;
    }

    /**
     * Log a new inventory adjustment and update product stock in a database transaction.
     *
     * @param int $productId
     * @param int $userId
     * @param string $type 'Addition', 'Subtraction', or 'Adjustment'
     * @param int $qty Quantity changed
     * @param string $reason
     * @return bool
     */
    public static function logAdjustment(int $productId, int $userId, string $type, int $qty, string $reason): bool {
        $db = Database::getInstance()->getConnection();
        $product = Product::find($productId);
        if (!$product) {
            return false;
        }

        try {
            $db->beginTransaction();

            // 1. Write the log entry
            $stmt = $db->prepare("INSERT INTO `inventory_adjustments` (`product_id`, `user_id`, `type`, `quantity`, `reason`) 
                                  VALUES (:product_id, :user_id, :type, :quantity, :reason)");
            $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':type', $type);
            $stmt->bindValue(':quantity', $qty, PDO::PARAM_INT);
            $stmt->bindValue(':reason', $reason);
            $stmt->execute();

            // 2. Adjust Product Quantity
            // Additions increase stock, subtractions decrease it. 
            // An 'Adjustment' could replace it or adjust it; we'll treat it as standard delta depending on context.
            // Let's implement relative delta:
            $delta = $qty;
            if ($type === 'Subtraction') {
                $delta = -$qty;
            }

            if (!$product->updateStock($delta)) {
                throw new Exception("Insufficient stock or invalid product update operation.");
            }

            $db->commit();
            return true;
        } catch (Exception $e) {
            $db->rollBack();
            error_log("Inventory logAdjustment transaction failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Implements ModelInterface CRUD requirements.
     */
    public function save(): bool {
        if ($this->productId <= 0 || $this->userId <= 0 || $this->quantity <= 0) {
            return false;
        }

        return self::logAdjustment($this->productId, $this->userId, $this->type, $this->quantity, $this->reason);
    }

    /**
     * Implements ModelInterface CRUD requirements.
     */
    public function delete(): bool {
        // Log entries are read-only and immutable for audit compliance.
        return false;
    }

    /**
     * Map database row to Inventory object.
     */
    private static function mapRowToModel(array $row): Inventory {
        $log = new Inventory();
        $log->id = (int)$row['id'];
        $log->productId = (int)$row['product_id'];
        $log->userId = (int)$row['user_id'];
        $log->type = $row['type'];
        $log->quantity = (int)$row['quantity'];
        $log->reason = $row['reason'];
        $log->createdAt = $row['created_at'];
        return $log;
    }
}
