-- RepairTrack Supplies, Parts Inventory & Procurement Migration
-- Additive & idempotent: safe to run on an existing repairtrack database.

USE `repairtrack`;

-- 1. Branch Supplies / Parts Inventory
CREATE TABLE IF NOT EXISTS `supplies` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `branch_id` INT UNSIGNED NOT NULL,
    `sku` VARCHAR(40) NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `category` ENUM(
        'Screen',
        'Battery',
        'Charging Port',
        'Board/IC',
        'Keyboard/Trackpad',
        'Storage/RAM',
        'Cooling/Fan',
        'Housing/Glass',
        'Accessory',
        'Other'
    ) NOT NULL DEFAULT 'Other',
    `compatible_device` VARCHAR(150) NOT NULL DEFAULT '',
    `supplier_name` VARCHAR(120) NULL,
    `cost_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `selling_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `stock_qty` INT UNSIGNED NOT NULL DEFAULT 0,
    `reserved_qty` INT UNSIGNED NOT NULL DEFAULT 0,
    `reorder_level` INT UNSIGNED NOT NULL DEFAULT 3,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_supply_branch_sku` (`branch_id`, `sku`),
    INDEX `idx_supplies_branch_active` (`branch_id`, `is_active`),
    INDEX `idx_supplies_category` (`category`),
    INDEX `idx_supplies_name` (`name`),
    CONSTRAINT `fk_supplies_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Admin Supplier Stock-In Invoices
CREATE TABLE IF NOT EXISTS `supply_invoices` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `invoice_number` VARCHAR(40) NOT NULL,
    `branch_id` INT UNSIGNED NOT NULL,
    `supplier_name` VARCHAR(150) NOT NULL,
    `supplier_reference` VARCHAR(100) NULL,
    `invoice_date` DATE NOT NULL,
    `total_cost` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `received_by` INT UNSIGNED NOT NULL,
    `notes` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_supply_invoice_number` (`invoice_number`),
    INDEX `idx_supply_invoices_branch_date` (`branch_id`, `invoice_date`),
    CONSTRAINT `fk_supply_invoices_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
    CONSTRAINT `fk_supply_invoices_user` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Technician Special-Order / Restock Part Requests
CREATE TABLE IF NOT EXISTS `supply_requests` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `branch_id` INT UNSIGNED NOT NULL,
    `ticket_id` INT UNSIGNED NULL,
    `supply_id` INT UNSIGNED NULL,
    `requested_by` INT UNSIGNED NOT NULL,
    `part_name` VARCHAR(150) NOT NULL,
    `category` VARCHAR(60) NOT NULL DEFAULT 'Other',
    `compatible_device` VARCHAR(150) NOT NULL DEFAULT '',
    `qty` INT UNSIGNED NOT NULL DEFAULT 1,
    `estimated_unit_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `supplier_hint` VARCHAR(150) NULL,
    `urgency` ENUM('Normal', 'Urgent') NOT NULL DEFAULT 'Normal',
    `notes` TEXT NULL,
    `status` ENUM('Pending', 'Approved', 'Rejected', 'Ordered', 'Received', 'Cancelled') NOT NULL DEFAULT 'Pending',
    `admin_id` INT UNSIGNED NULL,
    `admin_remarks` TEXT NULL,
    `po_reference` VARCHAR(80) NULL,
    `fulfilled_invoice_id` INT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_supply_req_branch_status` (`branch_id`, `status`),
    INDEX `idx_supply_req_ticket` (`ticket_id`),
    INDEX `idx_supply_req_user` (`requested_by`),
    CONSTRAINT `fk_supply_req_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
    CONSTRAINT `fk_supply_req_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_supply_req_supply` FOREIGN KEY (`supply_id`) REFERENCES `supplies` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_supply_req_user` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_supply_req_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_supply_req_invoice` FOREIGN KEY (`fulfilled_invoice_id`) REFERENCES `supply_invoices` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Supplier Stock-In Invoice Line Items
CREATE TABLE IF NOT EXISTS `supply_invoice_items` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `supply_invoice_id` INT UNSIGNED NOT NULL,
    `supply_id` INT UNSIGNED NOT NULL,
    `supply_request_id` INT UNSIGNED NULL,
    `description` VARCHAR(200) NOT NULL,
    `qty` INT UNSIGNED NOT NULL DEFAULT 1,
    `unit_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `line_total` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_supply_inv_items_inv` (`supply_invoice_id`),
    INDEX `idx_supply_inv_items_supply` (`supply_id`),
    CONSTRAINT `fk_supply_inv_items_inv` FOREIGN KEY (`supply_invoice_id`) REFERENCES `supply_invoices` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_supply_inv_items_supply` FOREIGN KEY (`supply_id`) REFERENCES `supplies` (`id`),
    CONSTRAINT `fk_supply_inv_items_req` FOREIGN KEY (`supply_request_id`) REFERENCES `supply_requests` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Immutable Append-Only Stock Movement Ledger
