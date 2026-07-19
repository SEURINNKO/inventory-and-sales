<?php
/**
 * Category Entity Model Class
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class Category extends BaseModel {
    private ?int $id = null;
    private string $name = '';
    private ?string $description = null;
    private ?string $createdAt = null;
    private ?string $updatedAt = null;

    public function __construct() {
        parent::__construct();
    }

    // Getters and Setters (Encapsulation)
    public function getId(): ?int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getName(): string { return $this->name; }
    public function setName(string $name): void { $this->name = $name; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): void { $this->description = $description; }

    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }

    /**
     * Find category by ID.
     */
    public static function find(int $id): ?Category {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM `categories` WHERE `id` = :id LIMIT 1");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return self::mapRowToModel($row);
    }

    /**
     * Find all categories.
     */
    public static function findAll(): array {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->query("SELECT * FROM `categories` ORDER BY `name` ASC");
        
        $categories = [];
        while ($row = $stmt->fetch()) {
            $categories[] = self::mapRowToModel($row);
        }
        return $categories;
    }

    /**
     * Save category (Insert or Update).
     */
    public function save(): bool {
        if (empty($this->name)) {
            return false;
        }

        if ($this->id === null) {
            $query = "INSERT INTO `categories` (`name`, `description`) VALUES (:name, :description)";
            $stmt = $this->db->prepare($query);
        } else {
            $query = "UPDATE `categories` SET `name` = :name, `description` = :description WHERE `id` = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':id', $this->id, PDO::PARAM_INT);
        }

        $stmt->bindValue(':name', $this->name);
        $stmt->bindValue(':description', $this->description);

        $result = $stmt->execute();

        if ($result && $this->id === null) {
            $this->id = (int)$this->db->lastInsertId();
        }

        return $result;
    }

    /**
     * Delete category.
     */
    public function delete(): bool {
        if ($this->id === null) {
            return false;
        }

        $stmt = $this->db->prepare("DELETE FROM `categories` WHERE `id` = :id");
        $stmt->bindValue(':id', $this->id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Map database row to Category object.
     */
    private static function mapRowToModel(array $row): Category {
        $category = new Category();
        $category->id = (int)$row['id'];
        $category->name = $row['name'];
        $category->description = $row['description'];
        $category->createdAt = $row['created_at'];
        $category->updatedAt = $row['updated_at'];
        return $category;
    }
}
