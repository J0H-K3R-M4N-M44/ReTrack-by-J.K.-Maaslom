-- Add persistent customer conversations and service requests. Safe to rerun.
-- Run with php tools/migrate.php after backing up the selected database.
-- Customer conversations and requests are separate from estimate decision comments.
CREATE TABLE IF NOT EXISTS customer_interaction_threads (
  thread_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_device_id BIGINT UNSIGNED NOT NULL,
  thread_type ENUM('CONVERSATION','UPGRADE','CUSTOMIZATION','CANCELLATION') NOT NULL,
  subject VARCHAR(160) NOT NULL,
  request_category ENUM('MEMORY','STORAGE','BATTERY','DISPLAY','COOLING','NETWORK','SOFTWARE','OTHER') NULL,
  status ENUM('OPEN','IN_REVIEW','APPROVED','DECLINED','WITHDRAWN','RESOLVED') NOT NULL DEFAULT 'OPEN',
  response_state ENUM('NEW','IN_REVIEW','WAITING_CUSTOMER','WAITING_INTERNAL','RESOLVED') NOT NULL DEFAULT 'NEW',
  opened_by ENUM('CUSTOMER','STAFF') NOT NULL DEFAULT 'CUSTOMER',
  opened_by_user_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (thread_id),
  KEY idx_customer_threads_device (ticket_device_id, created_at),
  KEY idx_customer_threads_status (status, updated_at),
  CONSTRAINT fk_customer_thread_device FOREIGN KEY (ticket_device_id)
    REFERENCES ticket_devices(ticket_device_id),
  CONSTRAINT fk_customer_thread_opener FOREIGN KEY (opened_by_user_id)
    REFERENCES users(user_id),
  CONSTRAINT chk_customer_thread_opener CHECK (
    (opened_by='CUSTOMER' AND opened_by_user_id IS NULL)
    OR (opened_by='STAFF' AND opened_by_user_id IS NOT NULL)
  )
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customer_interaction_messages (
  message_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  thread_id BIGINT UNSIGNED NOT NULL,
  sender_type ENUM('CUSTOMER','STAFF','SYSTEM') NOT NULL,
  visibility ENUM('CUSTOMER','INTERNAL') NOT NULL DEFAULT 'CUSTOMER',
  sender_user_id BIGINT UNSIGNED NULL,
  message_body TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (message_id),
  KEY idx_customer_messages_thread (thread_id, created_at, message_id),
  KEY idx_customer_messages_sender (sender_user_id, created_at),
  CONSTRAINT fk_customer_message_thread FOREIGN KEY (thread_id)
    REFERENCES customer_interaction_threads(thread_id) ON DELETE CASCADE,
  CONSTRAINT fk_customer_message_sender FOREIGN KEY (sender_user_id)
    REFERENCES users(user_id),
  CONSTRAINT chk_customer_message_sender CHECK (
    (sender_type='STAFF' AND sender_user_id IS NOT NULL)
    OR (sender_type IN ('CUSTOMER','SYSTEM') AND sender_user_id IS NULL)
  ),
  CONSTRAINT chk_customer_message_body CHECK (
    CHAR_LENGTH(TRIM(message_body)) BETWEEN 1 AND 2000
  )
) ENGINE=InnoDB;


-- Per-staff read position for unread customer-message indicators.
CREATE TABLE IF NOT EXISTS customer_interaction_reads (
  thread_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  last_read_message_id BIGINT UNSIGNED NULL,
  last_read_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (thread_id, user_id),
  KEY idx_customer_interaction_reads_user (user_id, last_read_at),
  CONSTRAINT fk_customer_interaction_read_thread FOREIGN KEY (thread_id)
    REFERENCES customer_interaction_threads(thread_id) ON DELETE CASCADE,
  CONSTRAINT fk_customer_interaction_read_user FOREIGN KEY (user_id)
    REFERENCES users(user_id),
  CONSTRAINT fk_customer_interaction_read_message FOREIGN KEY (last_read_message_id)
    REFERENCES customer_interaction_messages(message_id)
) ENGINE=InnoDB;
