-- MySQL Database Schema for Inventory and Sales Management System
-- Designed in 3rd Normal Form (3NF)

CREATE DATABASE IF NOT EXISTS `inventory_sales_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `inventory_sales_db`;

-- Turn off foreign key checks for a clean drop and recreate
SET FOREIGN_KEY_CHECKS = 0;

-- Drop tables in reverse dependency order
DROP TABLE IF EXISTS `inventory_adjustments`;
DROP TABLE IF EXISTS `inventory_transactions`;
DROP TABLE IF EXISTS `sale_items`;
DROP TABLE IF EXISTS `sales`;
DROP TABLE IF EXISTS `purchase_items`;
DROP TABLE IF EXISTS `purchases`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `customers`;
DROP TABLE IF EXISTS `suppliers`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `settings`;

-- 1. Settings Table
CREATE TABLE `settings` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `setting_key` VARCHAR(50) NOT NULL UNIQUE,
    `setting_value` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_settings_key` (`setting_key`)
) ENGINE=InnoDB;

-- 2. Users Table
-- Email, phone, and full_name are encrypted using AES-256-CBC.
CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('Administrator', 'Sales Staff') NOT NULL DEFAULT 'Sales Staff',
    `full_name` VARCHAR(512) NOT NULL, -- Encrypted
    `email` VARCHAR(512) NOT NULL,      -- Encrypted
    `phone` VARCHAR(512) NULL,          -- Encrypted
    `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
    `remember_token` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_users_username` (`username`),
    INDEX `idx_users_role` (`role`)
) ENGINE=InnoDB;

-- 3. Categories Table
CREATE TABLE `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE,
    `description` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_categories_name` (`name`)
) ENGINE=InnoDB;

-- 4. Suppliers Table
-- Email, phone, contact_name, and address are encrypted.
CREATE TABLE `suppliers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL UNIQUE,
    `contact_name` VARCHAR(512) NOT NULL, -- Encrypted
    `email` VARCHAR(512) NOT NULL,        -- Encrypted
    `phone` VARCHAR(512) NOT NULL,        -- Encrypted
    `address` TEXT NULL,                  -- Encrypted
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_suppliers_name` (`name`)
) ENGINE=InnoDB;

-- 5. Customers Table
-- Email, phone, and address are encrypted.
CREATE TABLE `customers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(512) NULL,          -- Encrypted
    `phone` VARCHAR(512) NULL,          -- Encrypted
    `address` TEXT NULL,                -- Encrypted
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_customers_name` (`name`)
) ENGINE=InnoDB;

-- 6. Products Table
CREATE TABLE `products` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `category_id` INT NOT NULL,
    `supplier_id` INT NULL,
    `name` VARCHAR(150) NOT NULL,
    `sku` VARCHAR(50) NOT NULL UNIQUE,
    `barcode` VARCHAR(50) NULL UNIQUE,
    `description` TEXT NULL,
    `purchase_price` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `sale_price` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `stock_quantity` INT NOT NULL DEFAULT 0,
    `low_stock_threshold` INT NOT NULL DEFAULT 5,
    `image_path` VARCHAR(255) NULL,
    `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_products_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_products_sku` (`sku`),
    INDEX `idx_products_barcode` (`barcode`),
    INDEX `idx_products_name` (`name`)
) ENGINE=InnoDB;

-- 7. Purchases Table
CREATE TABLE `purchases` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `supplier_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `purchase_no` VARCHAR(50) NOT NULL UNIQUE,
    `total_amount` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `status` ENUM('Pending', 'Received', 'Cancelled') NOT NULL DEFAULT 'Pending',
    `purchase_date` DATE NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_purchases_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_purchases_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX `idx_purchases_no` (`purchase_no`),
    INDEX `idx_purchases_date` (`purchase_date`)
) ENGINE=InnoDB;

-- 8. Purchase Items Table
CREATE TABLE `purchase_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `purchase_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `quantity` INT NOT NULL,
    `unit_price` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `subtotal` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_items_purchase` FOREIGN KEY (`purchase_id`) REFERENCES `purchases` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX `idx_purchase_items_purchase` (`purchase_id`),
    INDEX `idx_purchase_items_product` (`product_id`)
) ENGINE=InnoDB;

-- 9. Sales Table
CREATE TABLE `sales` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `customer_id` INT NULL,
    `user_id` INT NOT NULL,
    `invoice_no` VARCHAR(50) NOT NULL UNIQUE,
    `total_amount` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `discount_amount` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `tax_amount` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `net_amount` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `payment_method` ENUM('Cash', 'Card', 'Mobile Payment') NOT NULL DEFAULT 'Cash',
    `status` ENUM('Paid', 'Refunded', 'Cancelled') NOT NULL DEFAULT 'Paid',
    `sale_date` DATE NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_sales_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_sales_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX `idx_sales_invoice` (`invoice_no`),
    INDEX `idx_sales_date` (`sale_date`)
) ENGINE=InnoDB;

