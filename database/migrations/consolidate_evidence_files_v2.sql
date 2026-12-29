-- Schema Rework Slice 4: Unify ticket_device_photos and stock_transfer_evidence
-- into a single private evidence_files registry with strict single-owner FK integrity.
-- Preserves all historical rows before dropping superseded tables. Safe to rerun.

CREATE TABLE IF NOT EXISTS evidence_files (
  evidence_file_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_device_id BIGINT UNSIGNED NULL,
  loss_case_id BIGINT UNSIGNED NULL,
  recovery_id BIGINT UNSIGNED NULL,
  category ENUM('OVERALL_CONDITION','DAMAGE_DETAIL','SERIAL_LABEL','ACCESSORIES','TRANSFER_LOSS','TRANSFER_RECOVERY','OTHER') NOT NULL,
  stored_name VARCHAR(500) NOT NULL,
  original_filename VARCHAR(255) NULL,
  mime_type VARCHAR(100) NOT NULL,
  file_bytes BIGINT UNSIGNED NOT NULL,
  sha256 CHAR(64) NOT NULL,
  uploaded_by_user_id BIGINT UNSIGNED NOT NULL,
  captured_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  unique_stock_stored_name VARCHAR(52) GENERATED ALWAYS AS (
    CASE WHEN loss_case_id IS NOT NULL OR recovery_id IS NOT NULL THEN LEFT(stored_name, 52) ELSE NULL END
  ) STORED,
  PRIMARY KEY (evidence_file_id),
  UNIQUE KEY uq_evidence_files_stock_stored (unique_stock_stored_name),
  KEY idx_evidence_files_device_cat (ticket_device_id, category, captured_at),
  KEY idx_evidence_files_loss (loss_case_id, captured_at),
  KEY idx_evidence_files_recovery (recovery_id, captured_at),
  KEY idx_fk_evidence_files_uploader (uploaded_by_user_id),
  CONSTRAINT fk_evidence_files_device FOREIGN KEY (ticket_device_id)
    REFERENCES ticket_devices(ticket_device_id),
  CONSTRAINT fk_evidence_files_loss FOREIGN KEY (loss_case_id)
    REFERENCES stock_transfer_loss_cases(loss_case_id),
  CONSTRAINT fk_evidence_files_recovery FOREIGN KEY (recovery_id)
    REFERENCES stock_transfer_recoveries(recovery_id),
  CONSTRAINT fk_evidence_files_uploader FOREIGN KEY (uploaded_by_user_id)
    REFERENCES users(user_id),
  CONSTRAINT chk_evidence_files_one_owner CHECK (
    (ticket_device_id IS NOT NULL AND loss_case_id IS NULL AND recovery_id IS NULL)
    OR (ticket_device_id IS NULL AND loss_case_id IS NOT NULL AND recovery_id IS NULL)
    OR (ticket_device_id IS NULL AND loss_case_id IS NULL AND recovery_id IS NOT NULL)
  ),
  CONSTRAINT chk_evidence_files_stock_mime CHECK (
    ticket_device_id IS NOT NULL
    OR mime_type IN ('image/jpeg','image/png','application/pdf')
  ),
  CONSTRAINT chk_evidence_files_size CHECK (file_bytes > 0 AND file_bytes <= 5242880)
) ENGINE=InnoDB;

DELIMITER $$
DROP PROCEDURE IF EXISTS migrate_consolidate_evidence_files_v2$$
CREATE PROCEDURE migrate_consolidate_evidence_files_v2()
BEGIN
  IF DATABASE() IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Select the RepairTrack database first.';
  END IF;

  IF EXISTS (
    SELECT 1 FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ticket_device_photos'
  ) THEN
    INSERT INTO evidence_files
      (ticket_device_id, category, stored_name, original_filename, mime_type, file_bytes, sha256, uploaded_by_user_id, captured_at, created_at)
    SELECT p.ticket_device_id, p.photo_category, p.stored_path, p.original_filename,
           p.mime_type, LEAST(GREATEST(p.byte_size, 1), 5242880), p.sha256_hash,
           p.uploaded_by_user_id, p.captured_at, p.created_at
    FROM ticket_device_photos p;
    DROP TABLE ticket_device_photos;
  END IF;

  IF EXISTS (
    SELECT 1 FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'stock_transfer_evidence'
  ) THEN
    INSERT INTO evidence_files
      (loss_case_id, recovery_id, category, stored_name, original_filename, mime_type, file_bytes, sha256, uploaded_by_user_id, captured_at, created_at)
    SELECT e.loss_case_id, e.recovery_id,
           IF(e.loss_case_id IS NOT NULL, 'TRANSFER_LOSS', 'TRANSFER_RECOVERY'),
           e.stored_name, e.original_filename, e.mime_type, e.file_bytes, e.sha256,
           e.uploaded_by_user_id, e.uploaded_at, e.uploaded_at
    FROM stock_transfer_evidence e;
    DROP TABLE stock_transfer_evidence;
  END IF;
END$$
CALL migrate_consolidate_evidence_files_v2()$$
DROP PROCEDURE migrate_consolidate_evidence_files_v2$$
DELIMITER ;
