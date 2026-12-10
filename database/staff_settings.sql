-- RepairTrack Staff Account Preferences Migration
-- Additive & idempotent: safe to run on an existing repairtrack database.

USE `repairtrack`;

SET @col_prefs := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'preferences_json'
);
SET @sql_prefs := IF(@col_prefs = 0,
    'ALTER TABLE `users` ADD COLUMN `preferences_json` TEXT NULL AFTER `is_active`',
    'SELECT 1'
);
PREPARE stmt_prefs FROM @sql_prefs;
EXECUTE stmt_prefs;
DEALLOCATE PREPARE stmt_prefs;