-- 10. Sale Items Table
CREATE TABLE `sale_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `sale_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `quantity` INT NOT NULL,
    `unit_price` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `subtotal` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_sale_items_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_sale_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX `idx_sale_items_sale` (`sale_id`),
    INDEX `idx_sale_items_product` (`product_id`)
) ENGINE=InnoDB;

-- 11. Inventory Adjustments Table
CREATE TABLE `inventory_adjustments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `product_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `type` ENUM('Addition', 'Subtraction', 'Adjustment') NOT NULL,
    `quantity` INT NOT NULL,
    `reason` TEXT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_adjustments_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_adjustments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX `idx_adjustments_product` (`product_id`),
    INDEX `idx_adjustments_created` (`created_at`)
) ENGINE=InnoDB;

-- Turn foreign key checks back on
SET FOREIGN_KEY_CHECKS = 1;


-- ==========================================
-- SEED DATA
-- ==========================================

-- 1. Default settings
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES 
('store_name', 'Alpha Inventory & POS System'),
('store_address', '100 Tech Lane, Silicon City, SC 94016'),
('store_phone', '+1 (555) 123-4567'),
('currency', '$'),
('tax_rate', '15.00');

-- 2. Default Users
-- Default passwords:
-- admin -> admin123
-- staff -> staff123
-- PII values below are AES-256-CBC encrypted using the ENCRYPTION_KEY "4e6fcf2281a8b5e6704bb43d68249673998fb1d7634f19b28b7e23114d515a4c"
-- Plaintext credentials for seed:
-- Username: admin, Full Name: Administrator User, Email: admin@alpha.local, Phone: +15550001111
-- Username: staff, Full Name: Sales Assistant, Email: staff@alpha.local, Phone: +15552223333

INSERT INTO `users` (`id`, `username`, `password`, `role`, `full_name`, `email`, `phone`, `status`) VALUES
(1, 'admin', '$2y$10$gDmODABMN.RaTkFSBOzWru4iSr7GOIry./zofN4XhrO7AFwtDSS9q', 'Administrator', 
 '8W4wpCzukTwUmWTYxFIkxg==:EakPF+pLQc8tr6r7wbTqFAePr0Ce6WdCF6J+Jg7rOt0=:2+RC00JoeeqcDHIO2OzJ+J2l37hj/m88eHW1hwT1Kg0=', -- "Administrator User" encrypted
 'Y7D9TwuZNHRufOONlB5cig==:Ga2etnWAE6lYheoaygsKKj+9Y8JZQrlm32O9upYAi78=:aCjEPdeDflwj7mV6FLrm5RJlzRcErveuWlgTXzpLefA=', -- "admin@alpha.local" encrypted
 'eY7HTouGubWvyMeuhMzw6w==:9cav8l3CwNerTgdCPYGZ4w==:aQsUtz0P6y//omf+NMrtTWUIIBOfDCXEVKwaOEZfJi0=', -- "+15550001111" encrypted
 'Active'),
(2, 'staff', '$2y$10$AFPVJyGsXfLIeUiRgoD8DebOAUSPcHNZn915TXDe1PLBLhhScxWQu', 'Sales Staff', 
 'KBD1L+km/NGZNkU02AJPHA==:rQ9Y+Bu9hupkp9HwEzQqYg==:vPyDqWIXREVnCeG6QZuN2vwMK42A+AJEvu+bbca+3BI=', -- "Sales Assistant" encrypted
 'kSOQoMr5EYyDoW9kOYCh3g==:YOlXwEpE/9Vmo4mXdw5eYVEc0I2nkqWFKvWJpVHmiZ8=:iiYYzFM54ruHmIe71BzeecvIWQHVF2RER9AaNtSz1CU=', -- "staff@alpha.local" encrypted
 'BOaKWFcO/sY73i41iMhtAg==:HZz62wo6s0aaptsvgLx4Fw==:W8b0Bbun40Bhqq87q13+YQRB4Jk/GWY9Z5/xivtwn90=', -- "+15552223333" encrypted
 'Active');

-- 3. Default Categories
INSERT INTO `categories` (`id`, `name`, `description`) VALUES
(1, 'Electronics', 'Phones, laptops, accessories, and widgets'),
(2, 'Apparel', 'Clothing, shoes, hats, and sportswear'),
(3, 'Groceries', 'Beverages, canned goods, fresh foods, and snacks'),
(4, 'Office Supplies', 'Paper, pens, binders, and organizational tools');

