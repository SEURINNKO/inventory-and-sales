<?php
/**
 * Supplier Entity Model Class
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';
require_once dirname(__DIR__) . '/classes/Encryption.php';

class Supplier extends BaseModel {
    private ?int $id = null;
    private string $name = '';
    private string $contactName = '';
    private string $email = '';
    private string $phone = '';
    private ?string $address = null;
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

    public function getContactName(): string { return $this->contactName; }
    public function setContactName(string $contactName): void { $this->contactName = $contactName; }

    public function getEmail(): string { return $this->email; }
    public function setEmail(string $email): void { $this->email = $email; }

    public function getPhone(): string { return $this->phone; }
    public function setPhone(string $phone): void { $this->phone = $phone; }

    public function getAddress(): ?string { return $this->address; }
    public function setAddress(?string $address): void { $this->address = $address; }

    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }

    /**
     * Find supplier by ID.
     */
    public static function find(int $id): ?Supplier {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM `suppliers` WHERE `id` = :id LIMIT 1");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return self::mapRowToModel($row);
    }

    /**
     * Find all suppliers.
     */
    public static function findAll(): array {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->query("SELECT * FROM `suppliers` ORDER BY `name` ASC");
        
        $suppliers = [];
        while ($row = $stmt->fetch()) {
            $suppliers[] = self::mapRowToModel($row);
        }
        return $suppliers;
    }

    /**
     * Save supplier (Insert or Update).
     */
    public function save(): bool {
        if (empty($this->name) || empty($this->contactName) || empty($this->email)) {
            return false;
        }

        // Encrypt PII
        $encryptedContact = Encryption::encrypt($this->contactName);
        $encryptedEmail = Encryption::encrypt($this->email);
        $encryptedPhone = Encryption::encrypt($this->phone);
        $encryptedAddress = $this->address ? Encryption::encrypt($this->address) : null;

        if ($this->id === null) {
            $query = "INSERT INTO `suppliers` (`name`, `contact_name`, `email`, `phone`, `address`) 
                      VALUES (:name, :contact_name, :email, :phone, :address)";
            $stmt = $this->db->prepare($query);
        } else {
            $query = "UPDATE `suppliers` SET 
                        `name` = :name, 
                        `contact_name` = :contact_name, 
                        `email` = :email, 
                        `phone` = :phone, 
                        `address` = :address 
                      WHERE `id` = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':id', $this->id, PDO::PARAM_INT);
        }

        $stmt->bindValue(':name', $this->name);
        $stmt->bindValue(':contact_name', $encryptedContact);
        $stmt->bindValue(':email', $encryptedEmail);
        $stmt->bindValue(':phone', $encryptedPhone);
        $stmt->bindValue(':address', $encryptedAddress);

        $result = $stmt->execute();

        if ($result && $this->id === null) {
            $this->id = (int)$this->db->lastInsertId();
        }

        return $result;
    }

    /**
     * Delete supplier.
     */
    public function delete(): bool {
        if ($this->id === null) {
            return false;
        }

        $stmt = $this->db->prepare("DELETE FROM `suppliers` WHERE `id` = :id");
        $stmt->bindValue(':id', $this->id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Map database row to Supplier object.
     */
    private static function mapRowToModel(array $row): Supplier {
        $supplier = new Supplier();
        $supplier->id = (int)$row['id'];
        $supplier->name = $row['name'];
        $supplier->contactName = Encryption::decrypt($row['contact_name']);
        $supplier->email = Encryption::decrypt($row['email']);
        $supplier->phone = Encryption::decrypt($row['phone']);
        $supplier->address = $row['address'] ? Encryption::decrypt($row['address']) : null;
        $supplier->createdAt = $row['created_at'];
        $supplier->updatedAt = $row['updated_at'];
        return $supplier;
    }
}
