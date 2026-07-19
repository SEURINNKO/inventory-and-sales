<?php
/**
 * Settings and Utilities Controller
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseController.php';

class SettingsController extends BaseController {

    public function __construct() {
        parent::__construct();
        // Settings changes require Administrator privileges
        $this->checkRole(['Administrator']);
    }

    /**
     * Routing dispatcher.
     */
    public function handleRequest(): void {
        $action = $_GET['action'] ?? $_POST['action'] ?? '';
        
        switch ($action) {
            case 'update':
                $this->updateSettings();
                break;
            case 'backup':
                $this->exportDatabaseBackup();
                break;
            default:
                break;
        }
    }

    /**
     * Update settings.
     */
    private function updateSettings(): void {
        $this->validateCsrf();

        $storeName = trim($_POST['store_name'] ?? '');
        $storeAddress = trim($_POST['store_address'] ?? '');
        $storePhone = trim($_POST['store_phone'] ?? '');
        $currency = trim($_POST['currency'] ?? '$');
        $taxRate = (float)($_POST['tax_rate'] ?? 0.00);

        $validator = new Validator($_POST);
        $validator->required('store_name', 'Store name is required.')
                  ->numeric('tax_rate', 'Tax rate must be numeric.')
                  ->positive('tax_rate');

        if (!$validator->isValid()) {
            $_SESSION['errors'] = $validator->getErrors();
            Utility::redirect('settings.php');
        }

        $db = Database::getInstance()->getConnection();

        try {
            $db->beginTransaction();

            $settings = [
                'store_name' => $storeName,
                'store_address' => $storeAddress,
                'store_phone' => $storePhone,
                'currency' => $currency,
                'tax_rate' => number_format($taxRate, 2, '.', '')
            ];

            $stmt = $db->prepare("INSERT INTO `settings` (`setting_key`, `setting_value`) 
                                  VALUES (:key, :value) 
                                  ON DUPLICATE KEY UPDATE `setting_value` = :value");

            foreach ($settings as $key => $value) {
                $stmt->bindValue(':key', $key);
                $stmt->bindValue(':value', $value);
                $stmt->execute();
            }

            $db->commit();
            SessionManager::setFlash('success', 'Settings updated successfully.');

        } catch (Exception $e) {
            $db->rollBack();
            error_log("Settings update failed: " . $e->getMessage());
            SessionManager::setFlash('error', 'Unable to save system settings.');
        }

        Utility::redirect('settings.php');
    }

    /**
     * Export complete database backup as a SQL dump.
     */
    private function exportDatabaseBackup(): void {
        $db = Database::getInstance()->getConnection();
        
        try {
            $tables = [];
            $result = $db->query("SHOW TABLES");
            while ($row = $result->fetch(PDO::FETCH_NUM)) {
                $tables[] = $row[0];
            }

            $sqlDump = "-- Database Backup\n";
            $sqlDump .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
            $sqlDump .= "-- Database: " . DB_NAME . "\n";
            $sqlDump .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

            foreach ($tables as $table) {
                // Get Create Table sql
                $stmt = $db->query("SHOW CREATE TABLE `{$table}`");
                $createRow = $stmt->fetch();
                $sqlDump .= $createRow[1] . ";\n\n";

                // Get Records data
                $stmt = $db->query("SELECT * FROM `{$table}`");
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if (!empty($rows)) {
                    $sqlDump .= "INSERT INTO `{$table}` (";
                    $columns = array_keys($rows[0]);
                    $escapedCols = array_map(fn($c) => "`$c`", $columns);
                    $sqlDump .= implode(', ', $escapedCols) . ") VALUES \n";

                    $valueLines = [];
                    foreach ($rows as $row) {
                        $values = [];
                        foreach ($row as $val) {
                            if ($val === null) {
                                $values[] = "NULL";
                            } else {
                                $escapedVal = addslashes($val);
                                $values[] = "'{$escapedVal}'";
                            }
                        }
                        $valueLines[] = "(" . implode(', ', $values) . ")";
                    }
                    $sqlDump .= implode(",\n", $valueLines) . ";\n\n";
                }
            }

            $sqlDump .= "SET FOREIGN_KEY_CHECKS=1;\n";

            // Download file
            $filename = DB_NAME . '_backup_' . date('Ymd_His') . '.sql';
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($sqlDump));
            echo $sqlDump;
            exit;

        } catch (Exception $e) {
            error_log("Database backup export failed: " . $e->getMessage());
            SessionManager::setFlash('error', 'Critical Error: Unable to perform database backup.');
            Utility::redirect('settings.php');
        }
    }
}
