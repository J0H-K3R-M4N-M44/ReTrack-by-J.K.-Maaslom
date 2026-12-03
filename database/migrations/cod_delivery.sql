-- Cash-on-delivery: separate customer delivery records, attempt evidence and cash remittance.
-- Existing counter-cash receipts and in-person pickup records remain unchanged.
-- Run only through php tools/migrate.php after a verified backup.

CREATE TABLE IF NOT EXISTS delivery_runs (
  delivery_run_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  run_code CHAR(16) NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  courier_user_id BIGINT UNSIGNED NOT NULL,
  ticket_id BIGINT UNSIGNED NOT NULL,
  bill_id BIGINT UNSIGNED NOT NULL,
  destination_address VARCHAR(500) NOT NULL,
  recipient_name VARCHAR(160) NOT NULL,
  recipient_phone VARCHAR(40) NOT NULL,
  delivery_note VARCHAR(500) NULL,
  run_status ENUM('ASSIGNED','DISPATCHED','IN_PROGRESS','COMPLETED','RETURNED','CANCELLED') NOT NULL DEFAULT 'ASSIGNED',
  assigned_by_user_id BIGINT UNSIGNED NOT NULL,
  assigned_at DATETIME NOT NULL,
  dispatched_at DATETIME NULL,
  returned_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  active_ticket_id BIGINT UNSIGNED GENERATED ALWAYS AS (
    CASE WHEN run_status NOT IN ('COMPLETED','RETURNED','CANCELLED') THEN ticket_id ELSE NULL END
  ) STORED,
  PRIMARY KEY (delivery_run_id),
  UNIQUE KEY uq_delivery_run_code (run_code),
  UNIQUE KEY uq_active_delivery_ticket (active_ticket_id),
  KEY idx_delivery_run_courier (courier_user_id, run_status, assigned_at),
  KEY idx_delivery_run_branch (branch_id, run_status, assigned_at),
  CONSTRAINT fk_delivery_run_branch FOREIGN KEY (branch_id) REFERENCES branches(branch_id),
  CONSTRAINT fk_delivery_run_courier FOREIGN KEY (courier_user_id) REFERENCES users(user_id),
  CONSTRAINT fk_delivery_run_ticket FOREIGN KEY (ticket_id) REFERENCES repair_tickets(ticket_id),
  CONSTRAINT fk_delivery_run_bill FOREIGN KEY (bill_id) REFERENCES repair_bills(bill_id),
  CONSTRAINT fk_delivery_run_assigner FOREIGN KEY (assigned_by_user_id) REFERENCES users(user_id),
  CONSTRAINT chk_delivery_run_destination CHECK (
    CHAR_LENGTH(TRIM(destination_address)) > 0 AND CHAR_LENGTH(TRIM(recipient_name)) > 0
    AND CHAR_LENGTH(TRIM(recipient_phone)) > 0
  )
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS delivery_run_items (
  delivery_run_item_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  delivery_run_id BIGINT UNSIGNED NOT NULL,
  ticket_device_id BIGINT UNSIGNED NOT NULL,
  item_status ENUM('OPEN','DELIVERED','RETURNED','CANCELLED') NOT NULL DEFAULT 'OPEN',
  delivered_at DATETIME NULL,
  returned_at DATETIME NULL,
  active_ticket_device_id BIGINT UNSIGNED GENERATED ALWAYS AS (
    CASE WHEN item_status = 'OPEN' THEN ticket_device_id ELSE NULL END
  ) STORED,
  PRIMARY KEY (delivery_run_item_id),
  UNIQUE KEY uq_delivery_run_device (delivery_run_id, ticket_device_id),
  UNIQUE KEY uq_active_delivery_device (active_ticket_device_id),
  KEY idx_delivery_run_item_status (delivery_run_id, item_status),
  CONSTRAINT fk_delivery_item_run FOREIGN KEY (delivery_run_id) REFERENCES delivery_runs(delivery_run_id),
  CONSTRAINT fk_delivery_item_device FOREIGN KEY (ticket_device_id) REFERENCES ticket_devices(ticket_device_id)
) ENGINE=InnoDB;

ALTER TABLE delivery_run_items MODIFY COLUMN item_status
  ENUM('OPEN','DELIVERED','RETURNED','CANCELLED') NOT NULL DEFAULT 'OPEN';

CREATE TABLE IF NOT EXISTS delivery_attempts (
  delivery_attempt_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  delivery_run_id BIGINT UNSIGNED NOT NULL,
  attempt_no SMALLINT UNSIGNED NOT NULL,
  outcome ENUM('DELIVERED','CUSTOMER_UNAVAILABLE','ADDRESS_ISSUE','CUSTOMER_DECLINED','OTHER_EXCEPTION') NOT NULL,
  note VARCHAR(500) NULL,
  public_summary VARCHAR(240) NULL,
  recipient_name VARCHAR(160) NULL,
  recipient_relationship ENUM('CUSTOMER','AUTHORIZED_REPRESENTATIVE') NULL,
  condition_confirmed TINYINT(1) NOT NULL DEFAULT 0,
  cash_received DECIMAL(12,2) NULL,
  recorded_by_user_id BIGINT UNSIGNED NOT NULL,
  attempted_at DATETIME NOT NULL,
  PRIMARY KEY (delivery_attempt_id),
  UNIQUE KEY uq_delivery_attempt_number (delivery_run_id, attempt_no),
  KEY idx_delivery_attempt_time (attempted_at),
  CONSTRAINT fk_delivery_attempt_run FOREIGN KEY (delivery_run_id) REFERENCES delivery_runs(delivery_run_id),
  CONSTRAINT fk_delivery_attempt_recorder FOREIGN KEY (recorded_by_user_id) REFERENCES users(user_id),
  CONSTRAINT chk_delivery_attempt_handover CHECK (
    (outcome = 'DELIVERED' AND recipient_name IS NOT NULL AND recipient_relationship IS NOT NULL
      AND condition_confirmed = 1 AND cash_received > 0)
    OR (outcome <> 'DELIVERED' AND recipient_name IS NULL AND recipient_relationship IS NULL
      AND condition_confirmed = 0 AND cash_received IS NULL)
  )
) ENGINE=InnoDB;

DELIMITER $
DROP PROCEDURE IF EXISTS migrate_cod_delivery$
CREATE PROCEDURE migrate_cod_delivery()
BEGIN
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'repair_bill_payments'
      AND COLUMN_NAME = 'delivery_attempt_id') THEN
    ALTER TABLE repair_bill_payments ADD COLUMN delivery_attempt_id BIGINT UNSIGNED NULL AFTER request_key;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.STATISTICS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'repair_bill_payments'
      AND INDEX_NAME = 'uq_cod_payment_attempt') THEN
    ALTER TABLE repair_bill_payments ADD UNIQUE KEY uq_cod_payment_attempt (delivery_attempt_id);
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
      WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'repair_bill_payments'
      AND CONSTRAINT_NAME = 'fk_cod_payment_attempt') THEN
    ALTER TABLE repair_bill_payments ADD CONSTRAINT fk_cod_payment_attempt
      FOREIGN KEY (delivery_attempt_id) REFERENCES delivery_attempts(delivery_attempt_id);
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
      WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'repair_bill_payments'
      AND CONSTRAINT_NAME = 'chk_payment_delivery_method') THEN
    ALTER TABLE repair_bill_payments ADD CONSTRAINT chk_payment_delivery_method CHECK (
      (payment_method = 'COUNTER_CASH' AND delivery_attempt_id IS NULL)
      OR (payment_method = 'CASH_ON_DELIVERY' AND delivery_attempt_id IS NOT NULL)
    );
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'repair_bill_payments'
      AND COLUMN_NAME = 'payment_method'
      AND COLUMN_TYPE LIKE '%CASH_ON_DELIVERY%') THEN
    ALTER TABLE repair_bill_payments MODIFY COLUMN payment_method
      ENUM('COUNTER_CASH','CASH_ON_DELIVERY') NOT NULL DEFAULT 'COUNTER_CASH';
  END IF;