CREATE TABLE IF NOT EXISTS `supply_movements` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `supply_id` INT UNSIGNED NOT NULL,
    `branch_id` INT UNSIGNED NOT NULL,
    `movement_type` ENUM(
        'IN_PURCHASE',
        'OUT_REPAIR',
        'RESERVE',
        'RELEASE_RESERVATION',
        'ADJUST_IN',
        'ADJUST_OUT'
    ) NOT NULL,
    `qty_change` INT NOT NULL,
    `stock_before` INT UNSIGNED NOT NULL DEFAULT 0,
    `stock_after` INT UNSIGNED NOT NULL DEFAULT 0,
    `reference_type` VARCHAR(40) NULL,
    `reference_id` INT UNSIGNED NULL,
    `user_id` INT UNSIGNED NULL,
    `remarks` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_supply_mov_supply` (`supply_id`, `created_at`),
    INDEX `idx_supply_mov_branch` (`branch_id`, `created_at`),
    CONSTRAINT `fk_supply_mov_supply` FOREIGN KEY (`supply_id`) REFERENCES `supplies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_supply_mov_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
    CONSTRAINT `fk_supply_mov_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Ticket Part Allocations (Tracks Reserved vs Consumed Quantities per Ticket)
CREATE TABLE IF NOT EXISTS `ticket_part_allocations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ticket_id` INT UNSIGNED NOT NULL,
    `supply_id` INT UNSIGNED NOT NULL,
    `qty_reserved` INT UNSIGNED NOT NULL DEFAULT 0,
    `qty_consumed` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` ENUM('Reserved', 'Consumed', 'Released') NOT NULL DEFAULT 'Reserved',
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_ticket_supply` (`ticket_id`, `supply_id`),
    INDEX `idx_tpa_status` (`status`),
    CONSTRAINT `fk_tpa_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_tpa_supply` FOREIGN KEY (`supply_id`) REFERENCES `supplies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Additive supply_id columns on quote_items & receipt_items (idempotent via dynamic SQL)
SET @col_qi := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'quote_items' AND COLUMN_NAME = 'supply_id'
);
SET @sql_qi := IF(@col_qi = 0,
    'ALTER TABLE `quote_items` ADD COLUMN `supply_id` INT UNSIGNED NULL AFTER `quote_id`, ADD INDEX `idx_quote_items_supply` (`supply_id`), ADD CONSTRAINT `fk_quote_items_supply` FOREIGN KEY (`supply_id`) REFERENCES `supplies` (`id`) ON DELETE SET NULL',
    'SELECT 1'
);
PREPARE stmt_qi FROM @sql_qi;
EXECUTE stmt_qi;
DEALLOCATE PREPARE stmt_qi;

SET @col_ri := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'receipt_items' AND COLUMN_NAME = 'supply_id'
);
SET @sql_ri := IF(@col_ri = 0,
    'ALTER TABLE `receipt_items` ADD COLUMN `supply_id` INT UNSIGNED NULL AFTER `receipt_id`, ADD INDEX `idx_receipt_items_supply` (`supply_id`), ADD CONSTRAINT `fk_receipt_items_supply` FOREIGN KEY (`supply_id`) REFERENCES `supplies` (`id`) ON DELETE SET NULL',
    'SELECT 1'
);
PREPARE stmt_ri FROM @sql_ri;
EXECUTE stmt_ri;
DEALLOCATE PREPARE stmt_ri;

-- 8. Seed Realistic Supplies across Manila (branch 1) & Cebu (branch 2)
INSERT IGNORE INTO `supplies`
    (`branch_id`, `sku`, `name`, `category`, `compatible_device`, `supplier_name`, `cost_price`, `selling_price`, `stock_qty`, `reserved_qty`, `reorder_level`, `is_active`)
