-- RepairTrack Device & Issue Catalog Migration + Seed
USE `repairtrack`;

CREATE TABLE IF NOT EXISTS `device_types` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(80) NOT NULL UNIQUE,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `device_brands` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `device_type_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(80) NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_type_brand` (`device_type_id`, `name`),
    CONSTRAINT `fk_brands_type` FOREIGN KEY (`device_type_id`) REFERENCES `device_types` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `device_models` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `brand_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_brand_model` (`brand_id`, `name`),
    CONSTRAINT `fk_models_brand` FOREIGN KEY (`brand_id`) REFERENCES `device_brands` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `common_issues` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `device_type_id` INT UNSIGNED NULL,
    `title` VARCHAR(160) NOT NULL,
    `category` VARCHAR(60) NOT NULL DEFAULT 'Hardware',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_issues_type` (`device_type_id`),
    CONSTRAINT `fk_issues_type` FOREIGN KEY (`device_type_id`) REFERENCES `device_types` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed Device Types
INSERT IGNORE INTO `device_types` (`id`, `name`) VALUES
(1, 'iOS (iPhone / iPad)'),
(2, 'Android'),
(3, 'MacBook'),
(4, 'Windows Laptop'),
(5, 'Desktop PC'),
(6, 'Gaming Console');

-- Seed Brands
INSERT IGNORE INTO `device_brands` (`id`, `device_type_id`, `name`) VALUES
(1, 1, 'Apple'),
(2, 2, 'Samsung'),
(3, 2, 'Xiaomi'),
(4, 2, 'OPPO'),
(5, 2, 'Vivo'),
(6, 2, 'Google'),
(7, 2, 'OnePlus'),
(8, 3, 'Apple'),
(9, 4, 'Lenovo'),
(10, 4, 'Dell'),
(11, 4, 'HP'),
(12, 4, 'ASUS'),
(13, 4, 'Acer'),
(14, 5, 'Custom Build'),
(15, 5, 'Dell'),
(16, 6, 'Sony'),
(17, 6, 'Nintendo'),
(18, 6, 'Microsoft');

-- Seed Models
INSERT IGNORE INTO `device_models` (`brand_id`, `name`) VALUES
(1, 'iPhone 13 Pro'), (1, 'iPhone 14'), (1, 'iPhone 14 Pro Max'), (1, 'iPhone 15 Pro'), (1, 'iPhone 16 Pro Max'), (1, 'iPad Air 5th Gen'), (1, 'iPad Pro 11" M2'),
(2, 'Galaxy S23 Ultra'), (2, 'Galaxy S24 Ultra'), (2, 'Galaxy Z Flip 4'), (2, 'Galaxy A55 5G'),
(3, 'Xiaomi 13T Pro'), (3, 'Redmi Note 13 Pro'), (3, 'POCO F6'),
(4, 'OPPO Reno 11'), (5, 'Vivo V30'), (6, 'Pixel 8 Pro'), (7, 'OnePlus 11 5G'),
(8, 'MacBook Air M1'), (8, 'MacBook Air M2'), (8, 'MacBook Air M3'), (8, 'MacBook Pro 14" M1'), (8, 'MacBook Pro 14" M3'),
(9, 'ThinkPad X1 Carbon'), (9, 'Legion 5 Pro'), (9, 'IdeaPad Slim 5'),
(10, 'XPS 13 9310'), (10, 'Inspiron 15'),
(11, 'Pavilion 15'), (11, 'Victus 16'),
(12, 'ROG Zephyrus G14'), (12, 'Zenbook 14'), (12, 'TUF Gaming A15'),
(13, 'Nitro 5'), (13, 'Swift Go 14'),
(14, 'Mini-ITX Gaming PC'), (14, 'ATX Workstation'), (15, 'OptiPlex 7010'),
(16, 'PlayStation 5'), (16, 'PlayStation 5 Slim'), (17, 'Nintendo Switch OLED'), (18, 'Xbox Series X');

-- Seed Common Issues / Damages
INSERT IGNORE INTO `common_issues` (`id`, `device_type_id`, `title`, `category`) VALUES
(1, NULL, 'Cracked / Broken Screen', 'Display'),
(2, NULL, 'Ghost Touch / Unresponsive Touchscreen', 'Display'),
(3, NULL, 'Battery Draining Fast / Swollen Battery', 'Power'),
(4, NULL, 'Not Charging / Loose Charging Port', 'Power'),
(5, NULL, 'No Power / Won''t Turn On', 'Motherboard'),
(6, NULL, 'Water / Liquid Damage', 'Motherboard'),
(7, NULL, 'Overheating / Loud Fan Noise', 'Thermal'),
(8, NULL, 'Speaker / Microphone Not Working', 'Audio'),
(9, NULL, 'Camera Blurry / Cracked Lens', 'Camera'),
(10, NULL, 'Software Bootloop / OS Reinstall', 'Software'),
(11, 3, 'Sticky / Non-Working Keyboard Keys', 'Input'),
(12, 4, 'Broken Hinge / Chassis Crack', 'Chassis'),
(13, 6, 'HDMI Port No Display Output', 'Display');