END$
CALL migrate_cod_delivery()$
DROP PROCEDURE migrate_cod_delivery$
DELIMITER ;

CREATE TABLE IF NOT EXISTS delivery_cash_remittances (
  remittance_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  delivery_run_id BIGINT UNSIGNED NOT NULL,
  courier_user_id BIGINT UNSIGNED NOT NULL,
  expected_amount DECIMAL(12,2) NOT NULL,
  counted_amount DECIMAL(12,2) NULL,
  variance_reason VARCHAR(500) NULL,
  remittance_status ENUM('PENDING','RECEIVED','REVIEWED') NOT NULL DEFAULT 'PENDING',
  received_by_user_id BIGINT UNSIGNED NULL,
  received_at DATETIME NULL,
  reviewed_by_user_id BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (remittance_id),
  UNIQUE KEY uq_delivery_run_remittance (delivery_run_id),
  KEY idx_remittance_status (remittance_status, created_at),
  CONSTRAINT fk_remittance_run FOREIGN KEY (delivery_run_id) REFERENCES delivery_runs(delivery_run_id),
  CONSTRAINT fk_remittance_courier FOREIGN KEY (courier_user_id) REFERENCES users(user_id),
  CONSTRAINT fk_remittance_receiver FOREIGN KEY (received_by_user_id) REFERENCES users(user_id),
  CONSTRAINT fk_remittance_reviewer FOREIGN KEY (reviewed_by_user_id) REFERENCES users(user_id),
  CONSTRAINT chk_remittance_amounts CHECK (
    expected_amount >= 0 AND (counted_amount IS NULL OR counted_amount >= 0)
  ),
  CONSTRAINT chk_remittance_receipt CHECK (
    (remittance_status = 'PENDING' AND counted_amount IS NULL
      AND received_by_user_id IS NULL AND received_at IS NULL)
    OR (remittance_status IN ('RECEIVED','REVIEWED') AND counted_amount IS NOT NULL
      AND received_by_user_id IS NOT NULL AND received_at IS NOT NULL)
  ),
  CONSTRAINT chk_remittance_review CHECK (
    (remittance_status = 'REVIEWED' AND reviewed_by_user_id IS NOT NULL AND reviewed_at IS NOT NULL)
    OR (remittance_status <> 'REVIEWED' AND reviewed_by_user_id IS NULL AND reviewed_at IS NULL)
  )
) ENGINE=InnoDB;


-- A manager's discrepancy decision is evidence only; it never edits cash or bill ledgers.
CREATE TABLE IF NOT EXISTS delivery_remittance_resolutions (
  resolution_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  remittance_id BIGINT UNSIGNED NOT NULL,
  decision ENUM('VARIANCE_ACCEPTED','FOLLOW_UP_REQUIRED','REPAYMENT_CONFIRMED') NOT NULL,
  decision_note VARCHAR(500) NOT NULL,
  decided_by_user_id BIGINT UNSIGNED NOT NULL,
  decided_at DATETIME NOT NULL,
  PRIMARY KEY (resolution_id),
  UNIQUE KEY uq_remittance_resolution (remittance_id),
  CONSTRAINT fk_remittance_resolution_record FOREIGN KEY (remittance_id)
    REFERENCES delivery_cash_remittances(remittance_id),
  CONSTRAINT fk_remittance_resolution_manager FOREIGN KEY (decided_by_user_id)
    REFERENCES users(user_id),
  CONSTRAINT chk_remittance_resolution_note CHECK (CHAR_LENGTH(TRIM(decision_note)) BETWEEN 1 AND 500)
) ENGINE=InnoDB;
