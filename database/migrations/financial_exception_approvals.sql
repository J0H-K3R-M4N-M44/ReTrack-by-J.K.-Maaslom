-- Persisted maker/checker requests for sensitive bill exceptions.
-- Approval executes the financial mutation atomically; this migration only creates persistence.
CREATE TABLE IF NOT EXISTS repair_bill_exception_requests (
  request_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  bill_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  action_type ENUM('VOID','CORRECTION','REFUND') NOT NULL,
  requested_amount DECIMAL(12,2) NULL,
  reason VARCHAR(500) NOT NULL,
  bill_version_hash CHAR(64) NOT NULL,
  request_key CHAR(64) NOT NULL,
  status ENUM('PENDING','APPROVED','REJECTED','STALE') NOT NULL DEFAULT 'PENDING',
  requested_by_user_id BIGINT UNSIGNED NOT NULL,
  decided_by_user_id BIGINT UNSIGNED NULL,
  decision_reason VARCHAR(500) NULL,
  requested_at DATETIME NOT NULL,
  decided_at DATETIME NULL,
  executed_at DATETIME NULL,
  result_bill_change_id BIGINT UNSIGNED NULL,
  PRIMARY KEY (request_id),
  UNIQUE KEY uq_bill_exception_request_key (request_key),
  UNIQUE KEY uq_bill_exception_result_change (result_bill_change_id),
  KEY idx_bill_exception_pending (bill_id, status, request_id),
  KEY idx_bill_exception_branch_status (branch_id, status, requested_at),
  KEY idx_bill_exception_requester (requested_by_user_id, requested_at),
  KEY idx_bill_exception_decider (decided_by_user_id, decided_at),
  CONSTRAINT fk_bill_exception_bill FOREIGN KEY (bill_id) REFERENCES repair_bills (bill_id),
  CONSTRAINT fk_bill_exception_branch FOREIGN KEY (branch_id) REFERENCES branches (branch_id),
  CONSTRAINT fk_bill_exception_requester FOREIGN KEY (requested_by_user_id) REFERENCES users (user_id),
  CONSTRAINT fk_bill_exception_decider FOREIGN KEY (decided_by_user_id) REFERENCES users (user_id),
  CONSTRAINT fk_bill_exception_result_change FOREIGN KEY (result_bill_change_id) REFERENCES repair_bill_changes (bill_change_id),
  CONSTRAINT chk_bill_exception_amount CHECK (
    (action_type = 'VOID' AND requested_amount IS NULL) OR
    (action_type IN ('CORRECTION','REFUND') AND requested_amount IS NOT NULL AND requested_amount > 0)
  ),
  CONSTRAINT chk_bill_exception_decision CHECK (
    (status = 'PENDING' AND decided_by_user_id IS NULL AND decided_at IS NULL AND executed_at IS NULL
      AND decision_reason IS NULL AND result_bill_change_id IS NULL) OR
    (status IN ('APPROVED','REJECTED','STALE') AND decided_by_user_id IS NOT NULL AND decided_at IS NOT NULL)
  ),
  CONSTRAINT chk_bill_exception_execution CHECK (
    (status = 'APPROVED' AND executed_at IS NOT NULL AND
      ((action_type = 'VOID' AND result_bill_change_id IS NULL) OR
       (action_type IN ('CORRECTION','REFUND') AND result_bill_change_id IS NOT NULL))) OR
    (status <> 'APPROVED' AND executed_at IS NULL AND result_bill_change_id IS NULL)
  )
) ENGINE=InnoDB;
