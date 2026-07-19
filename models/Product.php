<?php
/**
 * Product Entity Model Class
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class Product extends BaseModel {
    private ?int $id = null;
    private int $categoryId = 0;
    private ?int $supplierId = null;
    private string $name = '';
    private string $sku = '';
    private ?string $barcode = null;
    private ?string $description = null;
    private float $purchasePrice = 0.00;
    private float $salePrice = 0.00;
    private int $stockQuantity = 0;
    private int $lowStockThreshold = 5;
    private ?string $imagePath = null;
    private string $status = 'Active';
    private ?string $createdAt = null;
    private ?string $updatedAt = null;

    public function __construct() {
        parent::__construct();
    }

    // Getters and Setters (Encapsulation)
    public function getId(): ?int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getCategoryId(): int { return $this->categoryId; }
    public function setCategoryId(int $categoryId): void { $this->categoryId = $categoryId; }

    public function getSupplierId(): ?int { return $this->supplierId; }
    public function setSupplierId(?int $supplierId): void { $this->supplierId = $supplierId; }

    public function getName(): string { return $this->name; }
    public function setName(string $name): void { $this->name = $name; }

    public function getSku(): string { return $this->sku; }
    public function setSku(string $sku): void { $this->sku = $sku; }

    public function getBarcode(): ?string { return $this->barcode; }
    public function setBarcode(?string $barcode): void { $this->barcode = $barcode; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): void { $this->description = $description; }

    public function getPurchasePrice(): float { return $this->purchasePrice; }
    public function setPurchasePrice(float $purchasePrice): void { $this->purchasePrice = $purchasePrice; }

    public function getSalePrice(): float { return $this->salePrice; }
    public function setSalePrice(float $salePrice): void { $this->salePrice = $salePrice; }

    public function getStockQuantity(): int { return $this->stockQuantity; }
    public function setStockQuantity(int $stockQuantity): void { $this->stockQuantity = $stockQuantity; }

    public function getLowStockThreshold(): int { return $this->lowStockThreshold; }
    public function setLowStockThreshold(int $lowStockThreshold): void { $this->lowStockThreshold = $lowStockThreshold; }

    public function getImagePath(): ?string { return $this->imagePath; }
    public function setImagePath(?string $imagePath): void { $this->imagePath = $imagePath; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }

    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }

    /**
     * Find a product by ID.
     */
    public static function find(int $id): ?Product {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM `products` WHERE `id` = :id LIMIT 1");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return self::mapRowToModel($row);
    }

    /**
     * Find a product by barcode.
     */
    public static function findByBarcode(string $barcode): ?Product {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM `products` WHERE `barcode` = :barcode AND `status` = 'Active' LIMIT 1");
        $stmt->bindValue(':barcode', $barcode);
        $stmt->execute();
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return self::mapRowToModel($row);
    }

    /**
     * Find a product by SKU.
     */
    public static function findBySku(string $sku): ?Product {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM `products` WHERE `sku` = :sku LIMIT 1");
        $stmt->bindValue(':sku', $sku);
        $stmt->execute();
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return self::mapRowToModel($row);
    }

    /**
     * Find all products.
     */
    public static function findAll(): array {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->query("SELECT * FROM `products` ORDER BY `name` ASC");
        
        $products = [];
        while ($row = $stmt->fetch()) {
            $products[] = self::mapRowToModel($row);
        }
        return $products;
    }

    /**
     * Search products by SKU, Barcode, or Name.
     */
    public static function search(string $term): array {
        $db = Database::getInstance()->getConnection();
        $query = "SELECT * FROM `products` 
                  WHERE (`name` LIKE :term OR `sku` LIKE :term OR `barcode` LIKE :term) 
                  AND `status` = 'Active' 
                  ORDER BY `name` ASC LIMIT 10";
        $stmt = $db->prepare($query);
        $stmt->bindValue(':term', '%' . $term . '%');
        $stmt->execute();

        $products = [];
        while ($row = $stmt->fetch()) {
            $products[] = self::mapRowToModel($row);
        }
        return $products;
    }

    /**
     * Fetch products that fall below low stock threshold.
     */
    public static function getLowStockProducts(): array {
        $db = Database::getInstance()->getConnection();
        $query = "SELECT * FROM `products` WHERE `stock_quantity` <= `low_stock_threshold` AND `status` = 'Active' ORDER BY `stock_quantity` ASC";
        $stmt = $db->query($query);
        
        $products = [];
        while ($row = $stmt->fetch()) {
            $products[] = self::mapRowToModel($row);
        }
        return $products;
    }

    /**
     * Update stock level directly (within transaction).
     */
    public function updateStock(int $qtyChange): bool {
        if ($this->id === null) {
            return false;
        }

        $newQty = $this->stockQuantity + $qtyChange;
        if ($newQty < 0) {
            return false; // Prevent negative inventory levels
        }

        $stmt = $this->db->prepare("UPDATE `products` SET `stock_quantity` = :qty WHERE `id` = :id");
        $stmt->bindValue(':qty', $newQty, PDO::PARAM_INT);
        $stmt->bindValue(':id', $this->id, PDO::PARAM_INT);
        
        $result = $stmt->execute();
        if ($result) {
            $this->stockQuantity = $newQty;
        }

        return $result;
    }

    /**
     * Save Product (Insert or Update).
     */
    public function save(): bool {
        if (empty($this->name) || empty($this->sku) || $this->categoryId <= 0) {
            return false;
        }

        if ($this->id === null) {
            $query = "INSERT INTO `products` 
                        (`category_id`, `supplier_id`, `name`, `sku`, `barcode`, `description`, `purchase_price`, `sale_price`, `stock_quantity`, `low_stock_threshold`, `image_path`, `status`) 
                      VALUES 
                        (:category_id, :supplier_id, :name, :sku, :barcode, :description, :purchase_price, :sale_price, :stock_quantity, :low_stock_threshold, :image_path, :status)";
            $stmt = $this->db->prepare($query);
        } else {
            $query = "UPDATE `products` SET 
                        `category_id` = :category_id, 
                        `supplier_id` = :supplier_id, 
                        `name` = :name, 
                        `sku` = :sku, 
                        `barcode` = :barcode, 
                        `description` = :description, 
                        `purchase_price` = :purchase_price, 
                        `sale_price` = :sale_price, 
                        `stock_quantity` = :stock_quantity, 
                        `low_stock_threshold` = :low_stock_threshold, 
                        `image_path` = :image_path, 
                        `status` = :status 
                      WHERE `id` = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':id', $this->id, PDO::PARAM_INT);
        }

        $stmt->bindValue(':category_id', $this->categoryId, PDO::PARAM_INT);
        $stmt->bindValue(':supplier_id', $this->supplierId, PDO::PARAM_NULL | PDO::PARAM_INT);
        $stmt->bindValue(':name', $this->name);
        $stmt->bindValue(':sku', $this->sku);
        $stmt->bindValue(':barcode', $this->barcode);
        $stmt->bindValue(':description', $this->description);
        $stmt->bindValue(':purchase_price', $this->purchasePrice);
        $stmt->bindValue(':sale_price', $this->salePrice);
        $stmt->bindValue(':stock_quantity', $this->stockQuantity, PDO::PARAM_INT);
        $stmt->bindValue(':low_stock_threshold', $this->lowStockThreshold, PDO::PARAM_INT);
        $stmt->bindValue(':image_path', $this->imagePath);
        $stmt->bindValue(':status', $this->status);

        $result = $stmt->execute();

        if ($result && $this->id === null) {
            $this->id = (int)$this->db->lastInsertId();
        }

        return $result;
    }

    /**
     * Delete Product.
     */
    public function delete(): bool {
        if ($this->id === null) {
            return false;
        }

        $stmt = $this->db->prepare("DELETE FROM `products` WHERE `id` = :id");
        $stmt->bindValue(':id', $this->id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Map database row to Product object.
     */
    private static function mapRowToModel(array $row): Product {
        $product = new Product();
        $product->id = (int)$row['id'];
        $product->categoryId = (int)$row['category_id'];
        $product->supplierId = $row['supplier_id'] !== null ? (int)$row['supplier_id'] : null;
        $product->name = $row['name'];
        $product->sku = $row['sku'];
        $product->barcode = $row['barcode'];
        $product->description = $row['description'];
        $product->purchasePrice = (float)$row['purchase_price'];
        $product->salePrice = (float)$row['sale_price'];
        $product->stockQuantity = (int)$row['stock_quantity'];
        $product->lowStockThreshold = (int)$row['low_stock_threshold'];
        $product->imagePath = $row['image_path'];
        $product->status = $row['status'];
        $product->createdAt = $row['created_at'];
        $product->updatedAt = $row['updated_at'];
        return $product;
    }
}
