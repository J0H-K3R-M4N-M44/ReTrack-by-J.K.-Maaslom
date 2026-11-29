-- Independent final QA review. Safe to rerun.
CREATE TABLE IF NOT EXISTS repair_qa_reviews (
  review_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_device_id BIGINT UNSIGNED NOT NULL,
  reviewer_user_id BIGINT UNSIGNED NOT NULL,
  result ENUM('PASS','FAIL') NOT NULL,
  review_note TEXT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (review_id),
  KEY idx_qa_device_time (ticket_device_id, created_at),
  CONSTRAINT fk_qa_device FOREIGN KEY (ticket_device_id) REFERENCES ticket_devices(ticket_device_id),
  CONSTRAINT fk_qa_reviewer FOREIGN KEY (reviewer_user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;
