<?php
/**
 * Abstract Base Model
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/classes/Database.php';
require_once __DIR__ . '/ModelInterface.php';

abstract class BaseModel implements ModelInterface {
    /**
     * Database connection instance.
     *
     * @var PDO
     */
    protected PDO $db;

    /**
     * Constructor
     */
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Helper to retrieve database connection directly.
     */
    protected function getDB(): PDO {
        return $this->db;
    }
}
