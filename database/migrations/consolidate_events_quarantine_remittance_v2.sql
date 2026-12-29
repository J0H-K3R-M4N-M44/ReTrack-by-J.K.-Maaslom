-- Schema Rework Slice 3: Consolidate single-use event tables into ticket_events
-- and fold 1:1 stock_quarantine_dispositions + delivery_remittance_resolutions into parent tables.
-- Copies all existing rows before dropping superseded tables. Safe to rerun (MariaDB 10.4+ & MySQL 8.0+).

CREATE TABLE IF NOT EXISTS ticket_events (
  ticket_event_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_id BIGINT UNSIGNED NOT NULL,
  ticket_device_id BIGINT UNSIGNED NULL,
  event_category ENUM('INTAKE_GATE','OPERATIONAL') NOT NULL,
  event_code VARCHAR(60) NOT NULL,
  passed TINYINT(1) NULL,
  details VARCHAR(1000) NULL,
  is_customer_visible TINYINT(1) NOT NULL DEFAULT 0,
  actor_user_id BIGINT UNSIGNED NULL,
  occurred_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (ticket_event_id),
  KEY idx_ticket_events_ticket_cat (ticket_id, event_category, occurred_at),
  KEY idx_ticket_events_device_cat (ticket_device_id, event_category, occurred_at),
  KEY idx_fk_ticket_events_actor (actor_user_id),
  CONSTRAINT fk_ticket_events_ticket FOREIGN KEY (ticket_id) REFERENCES repair_tickets(ticket_id),
  CONSTRAINT fk_ticket_events_device FOREIGN KEY (ticket_device_id) REFERENCES ticket_devices(ticket_device_id),
  CONSTRAINT fk_ticket_events_actor FOREIGN KEY (actor_user_id) REFERENCES users(user_id),
  CONSTRAINT chk_ticket_events_category CHECK (
    (event_category = 'INTAKE_GATE' AND passed IS NOT NULL AND actor_user_id IS NOT NULL)
    OR (event_category = 'OPERATIONAL' AND ticket_device_id IS NOT NULL AND passed IS NULL)
  )
) ENGINE=InnoDB;

