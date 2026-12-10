-- RepairTrack QR Code API Integration Migration
USE `repairtrack`;

-- 1. Add opaque revocable QR token columns to tickets
ALTER TABLE `tickets`
    ADD COLUMN IF NOT EXISTS `qr_token` VARCHAR(64) NULL UNIQUE AFTER `qr_code_path`,
    ADD COLUMN IF NOT EXISTS `qr_rotated_at` DATETIME NULL AFTER `qr_token`;

-- 2. QR Scan & Regeneration Audit Log
CREATE TABLE IF NOT EXISTS `qr_scan_logs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ticket_id` INT UNSIGNED NULL,
    `actor_user_id` INT UNSIGNED NULL,
    `actor_type` ENUM('staff', 'customer', 'anonymous') NOT NULL DEFAULT 'anonymous',
    `ip_address` VARCHAR(45) NOT NULL,
    `action` ENUM('generate', 'resolve', 'regenerate', 'public_redirect') NOT NULL,
    `result` VARCHAR(60) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_qr_logs_ticket` (`ticket_id`, `created_at`),
    INDEX `idx_qr_logs_created` (`created_at`),
    CONSTRAINT `fk_qr_logs_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_qr_logs_user` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Public QR Endpoint Per-IP Rate Limits
CREATE TABLE IF NOT EXISTS `qr_rate_limits` (
    `ip_address` VARCHAR(45) NOT NULL,
    `window_start` DATETIME NOT NULL,
    `request_count` INT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (`ip_address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
