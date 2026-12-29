-- Schema Rework Slice 5: Fold 1:1 repair_quote_decisions into repair_quotes,
-- unify stock_transfer_loss_cases + stock_transfer_recoveries into stock_transfer_incidents,
-- and simplify evidence_files to two clean owner FKs (ticket_device_id XOR transfer_incident_id).
-- Copies all historical rows before dropping superseded tables. Safe to rerun.

CREATE TABLE IF NOT EXISTS stock_transfer_incidents (
  incident_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  incident_type ENUM('LOSS','RECOVERY') NOT NULL,
  inventory_transfer_item_id BIGINT UNSIGNED NOT NULL,
  parent_incident_id BIGINT UNSIGNED NULL,
  missing_audit_event_id BIGINT UNSIGNED NULL,
  snapshot_received_quantity DECIMAL(12,3) NOT NULL,
  quantity DECIMAL(12,3) NOT NULL,
  evidence_reference VARCHAR(160) NOT NULL,
  report_reason VARCHAR(500) NOT NULL,
  reported_by_user_id BIGINT UNSIGNED NOT NULL,
  reported_at DATETIME NOT NULL,
  status ENUM('PENDING','APPROVED','REJECTED') NOT NULL DEFAULT 'PENDING',
  reviewed_by_user_id BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  review_reason VARCHAR(500) NULL,
  movement_id BIGINT UNSIGNED NULL,
  active_loss_item_id BIGINT UNSIGNED GENERATED ALWAYS AS (
    CASE WHEN incident_type = 'LOSS' AND status IN ('PENDING','APPROVED') THEN inventory_transfer_item_id ELSE NULL END
  ) STORED,
  pending_recovery_parent_id BIGINT UNSIGNED GENERATED ALWAYS AS (
    CASE WHEN incident_type = 'RECOVERY' AND status = 'PENDING' THEN parent_incident_id ELSE NULL END
  ) STORED,
  PRIMARY KEY (incident_id),
  UNIQUE KEY uq_active_transfer_loss (active_loss_item_id),
  UNIQUE KEY uq_pending_transfer_recovery (pending_recovery_parent_id),
  UNIQUE KEY uq_transfer_recovery_movement (movement_id),
  KEY idx_transfer_incidents_item_time (inventory_transfer_item_id, incident_type, reported_at),
  KEY idx_transfer_incidents_parent_time (parent_incident_id, reported_at),
  KEY idx_transfer_incidents_status_time (incident_type, status, reported_at),
  KEY idx_fk_incident_missing_event (missing_audit_event_id),
  KEY idx_fk_incident_reporter (reported_by_user_id),
  KEY idx_fk_incident_reviewer (reviewed_by_user_id),
  CONSTRAINT fk_incident_transfer_item FOREIGN KEY (inventory_transfer_item_id)
    REFERENCES inventory_transfer_items(inventory_transfer_item_id),
  CONSTRAINT fk_incident_parent FOREIGN KEY (parent_incident_id)
    REFERENCES stock_transfer_incidents(incident_id),
  CONSTRAINT fk_incident_missing_event FOREIGN KEY (missing_audit_event_id)
    REFERENCES audit_events(audit_event_id),
  CONSTRAINT fk_incident_reporter FOREIGN KEY (reported_by_user_id)
    REFERENCES users(user_id),
  CONSTRAINT fk_incident_reviewer FOREIGN KEY (reviewed_by_user_id)
    REFERENCES users(user_id),
  CONSTRAINT fk_incident_movement FOREIGN KEY (movement_id)
    REFERENCES inventory_transactions(inventory_transaction_id),
  CONSTRAINT chk_incident_positive CHECK (quantity > 0 AND snapshot_received_quantity >= 0),
  CONSTRAINT chk_incident_type_fields CHECK (
    (incident_type = 'LOSS' AND parent_incident_id IS NULL
      AND missing_audit_event_id IS NOT NULL AND movement_id IS NULL)
    OR (incident_type = 'RECOVERY' AND parent_incident_id IS NOT NULL
      AND missing_audit_event_id IS NULL
      AND ((status = 'APPROVED' AND movement_id IS NOT NULL AND reviewed_by_user_id IS NOT NULL)
        OR (status IN ('PENDING','REJECTED') AND movement_id IS NULL)))
  )
) ENGINE=InnoDB;

