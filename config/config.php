<?php
/**
 * Application Configuration
 */

// Display errors for development. Change to 0 in production.
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Timezone setup
date_default_timezone_set('UTC');

// Database configuration
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'inventory_sales_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Encryption settings (AES-256-CBC key, 32 bytes hex encoded or plain)
// DO NOT lose this key. If lost, encrypted database columns cannot be decrypted.
define('ENCRYPTION_KEY', '4e6fcf2281a8b5e6704bb43d68249673998fb1d7634f19b28b7e23114d515a4c'); 

// Security Settings
define('SESSION_NAME', 'INV_SALES_SESS_ID');
define('COOKIE_EXPIRE', 86400 * 30); // 30 days for "remember me"

// Application paths
define('BASE_DIR', dirname(__DIR__));
define('UPLOAD_DIR', BASE_DIR . DIRECTORY_SEPARATOR . 'uploads');

// Default system Fallbacks (Overridden by database settings table if records exist)
define('DEFAULT_STORE_NAME', 'Alpha Inventory & POS System');
define('DEFAULT_CURRENCY', '$');
define('DEFAULT_TAX_RATE', 15.0); // 15%

// Ensure uploads folder exists
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}
