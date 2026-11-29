-- Add manager-only evidence for a reviewed COD cash discrepancy.
-- This is separate from the original COD payment and the cashier's counted receipt.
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