VALUES
    -- Manila Main Branch (branch_id = 1)
    (1, 'SCR-IP13P-OLED', 'iPhone 13 Pro OLED Display Assembly',       'Screen',            'Apple iPhone 13 Pro',        'MetroParts PH',      4200.00, 6800.00, 6, 0, 3, 1),
    (1, 'SCR-IP14P-OLED', 'iPhone 14 Pro Super Retina OLED',         'Screen',            'Apple iPhone 14 Pro',        'MetroParts PH',      5600.00, 8500.00, 2, 0, 3, 1),
    (1, 'BAT-IP13-OEM',   'iPhone 13 / 13 Pro Original Battery',     'Battery',           'Apple iPhone 13 / 13 Pro',   'PowerCell Supply',    950.00, 1850.00, 10, 0, 4, 1),
    (1, 'SCR-S23U-AMOL',  'Samsung Galaxy S23 Ultra AMOLED Screen',  'Screen',            'Samsung Galaxy S23 Ultra',   'KoreaTech Parts',    6900.00, 10500.00, 3, 0, 2, 1),
    (1, 'CHG-USBC-UNI',   'USB-C Charging Port Flex Module',         'Charging Port',     'Android / Samsung / Xiaomi', 'MetroParts PH',       320.00,  850.00, 15, 0, 5, 1),
    (1, 'BAT-MBA-M2',     'MacBook Air M2 A2681 Battery Pack',       'Battery',           'Apple MacBook Air M2',       'MacSource PH',       2800.00, 4800.00, 4, 0, 2, 1),
    (1, 'KBD-TP-X1C',     'ThinkPad X1 Carbon Backlit Keyboard',     'Keyboard/Trackpad', 'Lenovo ThinkPad X1 Carbon',  'LapParts Manila',    1650.00, 2900.00, 2, 0, 2, 1),
    (1, 'SSD-NVME-1TB',   '1TB PCIe Gen4 NVMe M.2 SSD Upgrade',      'Storage/RAM',       'Windows Laptops / Desktops', 'TechDistro PH',      2900.00, 4500.00, 5, 0, 2, 1),
    (1, 'FAN-MBA-M1',     'MacBook Cooling Fan & Thermal Paste Kit', 'Cooling/Fan',       'Apple MacBook Pro / Air',    'MacSource PH',        750.00, 1500.00, 0, 0, 2, 1),
    (1, 'GLS-IP13-BACK',  'iPhone 13 Series Rear Glass Housing',     'Housing/Glass',     'Apple iPhone 13 Series',     'MetroParts PH',       680.00, 1600.00, 7, 0, 3, 1),

    -- Cebu City Branch (branch_id = 2)
    (2, 'SCR-IP13P-OLED', 'iPhone 13 Pro OLED Display Assembly',       'Screen',            'Apple iPhone 13 Pro',        'Visayas Parts Hub',  4300.00, 6800.00, 4, 0, 3, 1),
    (2, 'BAT-IP13-OEM',   'iPhone 13 / 13 Pro Original Battery',     'Battery',           'Apple iPhone 13 / 13 Pro',   'Visayas Parts Hub',   980.00, 1850.00, 8, 0, 4, 1),
    (2, 'CHG-USBC-UNI',   'USB-C Charging Port Flex Module',         'Charging Port',     'Android / Samsung / Xiaomi', 'Visayas Parts Hub',   340.00,  850.00, 9, 0, 5, 1),
    (2, 'SSD-NVME-1TB',   '1TB PCIe Gen4 NVMe M.2 SSD Upgrade',      'Storage/RAM',       'Windows Laptops / Desktops', 'CebuTech Distro',    2950.00, 4500.00, 3, 0, 2, 1),
    (2, 'SCR-S23U-AMOL',  'Samsung Galaxy S23 Ultra AMOLED Screen',  'Screen',            'Samsung Galaxy S23 Ultra',   'KoreaTech Parts',    7000.00, 10500.00, 1, 0, 2, 1);

-- 9. Seed Sample Part Request (only if table is empty)
INSERT INTO `supply_requests`
    (`branch_id`, `ticket_id`, `supply_id`, `requested_by`, `part_name`, `category`, `compatible_device`, `qty`, `estimated_unit_cost`, `supplier_hint`, `urgency`, `notes`, `status`)
SELECT 1, NULL, NULL,
       (SELECT id FROM users WHERE role = 'technician' AND branch_id = 1 ORDER BY id ASC LIMIT 1),
       'MacBook Pro 14 M3 Liquid Retina XDR Screen', 'Screen', 'Apple MacBook Pro 14 M3',
       1, 16500.00, 'MacSource PH', 'Urgent', 'Customer unit has cracked panel; not currently in branch stock.', 'Pending'
WHERE NOT EXISTS (SELECT 1 FROM `supply_requests` LIMIT 1)
  AND EXISTS (SELECT 1 FROM users WHERE role = 'technician' AND branch_id = 1);

INSERT INTO `supply_requests`
    (`branch_id`, `ticket_id`, `supply_id`, `requested_by`, `part_name`, `category`, `compatible_device`, `qty`, `estimated_unit_cost`, `supplier_hint`, `urgency`, `notes`, `status`, `admin_id`, `admin_remarks`, `po_reference`)
SELECT 1, NULL,
       (SELECT id FROM supplies WHERE branch_id = 1 AND sku = 'FAN-MBA-M1' LIMIT 1),
       (SELECT id FROM users WHERE role = 'technician' AND branch_id = 1 ORDER BY id ASC LIMIT 1),
       'MacBook Cooling Fan & Thermal Paste Kit', 'Cooling/Fan', 'Apple MacBook Pro / Air',
       4, 750.00, 'MacSource PH', 'Normal', 'Zero stock left in Manila branch.', 'Approved',
       (SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1),
       'Approved for batch restock.', 'PO-2026-0142'
WHERE (SELECT COUNT(*) FROM `supply_requests`) < 2
  AND EXISTS (SELECT 1 FROM users WHERE role = 'technician' AND branch_id = 1);