DELIMITER $$
DROP PROCEDURE IF EXISTS migrate_consolidate_events_quarantine_remittance_v2$$
CREATE PROCEDURE migrate_consolidate_events_quarantine_remittance_v2()
BEGIN
  IF DATABASE() IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Select the RepairTrack database first.';
  END IF;

  -- 1. Migrate ticket_intake_gate_events -> ticket_events
  IF EXISTS (
    SELECT 1 FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ticket_intake_gate_events'
  ) THEN
    INSERT INTO ticket_events
      (ticket_id, ticket_device_id, event_category, event_code, passed, details, is_customer_visible, actor_user_id, occurred_at, created_at)
    SELECT g.ticket_id, g.ticket_device_id, 'INTAKE_GATE', g.gate_code, g.passed, g.details, 0, g.checked_by_user_id, g.checked_at, g.checked_at
    FROM ticket_intake_gate_events g;
    DROP TABLE ticket_intake_gate_events;
  END IF;

  -- 2. Migrate ticket_operational_events -> ticket_events
  IF EXISTS (
    SELECT 1 FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ticket_operational_events'
  ) THEN
    INSERT INTO ticket_events
      (ticket_id, ticket_device_id, event_category, event_code, passed, details, is_customer_visible, actor_user_id, occurred_at, created_at)
    SELECT d.ticket_id, o.ticket_device_id, 'OPERATIONAL', o.event_type, NULL, LEFT(o.note, 1000), o.customer_visible, o.recorded_by_user_id, o.occurred_at, o.created_at
    FROM ticket_operational_events o
    JOIN ticket_devices d ON d.ticket_device_id = o.ticket_device_id;
    DROP TABLE ticket_operational_events;
  END IF;

  -- 3. Fold 1:1 stock_quarantine_dispositions -> stock_quarantines
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'stock_quarantines' AND COLUMN_NAME = 'disposition_decision'
  ) THEN
    ALTER TABLE stock_quarantines
      ADD COLUMN disposition_decision ENUM('RELEASE','SCRAP') NULL AFTER created_at,
      ADD COLUMN release_movement_id BIGINT UNSIGNED NULL AFTER disposition_decision,
      ADD COLUMN disposition_approved_by_user_id BIGINT UNSIGNED NULL AFTER release_movement_id,
      ADD COLUMN disposition_reason VARCHAR(500) NULL AFTER disposition_approved_by_user_id,
      ADD COLUMN disposition_approved_at DATETIME NULL AFTER disposition_reason,
      ADD UNIQUE KEY uq_quarantine_release_movement (release_movement_id),
      ADD KEY idx_quarantine_branch_open (branch_id, disposition_decision, quarantine_id),
      ADD KEY idx_fk_quarantine_approver (disposition_approved_by_user_id),
      ADD CONSTRAINT fk_quarantine_release_movement FOREIGN KEY (release_movement_id) REFERENCES inventory_transactions(inventory_transaction_id),
      ADD CONSTRAINT fk_quarantine_approver FOREIGN KEY (disposition_approved_by_user_id) REFERENCES users(user_id),
      ADD CONSTRAINT chk_quarantine_disposition_state CHECK (
        (disposition_decision IS NULL AND release_movement_id IS NULL
          AND disposition_approved_by_user_id IS NULL AND disposition_reason IS NULL
          AND disposition_approved_at IS NULL)
        OR (disposition_decision = 'RELEASE' AND release_movement_id IS NOT NULL
          AND disposition_approved_by_user_id IS NOT NULL AND disposition_reason IS NOT NULL
          AND disposition_approved_at IS NOT NULL)
        OR (disposition_decision = 'SCRAP' AND release_movement_id IS NULL
          AND disposition_approved_by_user_id IS NOT NULL AND disposition_reason IS NOT NULL
          AND disposition_approved_at IS NOT NULL)
      );
  END IF;

  IF EXISTS (
    SELECT 1 FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'stock_quarantine_dispositions'
  ) THEN
    UPDATE stock_quarantines q
    JOIN stock_quarantine_dispositions d ON d.quarantine_id = q.quarantine_id
    SET q.disposition_decision = d.decision,
        q.release_movement_id = d.release_movement_id,
        q.disposition_approved_by_user_id = d.approved_by_user_id,
        q.disposition_reason = d.reason,
        q.disposition_approved_at = d.approved_at
    WHERE q.disposition_decision IS NULL;
    DROP TABLE stock_quarantine_dispositions;
  END IF;

  -- 4. Fold 1:1 delivery_remittance_resolutions -> delivery_cash_remittances
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'delivery_cash_remittances' AND COLUMN_NAME = 'resolution_decision'
  ) THEN
    ALTER TABLE delivery_cash_remittances
      ADD COLUMN resolution_decision ENUM('VARIANCE_ACCEPTED','FOLLOW_UP_REQUIRED','REPAYMENT_CONFIRMED') NULL AFTER reviewed_at,
      ADD COLUMN resolution_note VARCHAR(500) NULL AFTER resolution_decision,
      ADD COLUMN resolved_by_user_id BIGINT UNSIGNED NULL AFTER resolution_note,
      ADD COLUMN resolved_at DATETIME NULL AFTER resolved_by_user_id,
      ADD KEY idx_fk_remittance_resolver (resolved_by_user_id),
      ADD CONSTRAINT fk_remittance_resolver FOREIGN KEY (resolved_by_user_id) REFERENCES users(user_id),
      ADD CONSTRAINT chk_remittance_resolution_state CHECK (
        (resolution_decision IS NULL AND resolution_note IS NULL
          AND resolved_by_user_id IS NULL AND resolved_at IS NULL)
        OR (resolution_decision IS NOT NULL AND CHAR_LENGTH(TRIM(resolution_note)) BETWEEN 1 AND 500
          AND resolved_by_user_id IS NOT NULL AND resolved_at IS NOT NULL)
      );
  END IF;

  IF EXISTS (
    SELECT 1 FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'delivery_remittance_resolutions'
  ) THEN
    UPDATE delivery_cash_remittances r
    JOIN delivery_remittance_resolutions x ON x.remittance_id = r.remittance_id
    SET r.resolution_decision = x.decision,
        r.resolution_note = x.decision_note,
        r.resolved_by_user_id = x.decided_by_user_id,
        r.resolved_at = x.decided_at
    WHERE r.resolution_decision IS NULL;
    DROP TABLE delivery_remittance_resolutions;
  END IF;
END$$
CALL migrate_consolidate_events_quarantine_remittance_v2()$$
DROP PROCEDURE migrate_consolidate_events_quarantine_remittance_v2$$
DELIMITER ;
