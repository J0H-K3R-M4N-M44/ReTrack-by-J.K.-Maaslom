-- RepairTrack QR Code API Integration Migration
USE `repairtrack`;

-- 1. Add opaque revocable QR token columns to tickets
ALTER TABLE `tickets`
    ADD COLUMN IF NOT EXISTS `qr_token` VARCHAR(64) NULL UNIQUE AFTER `qr_code_path`,
    ADD COLUMN IF NOT EXISTS `qr_rotated_at` DATETIME NULL AFTER `qr_token`;

-- 2. QR Scan & Regeneration Audit Log


-- 3. Public QR Endpoint Per-IP Rate Limits
CREATE TABLE IF NOT EXISTS `qr_rate_limits` (
    `ip_address` VARCHAR(45) NOT NULL,
    `window_start` DATETIME NOT NULL,
    `request_count` INT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (`ip_address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
