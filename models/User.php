<?php
/**
 * User Entity Model Class
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';
require_once dirname(__DIR__) . '/classes/Encryption.php';

class User extends BaseModel {
    private ?int $id = null;
    private string $username = '';
    private string $password = '';
    private string $role = 'Sales Staff';
    private string $fullName = '';
    private string $email = '';
    private ?string $phone = null;
    private string $status = 'Active';
    private ?string $rememberToken = null;
    private ?string $createdAt = null;
    private ?string $updatedAt = null;

    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct();
    }

    // Getters and Setters (Encapsulation)
    public function getId(): ?int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }
    
    public function getUsername(): string { return $this->username; }
    public function setUsername(string $username): void { $this->username = $username; }

    public function getPassword(): string { return $this->password; }
    public function setPassword(string $password): void { $this->password = $password; }

    public function getRole(): string { return $this->role; }
    public function setRole(string $role): void { $this->role = $role; }

    public function getFullName(): string { return $this->fullName; }
    public function setFullName(string $fullName): void { $this->fullName = $fullName; }

    public function getEmail(): string { return $this->email; }
    public function setEmail(string $email): void { $this->email = $email; }

    public function getPhone(): ?string { return $this->phone; }
    public function setPhone(?string $phone): void { $this->phone = $phone; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }

    public function getRememberToken(): ?string { return $this->rememberToken; }
    public function setRememberToken(?string $rememberToken): void { $this->rememberToken = $rememberToken; }

    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }

    /**
     * Find a user by ID.
     */
    public static function find(int $id): ?User {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM `users` WHERE `id` = :id LIMIT 1");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return self::mapRowToModel($row);
    }

    /**
     * Find a user by username.
     */
    public static function findByUsername(string $username): ?User {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM `users` WHERE `username` = :username LIMIT 1");
        $stmt->bindValue(':username', $username);
        $stmt->execute();
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return self::mapRowToModel($row);
    }

    /**
     * Find all users.
     */
    public static function findAll(): array {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->query("SELECT * FROM `users` ORDER BY `id` ASC");
        
        $users = [];
        while ($row = $stmt->fetch()) {
            $users[] = self::mapRowToModel($row);
        }
        return $users;
    }

    /**
     * Save the user (Insert or Update).
     */
    public function save(): bool {
        // Enforce validations before saving
        if (empty($this->username) || empty($this->fullName) || empty($this->email)) {
            return false;
        }

        // Encrypt PII fields
        $encryptedName = Encryption::encrypt($this->fullName);
        $encryptedEmail = Encryption::encrypt($this->email);
        $encryptedPhone = $this->phone ? Encryption::encrypt($this->phone) : null;

        if ($this->id === null) {
            // INSERT
            $query = "INSERT INTO `users` (`username`, `password`, `role`, `full_name`, `email`, `phone`, `status`, `remember_token`) 
                      VALUES (:username, :password, :role, :full_name, :email, :phone, :status, :remember_token)";
            $stmt = $this->db->prepare($query);
        } else {
            // UPDATE
            $query = "UPDATE `users` SET 
                        `username` = :username, 
                        `password` = :password, 
                        `role` = :role, 
                        `full_name` = :full_name, 
                        `email` = :email, 
                        `phone` = :phone, 
                        `status` = :status, 
                        `remember_token` = :remember_token 
                      WHERE `id` = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':id', $this->id, PDO::PARAM_INT);
        }

        $stmt->bindValue(':username', $this->username);
        $stmt->bindValue(':password', $this->password);
        $stmt->bindValue(':role', $this->role);
        $stmt->bindValue(':full_name', $encryptedName);
        $stmt->bindValue(':email', $encryptedEmail);
        $stmt->bindValue(':phone', $encryptedPhone);
        $stmt->bindValue(':status', $this->status);
        $stmt->bindValue(':remember_token', $this->rememberToken);

        $result = $stmt->execute();

        if ($result && $this->id === null) {
            $this->id = (int)$this->db->lastInsertId();
        }

        return $result;
    }

    /**
     * Delete user record.
     */
    public function delete(): bool {
        if ($this->id === null) {
            return false;
        }

        $stmt = $this->db->prepare("DELETE FROM `users` WHERE `id` = :id");
        $stmt->bindValue(':id', $this->id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Map database row to User object (handling decryption).
     */
    private static function mapRowToModel(array $row): User {
        $user = new User();
        $user->id = (int)$row['id'];
        $user->username = $row['username'];
        $user->password = $row['password'];
        $user->role = $row['role'];
        $user->fullName = Encryption::decrypt($row['full_name']);
        $user->email = Encryption::decrypt($row['email']);
        $user->phone = $row['phone'] ? Encryption::decrypt($row['phone']) : null;
        $user->status = $row['status'];
        $user->rememberToken = $row['remember_token'];
        $user->createdAt = $row['created_at'];
        $user->updatedAt = $row['updated_at'];
        return $user;
    }
}
