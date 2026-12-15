-- RepairTrack Email/Phone Verification & Staff Contact Migration
USE `repairtrack`;

-- 1. Add verification timestamps to customers
ALTER TABLE `customers`
    ADD COLUMN IF NOT EXISTS `email_verified_at` DATETIME NULL AFTER `email`,
    ADD COLUMN IF NOT EXISTS `phone_verified_at` DATETIME NULL AFTER `contact_number`;

-- 2. Add contact_number and verification timestamps to staff users
ALTER TABLE `users`
    ADD COLUMN IF NOT EXISTS `contact_number` VARCHAR(30) NULL AFTER `email`,
    ADD COLUMN IF NOT EXISTS `email_verified_at` DATETIME NULL AFTER `contact_number`,
    ADD COLUMN IF NOT EXISTS `phone_verified_at` DATETIME NULL AFTER `email_verified_at`;

-- 3. Unified OTP Verification Table (for both Customers and Staff)
CREATE TABLE IF NOT EXISTS `contact_verifications` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `channel` ENUM('email', 'phone') NOT NULL,
    `target_value` VARCHAR(150) NOT NULL,
    `code_hash` VARCHAR(255) NOT NULL,
    `user_id` INT UNSIGNED NULL,
    `attempts` INT UNSIGNED NOT NULL DEFAULT 0,
    `expires_at` DATETIME NOT NULL,
    `verified_at` DATETIME NULL,
    `ip_address` VARCHAR(45) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_verify_lookup` (`channel`, `target_value`, `created_at`),
    CONSTRAINT `fk_verify_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed sample phone numbers for existing staff so Settings verification works immediately
UPDATE `users` SET `contact_number` = '09170001001', `email_verified_at` = NOW() WHERE `id` = 1 AND `contact_number` IS NULL;
UPDATE `users` SET `contact_number` = '09170001002' WHERE `id` = 2 AND `contact_number` IS NULL;
UPDATE `users` SET `contact_number` = '09170001003' WHERE `id` = 3 AND `contact_number` IS NULL;
UPDATE `users` SET `contact_number` = '09170001004' WHERE `id` = 4 AND `contact_number` IS NULL;
UPDATE `users` SET `contact_number` = '09170001005' WHERE `id` = 5 AND `contact_number` IS NULL;
UPDATE `users` SET `contact_number` = '09170001006' WHERE `id` = 6 AND `contact_number` IS NULL;