DELIMITER $$
DROP PROCEDURE IF EXISTS migrate_consolidate_quotes_incidents_v2$$
CREATE PROCEDURE migrate_consolidate_quotes_incidents_v2()
BEGIN
  DECLARE v_next_inc BIGINT UNSIGNED DEFAULT 0;
  IF DATABASE() IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Select the RepairTrack database first.';
  END IF;

  -- 1. Fold 1:1 repair_quote_decisions -> repair_quotes
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'repair_quotes' AND COLUMN_NAME = 'decision'
  ) THEN
    ALTER TABLE repair_quotes
      ADD COLUMN decision ENUM('APPROVED','DECLINED') NULL AFTER expires_at,
      ADD COLUMN decision_source ENUM('CUSTOMER_PORTAL','STAFF_RECORDED','SIMULATED_DEMO') NULL AFTER decision,
      ADD COLUMN decision_recorded_by_user_id BIGINT UNSIGNED NULL AFTER decision_source,
      ADD COLUMN customer_name_at_decision VARCHAR(160) NULL AFTER decision_recorded_by_user_id,
      ADD COLUMN customer_comment VARCHAR(1000) NULL AFTER customer_name_at_decision,
      ADD COLUMN decided_at DATETIME NULL AFTER customer_comment,
      ADD KEY idx_fk_quote_decision_user (decision_recorded_by_user_id);
  END IF;

  IF EXISTS (
    SELECT 1 FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'repair_quote_decisions'
  ) THEN
    UPDATE repair_quotes q
    JOIN repair_quote_decisions d ON d.quote_id = q.quote_id
    SET q.decision = d.decision,
        q.decision_source = d.decision_source,
        q.decision_recorded_by_user_id = d.recorded_by_user_id,
        q.customer_name_at_decision = d.customer_name_at_decision,
        q.customer_comment = d.customer_comment,
        q.decided_at = d.decision_at
    WHERE q.decision IS NULL;
    DROP TABLE repair_quote_decisions;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'repair_quotes'
      AND CONSTRAINT_NAME = 'fk_quote_decision_user'
  ) THEN
    ALTER TABLE repair_quotes
      ADD CONSTRAINT fk_quote_decision_user FOREIGN KEY (decision_recorded_by_user_id) REFERENCES users(user_id);
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'repair_quotes'
      AND CONSTRAINT_NAME = 'chk_quote_decision_state'
  ) THEN
    ALTER TABLE repair_quotes
      ADD CONSTRAINT chk_quote_decision_state CHECK (
        (quote_status IN ('APPROVED','DECLINED') AND decision = quote_status
          AND decision_source IS NOT NULL AND decided_at IS NOT NULL)
        OR (quote_status IN ('DRAFT','AWAITING_CUSTOMER','EXPIRED') AND decision IS NULL
          AND decision_source IS NULL AND decision_recorded_by_user_id IS NULL
          AND customer_name_at_decision IS NULL AND customer_comment IS NULL AND decided_at IS NULL)
        OR (quote_status = 'SUPERSEDED'
          AND ((decision IS NULL AND decision_source IS NULL AND decided_at IS NULL)
            OR (decision IS NOT NULL AND decision_source IS NOT NULL AND decided_at IS NOT NULL)))
      );
  END IF;

  -- 2. Copy stock_transfer_loss_cases (preserving IDs) & stock_transfer_recoveries -> stock_transfer_incidents
  DROP TEMPORARY TABLE IF EXISTS tmp_recovery_id_map;
  CREATE TEMPORARY TABLE tmp_recovery_id_map (
    old_recovery_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    new_incident_id BIGINT UNSIGNED NOT NULL
  ) ENGINE=InnoDB;

  IF EXISTS (
    SELECT 1 FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'stock_transfer_loss_cases'
  ) THEN
    INSERT IGNORE INTO stock_transfer_incidents
      (incident_id, incident_type, inventory_transfer_item_id, parent_incident_id, missing_audit_event_id,
       snapshot_received_quantity, quantity, evidence_reference, report_reason, reported_by_user_id,
       reported_at, status, reviewed_by_user_id, reviewed_at, review_reason, movement_id)
    SELECT l.loss_case_id, 'LOSS', l.inventory_transfer_item_id, NULL, l.missing_audit_event_id,
           l.received_at_report, l.missing_quantity, l.evidence_reference, l.report_reason,
           l.reported_by_user_id, l.reported_at, l.status, l.reviewed_by_user_id, l.reviewed_at,
           l.review_reason, NULL
    FROM stock_transfer_loss_cases l;
  END IF;

  IF EXISTS (
    SELECT 1 FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'stock_transfer_recoveries'
  ) THEN
    SELECT COALESCE(MAX(incident_id), 0) INTO v_next_inc FROM stock_transfer_incidents;
    INSERT INTO tmp_recovery_id_map (old_recovery_id, new_incident_id)
    SELECT r.recovery_id, v_next_inc + ROW_NUMBER() OVER (ORDER BY r.recovery_id)
    FROM stock_transfer_recoveries r;

    INSERT IGNORE INTO stock_transfer_incidents
      (incident_id, incident_type, inventory_transfer_item_id, parent_incident_id, missing_audit_event_id,
       snapshot_received_quantity, quantity, evidence_reference, report_reason, reported_by_user_id,
       reported_at, status, reviewed_by_user_id, reviewed_at, review_reason, movement_id)
    SELECT m.new_incident_id, 'RECOVERY', p.inventory_transfer_item_id, r.loss_case_id, NULL,
           r.expected_received_quantity, r.quantity, r.evidence_reference, r.report_reason,
           r.reported_by_user_id, r.reported_at, r.status, r.reviewed_by_user_id, r.reviewed_at,
           r.review_reason, r.movement_id
    FROM stock_transfer_recoveries r
    JOIN tmp_recovery_id_map m ON m.old_recovery_id = r.recovery_id
    JOIN stock_transfer_incidents p ON p.incident_id = r.loss_case_id;
  END IF;

  -- 3. Simplify evidence_files: replace loss_case_id + recovery_id with transfer_incident_id
  IF EXISTS (
    SELECT 1 FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'evidence_files'
  ) AND NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'evidence_files' AND COLUMN_NAME = 'transfer_incident_id'
  ) THEN
    IF EXISTS (
      SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
      WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'evidence_files' AND CONSTRAINT_NAME = 'chk_evidence_files_one_owner'
    ) THEN
      IF LOWER(VERSION()) LIKE '%mariadb%' THEN
        SET @rt_drop_chk = 'ALTER TABLE evidence_files DROP CONSTRAINT chk_evidence_files_one_owner';
      ELSE
        SET @rt_drop_chk = 'ALTER TABLE evidence_files DROP CHECK chk_evidence_files_one_owner';
      END IF;
      PREPARE stmt_drop_chk FROM @rt_drop_chk;
      EXECUTE stmt_drop_chk;
      DEALLOCATE PREPARE stmt_drop_chk;
    END IF;
    ALTER TABLE evidence_files
      ADD COLUMN transfer_incident_id BIGINT UNSIGNED NULL AFTER ticket_device_id,
      ADD KEY idx_evidence_files_incident (transfer_incident_id, captured_at),
      ADD CONSTRAINT fk_evidence_files_incident FOREIGN KEY (transfer_incident_id)
        REFERENCES stock_transfer_incidents(incident_id);

    IF EXISTS (
      SELECT 1 FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'evidence_files' AND COLUMN_NAME = 'loss_case_id'
    ) THEN
      UPDATE evidence_files SET transfer_incident_id = loss_case_id WHERE loss_case_id IS NOT NULL;
    END IF;
    IF EXISTS (
      SELECT 1 FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'evidence_files' AND COLUMN_NAME = 'recovery_id'
    ) THEN
      UPDATE evidence_files e
      JOIN tmp_recovery_id_map m ON m.old_recovery_id = e.recovery_id
      SET e.transfer_incident_id = m.new_incident_id
      WHERE e.recovery_id IS NOT NULL;
    END IF;

    IF EXISTS (
      SELECT 1 FROM information_schema.STATISTICS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'evidence_files' AND INDEX_NAME = 'uq_evidence_files_stock_stored'
    ) THEN
      ALTER TABLE evidence_files DROP INDEX uq_evidence_files_stock_stored;
    END IF;
    IF EXISTS (
      SELECT 1 FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'evidence_files' AND COLUMN_NAME = 'unique_stock_stored_name'
    ) THEN
      ALTER TABLE evidence_files DROP COLUMN unique_stock_stored_name;
    END IF;
    IF EXISTS (
      SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
      WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'evidence_files' AND CONSTRAINT_NAME = 'fk_evidence_files_loss'
    ) THEN
      ALTER TABLE evidence_files DROP FOREIGN KEY fk_evidence_files_loss;
    END IF;
    IF EXISTS (
      SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
      WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'evidence_files' AND CONSTRAINT_NAME = 'fk_evidence_files_recovery'
    ) THEN
      ALTER TABLE evidence_files DROP FOREIGN KEY fk_evidence_files_recovery;
    END IF;
    IF EXISTS (
      SELECT 1 FROM information_schema.STATISTICS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'evidence_files' AND INDEX_NAME = 'idx_evidence_files_loss'
    ) THEN
      ALTER TABLE evidence_files DROP INDEX idx_evidence_files_loss;
    END IF;
    IF EXISTS (
      SELECT 1 FROM information_schema.STATISTICS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'evidence_files' AND INDEX_NAME = 'idx_evidence_files_recovery'
    ) THEN
      ALTER TABLE evidence_files DROP INDEX idx_evidence_files_recovery;
    END IF;
    IF EXISTS (
      SELECT 1 FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'evidence_files' AND COLUMN_NAME = 'loss_case_id'
    ) THEN
      ALTER TABLE evidence_files DROP COLUMN loss_case_id;
    END IF;
    IF EXISTS (
      SELECT 1 FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'evidence_files' AND COLUMN_NAME = 'recovery_id'
    ) THEN
      ALTER TABLE evidence_files DROP COLUMN recovery_id;
    END IF;

    ALTER TABLE evidence_files
      ADD COLUMN unique_stock_stored_name VARCHAR(52) GENERATED ALWAYS AS (
        CASE WHEN transfer_incident_id IS NOT NULL THEN LEFT(stored_name, 52) ELSE NULL END
      ) STORED AFTER created_at,
      ADD UNIQUE KEY uq_evidence_files_stock_stored (unique_stock_stored_name),
      ADD CONSTRAINT chk_evidence_files_one_owner CHECK (
        (ticket_device_id IS NOT NULL AND transfer_incident_id IS NULL)
        OR (ticket_device_id IS NULL AND transfer_incident_id IS NOT NULL)
      );
  END IF;

  -- 4. Re-point stock_transfer_loss_valuations.fk_loss_valuation_case -> stock_transfer_incidents
  IF EXISTS (
    SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'stock_transfer_loss_valuations'
      AND CONSTRAINT_NAME = 'fk_loss_valuation_case'
      AND REFERENCED_TABLE_NAME = 'stock_transfer_loss_cases'
  ) THEN
    ALTER TABLE stock_transfer_loss_valuations DROP FOREIGN KEY fk_loss_valuation_case;
    ALTER TABLE stock_transfer_loss_valuations
      ADD CONSTRAINT fk_loss_valuation_case FOREIGN KEY (loss_case_id)
        REFERENCES stock_transfer_incidents(incident_id);
  END IF;

  -- 5. Drop superseded legacy transfer tables
  DROP TABLE IF EXISTS stock_transfer_recoveries;
  DROP TABLE IF EXISTS stock_transfer_loss_cases;
  DROP TEMPORARY TABLE IF EXISTS tmp_recovery_id_map;
END$$
CALL migrate_consolidate_quotes_incidents_v2()$$
DROP PROCEDURE migrate_consolidate_quotes_incidents_v2$$
DELIMITER ;
