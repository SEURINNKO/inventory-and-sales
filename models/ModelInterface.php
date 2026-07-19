<?php
/**
 * Model CRUD Interface
 */

declare(strict_types=1);

interface ModelInterface {
    /**
     * Find a single record by primary key ID.
     *
     * @param int $id
     * @return mixed Model instance or null if not found
     */
    public static function find(int $id);

    /**
     * Find all records in the table.
     *
     * @return array Array of model objects
     */
    public static function findAll(): array;

    /**
     * Persist current model state into the database (Insert or Update).
     *
     * @return bool
     */
    public function save(): bool;

    /**
     * Delete the record corresponding to the current model instance.
     *
     * @return bool
     */
    public function delete(): bool;
}
