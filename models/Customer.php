<?php
/**
 * Customer Entity Model Class
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';
require_once dirname(__DIR__) . '/classes/Encryption.php';

class Customer extends BaseModel {
    private ?int $id = null;
    private string $name = '';
    private ?string $email = null;
    private ?string $phone = null;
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

    public function getEmail(): ?string { return $this->email; }
    public function setEmail(?string $email): void { $this->email = $email; }

    public function getPhone(): ?string { return $this->phone; }
    public function setPhone(?string $phone): void { $this->phone = $phone; }

    public function getAddress(): ?string { return $this->address; }
    public function setAddress(?string $address): void { $this->address = $address; }

    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }

    /**
     * Find customer by ID.
     */
    public static function find(int $id): ?Customer {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM `customers` WHERE `id` = :id LIMIT 1");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return self::mapRowToModel($row);
    }

    /**
     * Find all customers.
     */
    public static function findAll(): array {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->query("SELECT * FROM `customers` ORDER BY `name` ASC");
        
        $customers = [];
        while ($row = $stmt->fetch()) {
            $customers[] = self::mapRowToModel($row);
        }
        return $customers;
    }

    /**
     * Save customer (Insert or Update).
     */
    public function save(): bool {
        if (empty($this->name)) {
            return false;
        }

        // Encrypt PII
        $encryptedEmail = $this->email ? Encryption::encrypt($this->email) : null;
        $encryptedPhone = $this->phone ? Encryption::encrypt($this->phone) : null;
        $encryptedAddress = $this->address ? Encryption::encrypt($this->address) : null;

        if ($this->id === null) {
            $query = "INSERT INTO `customers` (`name`, `email`, `phone`, `address`) VALUES (:name, :email, :phone, :address)";
            $stmt = $this->db->prepare($query);
        } else {
            $query = "UPDATE `customers` SET `name` = :name, `email` = :email, `phone` = :phone, `address` = :address WHERE `id` = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':id', $this->id, PDO::PARAM_INT);
        }

        $stmt->bindValue(':name', $this->name);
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
     * Delete customer.
     */
    public function delete(): bool {
        if ($this->id === null) {
            return false;
        }

        $stmt = $this->db->prepare("DELETE FROM `customers` WHERE `id` = :id");
        $stmt->bindValue(':id', $this->id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Map database row to Customer object.
     */
    private static function mapRowToModel(array $row): Customer {
        $customer = new Customer();
        $customer->id = (int)$row['id'];
        $customer->name = $row['name'];
        $customer->email = $row['email'] ? Encryption::decrypt($row['email']) : null;
        $customer->phone = $row['phone'] ? Encryption::decrypt($row['phone']) : null;
        $customer->address = $row['address'] ? Encryption::decrypt($row['address']) : null;
        $customer->createdAt = $row['created_at'];
        $customer->updatedAt = $row['updated_at'];
        return $customer;
    }
}
