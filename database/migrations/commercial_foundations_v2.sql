-- Schema Rework Slice 2: Commercial foundations (shop_settings, intake_terms_versions,
-- device_catalog) and nullable repair_tickets.terms_version_id link.
-- Safe to rerun on existing RepairTrack databases (MariaDB 10.4+ and MySQL 8.0+).

CREATE TABLE IF NOT EXISTS device_catalog (
  catalog_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  device_type VARCHAR(80) NOT NULL,
  make VARCHAR(100) NOT NULL,
  model VARCHAR(160) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (catalog_id),
  UNIQUE KEY uq_device_catalog_entry (device_type, make, model),
  KEY idx_device_catalog_make_model (make, model, is_active),
  KEY idx_device_catalog_type_active (device_type, is_active)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS shop_settings (
  setting_key VARCHAR(64) NOT NULL,
  setting_value TEXT NOT NULL,
  updated_by_user_id BIGINT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (setting_key),
  KEY idx_fk_shop_settings_user (updated_by_user_id),
  CONSTRAINT fk_shop_settings_user FOREIGN KEY (updated_by_user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS intake_terms_versions (
  terms_version_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  version_code VARCHAR(40) NOT NULL,
  title VARCHAR(160) NOT NULL,
  body_text MEDIUMTEXT NOT NULL,
  body_sha256 CHAR(64) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  published_by_user_id BIGINT UNSIGNED NULL,
  published_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (terms_version_id),
  UNIQUE KEY uq_intake_terms_version_code (version_code),
  KEY idx_intake_terms_active (is_active, published_at),
  KEY idx_fk_intake_terms_publisher (published_by_user_id),
  CONSTRAINT fk_intake_terms_publisher FOREIGN KEY (published_by_user_id) REFERENCES users(user_id),
  CONSTRAINT chk_intake_terms_code CHECK (CHAR_LENGTH(TRIM(version_code)) >= 1)
) ENGINE=InnoDB;

DELIMITER $$
DROP PROCEDURE IF EXISTS migrate_commercial_foundations_v2$$
CREATE PROCEDURE migrate_commercial_foundations_v2()
BEGIN
  IF DATABASE() IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Select the RepairTrack database first.';
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'repair_tickets'
      AND COLUMN_NAME = 'terms_version_id'
  ) THEN
    ALTER TABLE repair_tickets
      ADD COLUMN terms_version_id BIGINT UNSIGNED NULL AFTER terms_version;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'repair_tickets'
      AND INDEX_NAME = 'idx_fk_ticket_terms_version'
  ) THEN
    ALTER TABLE repair_tickets
      ADD KEY idx_fk_ticket_terms_version (terms_version_id);
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'repair_tickets'
      AND CONSTRAINT_NAME = 'fk_ticket_terms_version'
      AND CONSTRAINT_TYPE = 'FOREIGN KEY'
  ) THEN
    ALTER TABLE repair_tickets
      ADD CONSTRAINT fk_ticket_terms_version
        FOREIGN KEY (terms_version_id) REFERENCES intake_terms_versions(terms_version_id);
  END IF;
END$$
CALL migrate_commercial_foundations_v2()$$
DROP PROCEDURE migrate_commercial_foundations_v2$$
DELIMITER ;
