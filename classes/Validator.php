<?php
/**
 * User Input Validation and Sanitization Class
 */

declare(strict_types=1);

class Validator {
    private array $errors = [];
    private array $data = [];

    /**
     * Constructor
     *
     * @param array $source Normally $_POST or $_GET
     */
    public function __construct(array $source) {
        $this->data = $source;
    }

    /**
     * Sanitize input value to prevent XSS.
     *
     * @param string $value
     * @return string
     */
    public static function sanitize(string $value): string {
        return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Check if a field exists and is not empty.
     *
     * @param string $field
     * @param string $errorMessage
     * @return $this
     */
    public function required(string $field, string $errorMessage = "This field is required."): self {
        $value = $this->data[$field] ?? null;
        if ($value === null || (is_string($value) && trim($value) === '')) {
            $this->addError($field, $errorMessage);
        }
        return $this;
    }

    /**
     * Validate email format.
     *
     * @param string $field
     * @param string $errorMessage
     * @return $this
     */
    public function email(string $field, string $errorMessage = "Invalid email format."): self {
        $value = $this->data[$field] ?? null;
        if (!empty($value)) {
            if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $this->addError($field, $errorMessage);
            }
        }
        return $this;
    }

    /**
     * Validate numeric fields.
     *
     * @param string $field
     * @param string $errorMessage
     * @return $this
     */
    public function numeric(string $field, string $errorMessage = "Must be a numeric value."): self {
        $value = $this->data[$field] ?? null;
        if ($value !== null && $value !== '') {
            if (!is_numeric($value)) {
                $this->addError($field, $errorMessage);
            }
        }
        return $this;
    }

    /**
     * Validate integer fields.
     */
    public function integer(string $field, string $errorMessage = "Must be an integer value."): self {
        $value = $this->data[$field] ?? null;
        if ($value !== null && $value !== '') {
            if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                $this->addError($field, $errorMessage);
            }
        }
        return $this;
    }

    /**
     * Validate value is positive (>= 0).
     */
    public function positive(string $field, string $errorMessage = "Must be greater than or equal to zero."): self {
        $value = $this->data[$field] ?? null;
        if ($value !== null && $value !== '') {
            if (floatval($value) < 0) {
                $this->addError($field, $errorMessage);
            }
        }
        return $this;
    }

    /**
     * Validate minimum string length.
     */
    public function minLength(string $field, int $min, string $errorMessage = ""): self {
        $value = $this->data[$field] ?? '';
        if (strlen(trim($value)) < $min) {
            $msg = $errorMessage ?: "Must be at least {$min} characters long.";
            $this->addError($field, $msg);
        }
        return $this;
    }

    /**
     * Validate maximum string length.
     */
    public function maxLength(string $field, int $max, string $errorMessage = ""): self {
        $value = $this->data[$field] ?? '';
        if (strlen(trim($value)) > $max) {
            $msg = $errorMessage ?: "Must be at most {$max} characters long.";
            $this->addError($field, $msg);
        }
        return $this;
    }

    /**
     * Validate that two fields match (e.g. password confirm).
     */
    public function matches(string $field1, string $field2, string $errorMessage = "Fields do not match."): self {
        $val1 = $this->data[$field1] ?? '';
        $val2 = $this->data[$field2] ?? '';
        if ($val1 !== $val2) {
            $this->addError($field2, $errorMessage);
        }
        return $this;
    }

    /**
     * Check if a value is unique in a database table.
     */
    public function unique(string $field, string $table, string $column, ?int $excludeId = null, string $errorMessage = "Value already exists."): self {
        $value = $this->data[$field] ?? null;
        if (empty($value)) {
            return $this;
        }

        require_once __DIR__ . '/Database.php';
        $db = Database::getInstance()->getConnection();

        $query = "SELECT COUNT(*) FROM `{$table}` WHERE `{$column}` = :value";
        if ($excludeId !== null) {
            $query .= " AND `id` != :exclude_id";
        }

        $stmt = $db->prepare($query);
        $stmt->bindValue(':value', $value);
        if ($excludeId !== null) {
            $stmt->bindValue(':exclude_id', $excludeId);
        }
        $stmt->execute();
        
        if ($stmt->fetchColumn() > 0) {
            $this->addError($field, $errorMessage);
        }

        return $this;
    }

    /**
     * Add validation error.
     */
    public function addError(string $field, string $message): void {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
    }

    /**
     * Check if validation passed.
     */
    public function isValid(): bool {
        return empty($this->errors);
    }

    /**
     * Get validation errors.
     */
    public function getErrors(): array {
        return $this->errors;
    }
}
