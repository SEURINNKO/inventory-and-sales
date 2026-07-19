<?php
/**
 * Database Connection Manager (Singleton Pattern)
 */

declare(strict_types=1);

class Database {
    private static ?Database $instance = null;
    private ?PDO $conn = null;

    // Private constructor to prevent direct instantiation
    private function __construct() {
        require_once dirname(__DIR__) . '/config/config.php';

        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            // Enable persistent connections for performance (optional, default disabled)
            PDO::ATTR_PERSISTENT         => false,
        ];

        try {
            $this->conn = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Log error or display a generic database error (avoid leaking credentials in production)
            error_log("Database connection failure: " . $e->getMessage());
            die("Critical Error: Unable to connect to the database system. Please check configuration settings.");
        }
    }

    // Prevent cloning of the instance
    private function __clone() {}

    // Prevent unserializing of the instance
    public function __wakeup() {}

    /**
     * Get the single instance of the Database class.
     *
     * @return Database
     */
    public static function getInstance(): Database {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    /**
     * Retrieve the PDO connection object.
     *
     * @return PDO
     */
    public function getConnection(): PDO {
        return $this->conn;
    }
}