-- 4. Default Suppliers (Contact info is encrypted)
-- Plaintext for seed:
-- TechDistributors: Contact: John Tech, Email: john@techdist.com, Phone: +15559998888, Address: 50 Silicon Valley
-- GlobalFashion: Contact: Anna Fashion, Email: anna@globalfashion.com, Phone: +15554445555, Address: 200 Fashion Avenue
INSERT INTO `suppliers` (`id`, `name`, `contact_name`, `email`, `phone`, `address`) VALUES
(1, 'Tech Distributors Inc.', 
 'lf4fgYDsXASLvcqjw8L7Bw==:o4zCM9ViDNwJub2bq208yQ==:QkG9Aelm82BEfq3mEeK94PqXQwtsrbstUsDpqnltjow=', 
 '1HhAdZ8CUpXL+Q2O56DBNA==:1Zo5plY4TzakNyO9fRo4/Ruq1wpzN/zpQWhbWZJrz58=:s+MeUZyU1dsFUeFWadk3U3N9y39v0harzaUzI6DRgX0=', 
 'e+dfFgAuHMyk0jseF3mA9Q==:fk6esv/W/nVaLmDLj7UF5w==:YLzrP7m0xwBOBPhjnYAEDV2lqCiJLQIfqWGrqPtGj7s=', 
 'R8MsHzudvDWatq53eVHKIg==:r6YoERJjWYe9jeK0CWz7BCx9j+S6yZjN3lstJAWHUSo=:5mQcHtHoTrWO88iT3VYOmFRx+ghGhlfkmplqc44rhYs='),
(2, 'Global Fashion Wholesalers', 
 'JwXepJitvWh4/S7XwuUUMw==:5mYVGyoHifgp+2b+kVlgmg==:dbV7NNxTL1fbIj+XzXeQxbTnI0nq3mfg1WAEjclIAf4=', 
 'a6nz1/lrq//Nwadfy5oHeQ==:G0XHNsMv+SOwpvJjkRq8m9pUtzwzLh0l88YQ0G1Lvqk=:vPakQW4GVi3DH4deWu+JAwy/RfGuVsy7yuluxwbNxTg=', 
 'SqgooB8IhJfEA/Mh+wdB+g==:uxcJPj0x+xskVK0S2u+12w==:JBImSM8NGKYApYKxNRzxGa9Wt9R0JzJThFjsZHf2g+w=', 
 'ooaIyhDuchMDXFsL5Cq7eg==:a8CO5DqwuZuc4wGc97O0AsWtM+eRa3nZSSbJCPiBgy0=:XLLMJwbqLL//vRl+Nqy1+2wNTG8n0C2UNyaN0b0B/Dw=');

-- 5. Default Customers (Contact info is encrypted)
-- Plaintext for seed:
-- Walk-in Customer: Email: walkin@alpha.local, Phone: +15551112222, Address: Counter Sale
INSERT INTO `customers` (`id`, `name`, `email`, `phone`, `address`) VALUES
(1, 'Walk-in Customer', 
 '6msV4WMNhvMgAZ5xO3fuuw==:sGt7GJs05F/ZsRm/el3RHShU8i19UWd39WDsDZYsA90=:N6guaMIhZPelDBIichk93ZLgIw5EiEQmjdkop7Yylsw=', 
 '3bNkBifh1N+ZsC2BWDzaow==:XXnxLPfD4rnBlpXEcQDFHA==:uRbobQFaJvQJEHpOpC208LYsFzS4yO/WU7h2s0Yx/TY=', 
 '2mahBLk+yv3vjMQExfoyZw==:J/WwPZ0Glo8weTIscoJquA==:X0pTS7w7Ii9gBWsskD4grA+KHo15VwUqm+dbWogpEvI=');

-- 6. Default Products
INSERT INTO `products` (`id`, `category_id`, `supplier_id`, `name`, `sku`, `barcode`, `description`, `purchase_price`, `sale_price`, `stock_quantity`, `low_stock_threshold`, `image_path`) VALUES
(1, 1, 1, 'iPhone 15 Pro 256GB', 'IP15P256', '195949000123', 'Apple smartphone with titanium casing', 850.00, 999.00, 15, 3, NULL),
(2, 1, 1, 'Logitech MX Master 3S', 'MXM3S', '097855123456', 'Ergonomic wireless mouse with silent clicks', 70.00, 99.00, 3, 5, NULL),
(3, 2, 2, 'Vintage Leather Jacket', 'VLJ-L', '887255987654', 'Brown distressed cowhide leather jacket (Large)', 120.00, 249.00, 8, 2, NULL),
(4, 3, NULL, 'Premium Organic Coffee Beans 1kg', 'COF-1KG', '012345678901', 'Medium roast arabica whole bean coffee', 15.00, 29.90, 45, 10, NULL);

