-- RepairTrack application schema. Run tools/setup-db.sh from Git Bash.
-- MySQL 8.0.16+. Setup data is added separately with tools/seed.php.

CREATE DATABASE IF NOT EXISTS repairtrack
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE repairtrack;
SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS schema_migrations (
  migration_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  migration_name VARCHAR(120) NOT NULL,
  checksum_sha256 CHAR(64) NOT NULL,
  applied_at DATETIME NOT NULL,
  applied_by VARCHAR(120) NOT NULL DEFAULT 'cli',
  PRIMARY KEY (migration_id),
  UNIQUE KEY uq_schema_migrations_name (migration_name),
  KEY idx_schema_migrations_applied (applied_at)
) ENGINE=InnoDB;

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

CREATE TABLE IF NOT EXISTS branches (
  branch_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  branch_code VARCHAR(20) NOT NULL,
  branch_name VARCHAR(120) NOT NULL,
  address TEXT NULL,
  phone VARCHAR(40) NULL,
  email VARCHAR(190) NULL,
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (branch_id),
  UNIQUE KEY uq_branches_code (branch_code),
  KEY idx_branches_active (is_active)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
  user_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name VARCHAR(160) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('ADMIN','MANAGER','INTAKE_AGENT','TECHNICIAN','COURIER','VIEWER','CASHIER','SUPER_ADMIN','BRANCH_MANAGER','FRONT_DESK') NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role_active (role, is_active)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
  reset_token_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (reset_token_id),
  UNIQUE KEY uq_password_reset_token_hash (token_hash),
  KEY idx_password_reset_user_expiry (user_id, expires_at),
  CONSTRAINT fk_password_reset_user
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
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

CREATE TABLE IF NOT EXISTS user_branch_assignments (
  user_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, branch_id),
  KEY idx_uba_branch (branch_id),
  CONSTRAINT fk_uba_user FOREIGN KEY (user_id) REFERENCES users(user_id),
  CONSTRAINT fk_uba_branch FOREIGN KEY (branch_id) REFERENCES branches(branch_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customers (
  customer_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name VARCHAR(160) NOT NULL,
  normalized_name VARCHAR(160) NOT NULL,
  customer_notes TEXT NULL COMMENT 'Internal notes only; never expose on public tracking page.',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (customer_id),
  KEY idx_customers_normalized_name (normalized_name),
  KEY idx_customers_created_at (created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customer_contacts (
  contact_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id BIGINT UNSIGNED NOT NULL,
  contact_type ENUM('PHONE','EMAIL') NOT NULL,
  contact_value VARCHAR(190) NOT NULL,
  normalized_value VARCHAR(190) NOT NULL,
  is_primary TINYINT(1) NOT NULL DEFAULT 0,
  preferred_for_notifications TINYINT(1) NOT NULL DEFAULT 0,
  verified_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (contact_id),
  UNIQUE KEY uq_customer_contact (customer_id, contact_type, normalized_value),
  KEY idx_contact_search (contact_type, normalized_value),
  CONSTRAINT fk_contacts_customer FOREIGN KEY (customer_id) REFERENCES customers(customer_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customer_devices (
  customer_device_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id BIGINT UNSIGNED NOT NULL,
  device_type VARCHAR(80) NOT NULL,
  make VARCHAR(100) NULL,
  model VARCHAR(160) NULL,
  specifications TEXT NULL,
  serial_number VARCHAR(190) NULL COMMENT 'Optional; do not force a fabricated placeholder.',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (customer_device_id),
  KEY idx_customer_devices_customer (customer_id),
  KEY idx_customer_devices_serial (serial_number),
  CONSTRAINT fk_customer_devices_customer FOREIGN KEY (customer_id) REFERENCES customers(customer_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS storage_locations (
  location_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  branch_id BIGINT UNSIGNED NULL,
  location_code VARCHAR(40) NOT NULL,
  location_name VARCHAR(120) NOT NULL,
  location_type ENUM('BRANCH_BIN','WORKBENCH','TRANSIT','WITH_CUSTOMER','UNKNOWN') NOT NULL DEFAULT 'BRANCH_BIN',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (location_id),
  UNIQUE KEY uq_location_branch_code (branch_id, location_code),
  KEY idx_location_branch_type (branch_id, location_type),
  CONSTRAINT fk_locations_branch FOREIGN KEY (branch_id) REFERENCES branches(branch_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS repair_tickets (
  ticket_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_code VARCHAR(24) NULL COMMENT 'Public ticket code generated only when intake is issued.',
  record_stage ENUM('DRAFT','ISSUED','ABANDONED') NOT NULL DEFAULT 'DRAFT',
  case_state ENUM('OPEN','CLOSED') NULL,
  closure_outcome ENUM('ALL_COMPLETED','ALL_CANCELLED','MIXED_OUTCOME') NULL,
  customer_id BIGINT UNSIGNED NULL,
  intake_branch_id BIGINT UNSIGNED NOT NULL,
  accountable_branch_id BIGINT UNSIGNED NULL,
  accepted_by_user_id BIGINT UNSIGNED NOT NULL,
  arrival_method ENUM('WALK_IN','MAIL') NOT NULL,
  intake_date DATE NULL COMMENT 'Local intake date, set on ticket issuance using Asia/Manila rules.',
  portal_code CHAR(5) NULL,
  portal_pin_hash VARCHAR(255) NULL,
  tracking_token_hash CHAR(64) NULL COMMENT 'Store only a hash of the random public tracking token.',
  tracking_token_ciphertext TEXT NULL COMMENT 'Optional application-encrypted token to reprint the link; encryption key must be outside DB/source control.',
  terms_version VARCHAR(40) NULL,
  terms_version_id BIGINT UNSIGNED NULL,
  terms_accepted TINYINT(1) NOT NULL DEFAULT 0,
  terms_signature_path VARCHAR(500) NULL,
  terms_signed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  issued_at DATETIME NULL,
  closed_at DATETIME NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (ticket_id),
  UNIQUE KEY uq_ticket_code (ticket_code),
  UNIQUE KEY uq_portal_code (portal_code),
  UNIQUE KEY uq_tracking_token_hash (tracking_token_hash),
  KEY idx_ticket_customer_date (customer_id, intake_date),
  KEY idx_ticket_branch_stage (intake_branch_id, record_stage, case_state),
  KEY idx_ticket_accountable_branch (accountable_branch_id, record_stage),
  KEY idx_fk_ticket_accepted_by (accepted_by_user_id),
  KEY idx_fk_ticket_terms_version (terms_version_id),
  CONSTRAINT fk_ticket_customer FOREIGN KEY (customer_id) REFERENCES customers(customer_id),
  CONSTRAINT fk_ticket_intake_branch FOREIGN KEY (intake_branch_id) REFERENCES branches(branch_id),
  CONSTRAINT fk_ticket_accountable_branch FOREIGN KEY (accountable_branch_id) REFERENCES branches(branch_id),
  CONSTRAINT fk_ticket_accepted_by FOREIGN KEY (accepted_by_user_id) REFERENCES users(user_id),
  CONSTRAINT fk_ticket_terms_version FOREIGN KEY (terms_version_id) REFERENCES intake_terms_versions(terms_version_id),
  CONSTRAINT chk_ticket_issue_fields CHECK (
    (record_stage <> 'ISSUED') OR
    (ticket_code IS NOT NULL AND customer_id IS NOT NULL AND accountable_branch_id IS NOT NULL AND issued_at IS NOT NULL AND intake_date IS NOT NULL AND case_state IS NOT NULL AND terms_accepted = 1 AND terms_signature_path IS NOT NULL AND terms_signed_at IS NOT NULL)
  )
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ticket_devices (
  ticket_device_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_id BIGINT UNSIGNED NOT NULL,
  child_sequence SMALLINT UNSIGNED NOT NULL,
  item_code VARCHAR(32) NULL COMMENT 'Child identity, e.g. RT-ABC123-01; allocated at issue.',
  customer_device_id BIGINT UNSIGNED NULL,
  device_type_snapshot VARCHAR(80) NULL COMMENT 'Nullable while the intake record is a draft; required before issue.',
  make_snapshot VARCHAR(100) NULL,
  model_snapshot VARCHAR(160) NULL,
  specifications_snapshot TEXT NULL,
  serial_number_snapshot VARCHAR(190) NULL,
  alternative_identifiers TEXT NULL COMMENT 'Required when serial number is unavailable; per intake evidence.',
  reported_symptoms TEXT NULL,
  condition_notes TEXT NULL,
  accessory_checklist_completed TINYINT(1) NOT NULL DEFAULT 0,
  repair_status ENUM('DRAFT','RECEIVED','DIAGNOSING','AWAITING_CUSTOMER_APPROVAL','AWAITING_PARTS','IN_PROGRESS','TESTING','READY_FOR_PICKUP','COMPLETED','CANCELLED') NOT NULL DEFAULT 'DRAFT',
  repair_started_at DATETIME NULL COMMENT 'First repair start in UTC.',
  public_summary TEXT NULL COMMENT 'Approved customer-facing summary only.',
  assigned_technician_id BIGINT UNSIGNED NULL,
  physical_location_id BIGINT UNSIGNED NULL,
  custody_state ENUM('AT_LOCATION','IN_TRANSIT','WITH_CUSTOMER','UNKNOWN') NOT NULL DEFAULT 'UNKNOWN',
  duplicate_fingerprint CHAR(64) NULL COMMENT 'HMAC fingerprint of normalized name + device identity + local intake date; no raw name in this field.',
  return_handover_at DATETIME NULL,
  return_handover_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (ticket_device_id),
  UNIQUE KEY uq_ticket_device_sequence (ticket_id, child_sequence),
  UNIQUE KEY uq_ticket_device_code (item_code),
  UNIQUE KEY uq_duplicate_fingerprint (duplicate_fingerprint),
  KEY idx_ticket_device_status (repair_status, updated_at),
  KEY idx_ticket_device_location (physical_location_id, custody_state),
  KEY idx_ticket_device_assignee (assigned_technician_id, repair_status),
  KEY idx_ticket_device_customer_device (customer_device_id),
  KEY idx_ticket_device_make_model (make_snapshot, model_snapshot, ticket_id),
  KEY idx_fk_td_handover_by (return_handover_by),
  CONSTRAINT fk_td_ticket FOREIGN KEY (ticket_id) REFERENCES repair_tickets(ticket_id),
  CONSTRAINT fk_td_customer_device FOREIGN KEY (customer_device_id) REFERENCES customer_devices(customer_device_id),
  CONSTRAINT fk_td_technician FOREIGN KEY (assigned_technician_id) REFERENCES users(user_id),
  CONSTRAINT fk_td_location FOREIGN KEY (physical_location_id) REFERENCES storage_locations(location_id),
  CONSTRAINT fk_td_handover_by FOREIGN KEY (return_handover_by) REFERENCES users(user_id),
  CONSTRAINT chk_td_issued_fields CHECK (
    (repair_status = 'DRAFT') OR
    (device_type_snapshot IS NOT NULL AND CHAR_LENGTH(TRIM(device_type_snapshot)) > 0
     AND reported_symptoms IS NOT NULL AND CHAR_LENGTH(TRIM(reported_symptoms)) > 0
     AND condition_notes IS NOT NULL AND CHAR_LENGTH(TRIM(condition_notes)) > 0
     AND accessory_checklist_completed = 1
     AND ((serial_number_snapshot IS NOT NULL AND CHAR_LENGTH(TRIM(serial_number_snapshot)) > 0)
          OR (alternative_identifiers IS NOT NULL AND CHAR_LENGTH(TRIM(alternative_identifiers)) > 0)))
  )
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ticket_accessory_items (
  accessory_item_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_device_id BIGINT UNSIGNED NOT NULL,
  accessory_name VARCHAR(120) NOT NULL,
  received TINYINT(1) NOT NULL DEFAULT 0,
  notes VARCHAR(500) NULL,
  recorded_by_user_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (accessory_item_id),
  KEY idx_accessory_ticket_device (ticket_device_id),
  KEY idx_fk_accessory_recorder (recorded_by_user_id),
  CONSTRAINT fk_accessory_ticket_device FOREIGN KEY (ticket_device_id) REFERENCES ticket_devices(ticket_device_id),
  CONSTRAINT fk_accessory_recorder FOREIGN KEY (recorded_by_user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ticket_device_photos (
  photo_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_device_id BIGINT UNSIGNED NOT NULL,
  photo_category ENUM('OVERALL_CONDITION','DAMAGE_DETAIL','SERIAL_LABEL','ACCESSORIES','OTHER') NOT NULL,
  stored_path VARCHAR(500) NOT NULL,
  original_filename VARCHAR(255) NULL,
  mime_type VARCHAR(100) NOT NULL,
  byte_size BIGINT UNSIGNED NOT NULL,
  sha256_hash CHAR(64) NOT NULL,
  uploaded_by_user_id BIGINT UNSIGNED NOT NULL,
  captured_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (photo_id),
  KEY idx_photos_ticket_device_category (ticket_device_id, photo_category),
  KEY idx_fk_photos_uploader (uploaded_by_user_id),
  CONSTRAINT fk_photos_ticket_device FOREIGN KEY (ticket_device_id) REFERENCES ticket_devices(ticket_device_id),
  CONSTRAINT fk_photos_uploader FOREIGN KEY (uploaded_by_user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ticket_device_acknowledgments (
  acknowledgment_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_device_id BIGINT UNSIGNED NOT NULL,
  acknowledgment_type ENUM('CONDITION_ASSESSMENT') NOT NULL DEFAULT 'CONDITION_ASSESSMENT',
  customer_name_at_signing VARCHAR(160) NOT NULL,
  signature_path VARCHAR(500) NULL,
  policy_version VARCHAR(40) NOT NULL,
  accepted TINYINT(1) NOT NULL,
  signature_source ENUM('COUNTER_CAPTURE','CUSTOMER_PORTAL','SIMULATED_DEMO') NOT NULL DEFAULT 'COUNTER_CAPTURE',
  signed_at DATETIME NULL,
  recorded_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (acknowledgment_id),
  UNIQUE KEY uq_td_ack_version (ticket_device_id, acknowledgment_type, policy_version),
  CONSTRAINT fk_ack_ticket_device FOREIGN KEY (ticket_device_id) REFERENCES ticket_devices(ticket_device_id),
  CONSTRAINT chk_ack_accepted_signature CHECK (accepted = 0 OR (signature_path IS NOT NULL AND signed_at IS NOT NULL))
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ticket_intake_gate_events (
  gate_event_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_id BIGINT UNSIGNED NOT NULL,
  ticket_device_id BIGINT UNSIGNED NULL,
  gate_code ENUM('CUSTOMER_MATCH','DEVICE_IDENTITY','SYMPTOMS','CONDITION_NOTES','ACCESSORY_CHECKLIST','REQUIRED_PHOTOS','CONDITION_SIGNOFF','TERMS_ACCEPTANCE','DUPLICATE_CHECK') NOT NULL,
  passed TINYINT(1) NOT NULL,
  details VARCHAR(1000) NULL,
  checked_by_user_id BIGINT UNSIGNED NOT NULL,
  checked_at DATETIME NOT NULL,
  PRIMARY KEY (gate_event_id),
  KEY idx_gate_ticket (ticket_id, checked_at),
  KEY idx_fk_gate_ticket_device (ticket_device_id),
  KEY idx_fk_gate_user (checked_by_user_id),
  CONSTRAINT fk_gate_ticket FOREIGN KEY (ticket_id) REFERENCES repair_tickets(ticket_id),
  CONSTRAINT fk_gate_ticket_device FOREIGN KEY (ticket_device_id) REFERENCES ticket_devices(ticket_device_id),
  CONSTRAINT fk_gate_user FOREIGN KEY (checked_by_user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ticket_status_events (
  status_event_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_device_id BIGINT UNSIGNED NOT NULL,
  from_status VARCHAR(40) NULL,
  to_status ENUM('DRAFT','RECEIVED','DIAGNOSING','AWAITING_CUSTOMER_APPROVAL','AWAITING_PARTS','IN_PROGRESS','TESTING','READY_FOR_PICKUP','COMPLETED','CANCELLED') NOT NULL,
  actor_type ENUM('USER','CUSTOMER','SYSTEM') NOT NULL DEFAULT 'USER',
  actor_user_id BIGINT UNSIGNED NULL,
  reason_code VARCHAR(60) NULL,
  internal_note TEXT NULL,
  public_summary TEXT NULL,
  is_customer_visible TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (status_event_id),
  KEY idx_status_events_device_time (ticket_device_id, created_at),
  KEY idx_status_events_public (ticket_device_id, is_customer_visible, created_at),
  KEY idx_fk_status_event_actor (actor_user_id),
  CONSTRAINT fk_status_event_device FOREIGN KEY (ticket_device_id) REFERENCES ticket_devices(ticket_device_id),
  CONSTRAINT fk_status_event_actor FOREIGN KEY (actor_user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS repair_qa_reviews (
  review_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_device_id BIGINT UNSIGNED NOT NULL,
  reviewer_user_id BIGINT UNSIGNED NOT NULL,
  result ENUM('PASS','FAIL') NOT NULL,
  review_note TEXT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (review_id),
  KEY idx_qa_device_time (ticket_device_id, created_at),
  KEY idx_fk_qa_reviewer (reviewer_user_id),
  CONSTRAINT fk_qa_device FOREIGN KEY (ticket_device_id) REFERENCES ticket_devices(ticket_device_id),
  CONSTRAINT fk_qa_reviewer FOREIGN KEY (reviewer_user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS device_transfers (
  device_transfer_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  transfer_code VARCHAR(32) NOT NULL,
  from_branch_id BIGINT UNSIGNED NOT NULL,
  to_branch_id BIGINT UNSIGNED NOT NULL,
  status ENUM('IN_TRANSIT','RECEIVED','EXCEPTION','CANCELLED') NOT NULL DEFAULT 'IN_TRANSIT',
  initiated_by_user_id BIGINT UNSIGNED NOT NULL,
  dispatched_at DATETIME NOT NULL,
  received_confirmed_by_user_id BIGINT UNSIGNED NULL,
  received_confirmed_at DATETIME NULL,
  notes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (device_transfer_id),
  UNIQUE KEY uq_device_transfer_code (transfer_code),
  KEY idx_device_transfer_route_status (from_branch_id, to_branch_id, status),
  KEY idx_fk_dt_to_branch (to_branch_id),
  KEY idx_fk_dt_initiator (initiated_by_user_id),
  KEY idx_fk_dt_receiver (received_confirmed_by_user_id),
  CONSTRAINT fk_dt_from_branch FOREIGN KEY (from_branch_id) REFERENCES branches(branch_id),
  CONSTRAINT fk_dt_to_branch FOREIGN KEY (to_branch_id) REFERENCES branches(branch_id),
  CONSTRAINT fk_dt_initiator FOREIGN KEY (initiated_by_user_id) REFERENCES users(user_id),
  CONSTRAINT fk_dt_receiver FOREIGN KEY (received_confirmed_by_user_id) REFERENCES users(user_id),
  CONSTRAINT chk_dt_different_branches CHECK (from_branch_id <> to_branch_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS device_transfer_items (
  device_transfer_item_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  device_transfer_id BIGINT UNSIGNED NOT NULL,
  ticket_device_id BIGINT UNSIGNED NOT NULL,
  from_location_id BIGINT UNSIGNED NOT NULL,
  transit_location_id BIGINT UNSIGNED NOT NULL,
  to_location_id BIGINT UNSIGNED NOT NULL,
  item_status ENUM('IN_TRANSIT','RECEIVED','EXCEPTION','CANCELLED') NOT NULL DEFAULT 'IN_TRANSIT',
  sent_condition_note TEXT NULL,
  receipt_condition_note TEXT NULL,
  received_by_user_id BIGINT UNSIGNED NULL,
  received_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (device_transfer_item_id),
  UNIQUE KEY uq_transfer_device_once (device_transfer_id, ticket_device_id),
  KEY idx_transfer_item_status (item_status, device_transfer_id),
  KEY idx_fk_dti_device (ticket_device_id),
  KEY idx_fk_dti_from_location (from_location_id),
  KEY idx_fk_dti_transit_location (transit_location_id),
  KEY idx_fk_dti_to_location (to_location_id),
  KEY idx_fk_dti_receiver (received_by_user_id),
  CONSTRAINT fk_dti_transfer FOREIGN KEY (device_transfer_id) REFERENCES device_transfers(device_transfer_id),
  CONSTRAINT fk_dti_device FOREIGN KEY (ticket_device_id) REFERENCES ticket_devices(ticket_device_id),
  CONSTRAINT fk_dti_from_location FOREIGN KEY (from_location_id) REFERENCES storage_locations(location_id),
  CONSTRAINT fk_dti_transit_location FOREIGN KEY (transit_location_id) REFERENCES storage_locations(location_id),
  CONSTRAINT fk_dti_to_location FOREIGN KEY (to_location_id) REFERENCES storage_locations(location_id),
  CONSTRAINT fk_dti_receiver FOREIGN KEY (received_by_user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS device_custody_events (
  custody_event_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_device_id BIGINT UNSIGNED NOT NULL,
  event_type ENUM('INTAKE_RECEIVED','LOCATION_CHANGED','TRANSFER_DISPATCHED','TRANSFER_RECEIVED','RETURNED_TO_CUSTOMER','DELIVERY_ATTEMPTED','CUSTODY_EXCEPTION','CORRECTION') NOT NULL,
  from_location_id BIGINT UNSIGNED NULL,
  to_location_id BIGINT UNSIGNED NULL,
  device_transfer_id BIGINT UNSIGNED NULL,
  performed_by_user_id BIGINT UNSIGNED NULL,
  note TEXT NULL,
  happened_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (custody_event_id),
  KEY idx_custody_device_time (ticket_device_id, happened_at),
  KEY idx_custody_transfer (device_transfer_id),
  KEY idx_fk_custody_from (from_location_id),
  KEY idx_fk_custody_to (to_location_id),
  KEY idx_fk_custody_user (performed_by_user_id),
  CONSTRAINT fk_custody_device FOREIGN KEY (ticket_device_id) REFERENCES ticket_devices(ticket_device_id),
  CONSTRAINT fk_custody_from FOREIGN KEY (from_location_id) REFERENCES storage_locations(location_id),
  CONSTRAINT fk_custody_to FOREIGN KEY (to_location_id) REFERENCES storage_locations(location_id),
  CONSTRAINT fk_custody_transfer FOREIGN KEY (device_transfer_id) REFERENCES device_transfers(device_transfer_id),
  CONSTRAINT fk_custody_user FOREIGN KEY (performed_by_user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS parts (
  part_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  sku VARCHAR(80) NOT NULL,
  part_name VARCHAR(160) NOT NULL,
  description TEXT NULL,
  unit_of_measure VARCHAR(30) NOT NULL DEFAULT 'piece',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (part_id),
  UNIQUE KEY uq_parts_sku (sku),
  KEY idx_parts_active_name (is_active, part_name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS branch_inventory (
  branch_id BIGINT UNSIGNED NOT NULL,
  part_id BIGINT UNSIGNED NOT NULL,
  quantity_on_hand DECIMAL(12,3) NOT NULL DEFAULT 0,
  reorder_level DECIMAL(12,3) NOT NULL DEFAULT 5,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (branch_id, part_id),
  KEY idx_inventory_reorder (branch_id, quantity_on_hand, reorder_level),
  KEY idx_fk_inventory_part (part_id),
  CONSTRAINT fk_inventory_branch FOREIGN KEY (branch_id) REFERENCES branches(branch_id),
  CONSTRAINT fk_inventory_part FOREIGN KEY (part_id) REFERENCES parts(part_id),
  CONSTRAINT chk_inventory_nonnegative CHECK (quantity_on_hand >= 0),
  CONSTRAINT chk_inventory_reorder_nonnegative CHECK (reorder_level >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS inventory_transfers (
  inventory_transfer_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  transfer_code VARCHAR(32) NOT NULL,
  from_branch_id BIGINT UNSIGNED NOT NULL,
  to_branch_id BIGINT UNSIGNED NOT NULL,
  status ENUM('IN_TRANSIT','RECEIVED','EXCEPTION','CANCELLED','LOSS_CLOSED') NOT NULL DEFAULT 'IN_TRANSIT',
  initiated_by_user_id BIGINT UNSIGNED NOT NULL,
  dispatched_at DATETIME NOT NULL,
  received_by_user_id BIGINT UNSIGNED NULL,
  received_at DATETIME NULL,
  notes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (inventory_transfer_id),
  UNIQUE KEY uq_inventory_transfer_code (transfer_code),
  KEY idx_inv_transfer_route_status (from_branch_id, to_branch_id, status),
  KEY idx_fk_it_to_branch (to_branch_id),
  KEY idx_fk_it_initiator (initiated_by_user_id),
  KEY idx_fk_it_receiver (received_by_user_id),
  CONSTRAINT fk_it_from_branch FOREIGN KEY (from_branch_id) REFERENCES branches(branch_id),
  CONSTRAINT fk_it_to_branch FOREIGN KEY (to_branch_id) REFERENCES branches(branch_id),
  CONSTRAINT fk_it_initiator FOREIGN KEY (initiated_by_user_id) REFERENCES users(user_id),
  CONSTRAINT fk_it_receiver FOREIGN KEY (received_by_user_id) REFERENCES users(user_id),
  CONSTRAINT chk_it_different_branches CHECK (from_branch_id <> to_branch_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS inventory_transfer_items (
  inventory_transfer_item_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  inventory_transfer_id BIGINT UNSIGNED NOT NULL,
  part_id BIGINT UNSIGNED NOT NULL,
  quantity DECIMAL(12,3) NOT NULL,
  received_quantity DECIMAL(12,3) NULL,
  item_status ENUM('IN_TRANSIT','RECEIVED','EXCEPTION','CANCELLED','LOSS_CLOSED') NOT NULL DEFAULT 'IN_TRANSIT',
  receipt_note VARCHAR(500) NULL,
  PRIMARY KEY (inventory_transfer_item_id),
  UNIQUE KEY uq_inv_transfer_part (inventory_transfer_id, part_id),
  KEY idx_fk_iti_part (part_id),
  CONSTRAINT fk_iti_transfer FOREIGN KEY (inventory_transfer_id) REFERENCES inventory_transfers(inventory_transfer_id),
  CONSTRAINT fk_iti_part FOREIGN KEY (part_id) REFERENCES parts(part_id),
  CONSTRAINT chk_iti_positive_qty CHECK (quantity > 0),
  CONSTRAINT chk_iti_received_qty CHECK (received_quantity IS NULL OR (received_quantity >= 0 AND received_quantity <= quantity))
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS inventory_transactions (
  inventory_transaction_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  branch_id BIGINT UNSIGNED NOT NULL,
  part_id BIGINT UNSIGNED NOT NULL,
  transaction_type ENUM('INITIAL_STOCK','RECEIPT','TICKET_USE','TRANSFER_OUT','TRANSFER_IN','ADJUSTMENT','RETURN') NOT NULL,
  quantity_delta DECIMAL(12,3) NOT NULL,
  ticket_device_id BIGINT UNSIGNED NULL,
  inventory_transfer_item_id BIGINT UNSIGNED NULL,
  reference_code VARCHAR(80) NULL,
  reason VARCHAR(500) NULL,
  performed_by_user_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (inventory_transaction_id),
  KEY idx_inv_tx_branch_part_time (branch_id, part_id, created_at),
  KEY idx_inv_tx_ticket_device (ticket_device_id, transaction_type),
  KEY idx_inv_tx_transfer_item (inventory_transfer_item_id),
  KEY idx_fk_invtx_part (part_id),
  KEY idx_fk_invtx_user (performed_by_user_id),
  CONSTRAINT fk_invtx_branch FOREIGN KEY (branch_id) REFERENCES branches(branch_id),
  CONSTRAINT fk_invtx_part FOREIGN KEY (part_id) REFERENCES parts(part_id),
  CONSTRAINT fk_invtx_ticket_device FOREIGN KEY (ticket_device_id) REFERENCES ticket_devices(ticket_device_id),
  CONSTRAINT fk_invtx_transfer_item FOREIGN KEY (inventory_transfer_item_id) REFERENCES inventory_transfer_items(inventory_transfer_item_id),
  CONSTRAINT fk_invtx_user FOREIGN KEY (performed_by_user_id) REFERENCES users(user_id),
  CONSTRAINT chk_invtx_nonzero_delta CHECK (quantity_delta <> 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ticket_parts_used (
  ticket_part_use_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_device_id BIGINT UNSIGNED NOT NULL,
  part_id BIGINT UNSIGNED NOT NULL,
  inventory_transaction_id BIGINT UNSIGNED NOT NULL,
  quantity_used DECIMAL(12,3) NOT NULL,
  unit_cost_at_use DECIMAL(12,2) NOT NULL DEFAULT 0,
  added_by_user_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (ticket_part_use_id),
  UNIQUE KEY uq_ticket_part_use_movement (inventory_transaction_id),
  KEY idx_ticket_parts_device (ticket_device_id),
  KEY idx_fk_tpu_part (part_id),
  KEY idx_fk_tpu_user (added_by_user_id),
  CONSTRAINT fk_tpu_device FOREIGN KEY (ticket_device_id) REFERENCES ticket_devices(ticket_device_id),
  CONSTRAINT fk_tpu_part FOREIGN KEY (part_id) REFERENCES parts(part_id),
  CONSTRAINT fk_tpu_movement FOREIGN KEY (inventory_transaction_id) REFERENCES inventory_transactions(inventory_transaction_id),
  CONSTRAINT fk_tpu_user FOREIGN KEY (added_by_user_id) REFERENCES users(user_id),
  CONSTRAINT chk_tpu_positive_qty CHECK (quantity_used > 0),
  CONSTRAINT chk_tpu_nonnegative_cost CHECK (unit_cost_at_use >= 0)
) ENGINE=InnoDB;

-- Internal technician-to-manager repair-part needs. Does not purchase, reserve or move stock.
CREATE TABLE IF NOT EXISTS repair_part_requests (
  part_request_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_device_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  part_description VARCHAR(160) NOT NULL,
  quantity DECIMAL(7,3) NOT NULL,
  reason VARCHAR(500) NOT NULL,
  status ENUM('OPEN','ACKNOWLEDGED','DECLINED','RESOLVED') NOT NULL DEFAULT 'OPEN',
  requested_by_user_id BIGINT UNSIGNED NOT NULL,
  reviewed_by_user_id BIGINT UNSIGNED NULL,
  review_note VARCHAR(500) NULL,
  reviewed_at DATETIME NULL,
  resolved_by_user_id BIGINT UNSIGNED NULL,
  resolution_note VARCHAR(500) NULL,
  resolved_at DATETIME NULL,
  version_no INT UNSIGNED NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (part_request_id),
  KEY idx_part_request_device (ticket_device_id, created_at),
  KEY idx_part_request_branch (branch_id, status, created_at),
  KEY idx_fk_part_request_requester (requested_by_user_id),
  KEY idx_fk_part_request_reviewer (reviewed_by_user_id),
  KEY idx_fk_part_request_resolver (resolved_by_user_id),
  CONSTRAINT fk_part_request_device FOREIGN KEY (ticket_device_id) REFERENCES ticket_devices(ticket_device_id),
  CONSTRAINT fk_part_request_branch FOREIGN KEY (branch_id) REFERENCES branches(branch_id),
  CONSTRAINT fk_part_request_requester FOREIGN KEY (requested_by_user_id) REFERENCES users(user_id),
  CONSTRAINT fk_part_request_reviewer FOREIGN KEY (reviewed_by_user_id) REFERENCES users(user_id),
  CONSTRAINT fk_part_request_resolver FOREIGN KEY (resolved_by_user_id) REFERENCES users(user_id),
  CONSTRAINT chk_part_request_quantity CHECK (quantity > 0),
  CONSTRAINT chk_part_request_status CHECK (
    (status = 'OPEN' AND reviewed_by_user_id IS NULL AND reviewed_at IS NULL
      AND resolved_at IS NULL AND resolved_by_user_id IS NULL)
    OR (status IN ('ACKNOWLEDGED','DECLINED') AND reviewed_by_user_id IS NOT NULL
      AND reviewed_at IS NOT NULL AND resolved_at IS NULL AND resolved_by_user_id IS NULL)
    OR (status = 'RESOLVED' AND reviewed_by_user_id IS NOT NULL
      AND reviewed_at IS NOT NULL AND resolved_by_user_id IS NOT NULL AND resolved_at IS NOT NULL)
  )
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS repair_quotes (
  quote_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_device_id BIGINT UNSIGNED NOT NULL,
  version_no SMALLINT UNSIGNED NOT NULL,
  quote_status ENUM('DRAFT','AWAITING_CUSTOMER','APPROVED','DECLINED','EXPIRED','SUPERSEDED') NOT NULL DEFAULT 'DRAFT',
  currency CHAR(3) NOT NULL DEFAULT 'PHP',
  labor_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  parts_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  other_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  total_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  prepared_by_user_id BIGINT UNSIGNED NOT NULL,
  sent_at DATETIME NULL,
  expires_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (quote_id),
  UNIQUE KEY uq_quote_device_version (ticket_device_id, version_no),
  KEY idx_quote_status (quote_status, sent_at),
  KEY idx_fk_quote_preparer (prepared_by_user_id),
  CONSTRAINT fk_quote_device FOREIGN KEY (ticket_device_id) REFERENCES ticket_devices(ticket_device_id),
  CONSTRAINT fk_quote_preparer FOREIGN KEY (prepared_by_user_id) REFERENCES users(user_id),
  CONSTRAINT chk_quote_amounts CHECK (labor_amount >= 0 AND parts_amount >= 0 AND other_amount >= 0 AND total_amount >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS repair_quote_items (
  tracks_branch_stock TINYINT(1) NOT NULL DEFAULT 0,
  quote_item_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  quote_id BIGINT UNSIGNED NOT NULL,
  part_id BIGINT UNSIGNED NULL,
  item_type ENUM('LABOR','PART','OTHER') NOT NULL,
  description VARCHAR(300) NOT NULL,
  quantity DECIMAL(12,3) NOT NULL DEFAULT 1,
  unit_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  line_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (quote_item_id),
  KEY idx_quote_items_quote (quote_id),
  KEY idx_fk_quote_item_part (part_id),
  CONSTRAINT fk_quote_item_quote FOREIGN KEY (quote_id) REFERENCES repair_quotes(quote_id),
  CONSTRAINT fk_quote_item_part FOREIGN KEY (part_id) REFERENCES parts(part_id),
  CONSTRAINT chk_quote_item_qty CHECK (quantity > 0),
  CONSTRAINT chk_quote_item_values CHECK (unit_price >= 0 AND line_total >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS repair_quote_decisions (
  quote_decision_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  quote_id BIGINT UNSIGNED NOT NULL,
  decision ENUM('APPROVED','DECLINED') NOT NULL,
  decision_source ENUM('CUSTOMER_PORTAL','STAFF_RECORDED','SIMULATED_DEMO') NOT NULL,
  recorded_by_user_id BIGINT UNSIGNED NULL,
  customer_name_at_decision VARCHAR(160) NULL,
  customer_comment TEXT NULL,
  decision_at DATETIME NOT NULL,
  PRIMARY KEY (quote_decision_id),
  UNIQUE KEY uq_quote_decision_once (quote_id),
  KEY idx_fk_quote_decision_user (recorded_by_user_id),
  CONSTRAINT fk_quote_decision_quote FOREIGN KEY (quote_id) REFERENCES repair_quotes(quote_id),
  CONSTRAINT fk_quote_decision_user FOREIGN KEY (recorded_by_user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS repair_bills (
  bill_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_id BIGINT UNSIGNED NOT NULL,
  version_no SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  bill_number VARCHAR(32) NULL COMMENT 'Public bill number assigned when issued.',
  bill_status ENUM('DRAFT','ISSUED','VOIDED') NOT NULL DEFAULT 'DRAFT',
  currency CHAR(3) NOT NULL DEFAULT 'PHP',
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  tax_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  total_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  prepared_by_user_id BIGINT UNSIGNED NOT NULL,
  issued_at DATETIME NULL,
  voided_at DATETIME NULL,
  void_reason VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (bill_id),
  UNIQUE KEY uq_bill_ticket_version (ticket_id, version_no),
  UNIQUE KEY uq_bill_number (bill_number),
  KEY idx_bill_status (bill_status, created_at),
  KEY idx_fk_bill_preparer (prepared_by_user_id),
  CONSTRAINT fk_bill_ticket FOREIGN KEY (ticket_id) REFERENCES repair_tickets(ticket_id),
  CONSTRAINT fk_bill_preparer FOREIGN KEY (prepared_by_user_id) REFERENCES users(user_id),
  CONSTRAINT chk_bill_amounts CHECK (subtotal >= 0 AND discount_amount >= 0 AND tax_amount >= 0 AND total_amount >= 0),
  CONSTRAINT chk_bill_issue_fields CHECK (bill_status <> 'ISSUED' OR (bill_number IS NOT NULL AND issued_at IS NOT NULL))
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS repair_bill_items (
  bill_item_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  bill_id BIGINT UNSIGNED NOT NULL,
  ticket_device_id BIGINT UNSIGNED NULL,
  quote_item_id BIGINT UNSIGNED NULL,
  ticket_part_use_id BIGINT UNSIGNED NULL,
  item_type ENUM('DIAGNOSTIC','LABOR','PART','OTHER') NOT NULL,
  description VARCHAR(300) NOT NULL,
  quantity DECIMAL(12,3) NOT NULL DEFAULT 1,
  unit_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  line_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (bill_item_id),
  UNIQUE KEY uq_bill_item_quote_item (quote_item_id),
  UNIQUE KEY uq_bill_item_part_use (ticket_part_use_id),
  KEY idx_bill_items_bill (bill_id),
  KEY idx_bill_items_device (ticket_device_id),
  CONSTRAINT fk_bill_item_bill FOREIGN KEY (bill_id) REFERENCES repair_bills(bill_id),
  CONSTRAINT fk_bill_item_device FOREIGN KEY (ticket_device_id) REFERENCES ticket_devices(ticket_device_id),
  CONSTRAINT fk_bill_item_quote FOREIGN KEY (quote_item_id) REFERENCES repair_quote_items(quote_item_id),
  CONSTRAINT fk_bill_item_part_use FOREIGN KEY (ticket_part_use_id) REFERENCES ticket_parts_used(ticket_part_use_id),
  CONSTRAINT chk_bill_item_values CHECK (quantity > 0 AND unit_price >= 0 AND line_total >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS repair_bill_payments (
  payment_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  bill_id BIGINT UNSIGNED NOT NULL,
  payment_method ENUM('COUNTER_CASH','CASH_ON_DELIVERY') NOT NULL DEFAULT 'COUNTER_CASH',
  amount DECIMAL(12,2) NOT NULL,
  request_key CHAR(64) NOT NULL,
  delivery_attempt_id BIGINT UNSIGNED NULL,
  received_by_user_id BIGINT UNSIGNED NOT NULL,
  received_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (payment_id),
  UNIQUE KEY uq_bill_payment_request (request_key),
  UNIQUE KEY uq_cod_payment_attempt (delivery_attempt_id),
  KEY idx_bill_payment_time (bill_id, received_at),
  KEY idx_fk_payment_collector (received_by_user_id),
  CONSTRAINT fk_payment_bill FOREIGN KEY (bill_id) REFERENCES repair_bills(bill_id),
  CONSTRAINT fk_payment_collector FOREIGN KEY (received_by_user_id) REFERENCES users(user_id),
  CONSTRAINT chk_bill_payment_amount CHECK (amount > 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS repair_bill_changes (
  bill_change_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  bill_id BIGINT UNSIGNED NOT NULL,
  change_type ENUM('CORRECTION','REFUND') NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  reason VARCHAR(500) NOT NULL,
  actor_user_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (bill_change_id),
  KEY idx_bill_changes_bill (bill_id, bill_change_id),
  KEY idx_fk_bill_changes_actor (actor_user_id),
  CONSTRAINT fk_bill_changes_bill FOREIGN KEY (bill_id) REFERENCES repair_bills (bill_id),
  CONSTRAINT fk_bill_changes_actor FOREIGN KEY (actor_user_id) REFERENCES users (user_id),
  CONSTRAINT chk_bill_changes_amount CHECK (amount >= 0 AND (change_type = 'CORRECTION' OR amount > 0))
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ticket_operational_events (
  operational_event_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_device_id BIGINT UNSIGNED NOT NULL,
  event_type ENUM('ON_HOLD_STARTED','ON_HOLD_ENDED','OUT_FOR_DELIVERY','DELIVERY_ATTEMPTED','DELIVERY_CONFIRMED','CUSTOMER_CONTACT_ATTEMPTED','OTHER') NOT NULL,
  note TEXT NULL,
  customer_visible TINYINT(1) NOT NULL DEFAULT 0,
  recorded_by_user_id BIGINT UNSIGNED NULL,
  occurred_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (operational_event_id),
  KEY idx_operational_event_device_time (ticket_device_id, occurred_at),
  KEY idx_fk_operational_user (recorded_by_user_id),
  CONSTRAINT fk_operational_device FOREIGN KEY (ticket_device_id) REFERENCES ticket_devices(ticket_device_id),
  CONSTRAINT fk_operational_user FOREIGN KEY (recorded_by_user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit_events (
  audit_event_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  actor_type ENUM('USER','CUSTOMER','SYSTEM') NOT NULL DEFAULT 'USER',
  actor_user_id BIGINT UNSIGNED NULL,
  entity_type VARCHAR(80) NOT NULL,
  entity_id BIGINT UNSIGNED NOT NULL,
  action VARCHAR(100) NOT NULL,
  before_data JSON NULL,
  after_data JSON NULL,
  reason VARCHAR(500) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (audit_event_id),
  KEY idx_audit_entity (entity_type, entity_id, created_at),
  KEY idx_audit_actor (actor_user_id, created_at),
  CONSTRAINT fk_audit_user FOREIGN KEY (actor_user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- Audit history is append-only for ordinary application database credentials.
DROP TRIGGER IF EXISTS trg_audit_events_no_update;
DROP TRIGGER IF EXISTS trg_audit_events_no_delete;
CREATE TRIGGER trg_audit_events_no_update
BEFORE UPDATE ON audit_events FOR EACH ROW
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_events are append-only';
CREATE TRIGGER trg_audit_events_no_delete
BEFORE DELETE ON audit_events FOR EACH ROW
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_events are append-only';

CREATE TABLE IF NOT EXISTS staff_activity_reads (
  user_id BIGINT UNSIGNED NOT NULL,
  event_group ENUM('repairs','payments','pickups') NOT NULL,
  event_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, event_group, event_id),
  CONSTRAINT fk_staff_activity_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Optional branch stock reservations linked to approved estimate items.
CREATE TABLE IF NOT EXISTS stock_reservations (
  reservation_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  quote_item_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  part_id BIGINT UNSIGNED NOT NULL,
  quantity DECIMAL(12,3) NOT NULL,
  reserved_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_stock_hold_item (quote_item_id),
  KEY idx_stock_hold_shelf (branch_id, part_id),
  KEY idx_fk_stock_res_user (reserved_by),
  CONSTRAINT fk_stock_res_quote_item FOREIGN KEY (quote_item_id) REFERENCES repair_quote_items(quote_item_id),
  CONSTRAINT fk_stock_res_inventory FOREIGN KEY (branch_id, part_id) REFERENCES branch_inventory(branch_id, part_id),
  CONSTRAINT fk_stock_res_user FOREIGN KEY (reserved_by) REFERENCES users(user_id),
  CHECK (quantity > 0)
) ENGINE=InnoDB;

-- A quarantined part is physically separated and never part of usable stock.
-- SHELF: its negative ADJUSTMENT ledger movement removes it from on-hand stock.
-- INSTALLATION: an already-issued/installed part is isolated without double-debiting stock.
CREATE TABLE IF NOT EXISTS stock_quarantines (
  quarantine_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  branch_id BIGINT UNSIGNED NOT NULL,
  part_id BIGINT UNSIGNED NOT NULL,
  quantity DECIMAL(12,3) NOT NULL,
  source_type ENUM('SHELF','INSTALLATION') NOT NULL,
  adjustment_movement_id BIGINT UNSIGNED NULL,
  original_use_movement_id BIGINT UNSIGNED NULL,
  ticket_device_id BIGINT UNSIGNED NULL,
  reason VARCHAR(500) NOT NULL,
  recorded_by_user_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (quarantine_id),
  UNIQUE KEY uq_stock_quarantine_shelf_movement (adjustment_movement_id),
  UNIQUE KEY uq_stock_quarantine_original_use (original_use_movement_id),
  KEY idx_quarantine_branch_part (branch_id, part_id, created_at),
  KEY idx_quarantine_ticket (ticket_device_id),
  KEY idx_fk_quarantine_recorder (recorded_by_user_id),
  CONSTRAINT fk_quarantine_branch_part FOREIGN KEY (branch_id, part_id) REFERENCES branch_inventory(branch_id, part_id),
  CONSTRAINT fk_quarantine_adjustment FOREIGN KEY (adjustment_movement_id) REFERENCES inventory_transactions(inventory_transaction_id),
  CONSTRAINT fk_quarantine_original_use FOREIGN KEY (original_use_movement_id) REFERENCES inventory_transactions(inventory_transaction_id),
  CONSTRAINT fk_quarantine_ticket FOREIGN KEY (ticket_device_id) REFERENCES ticket_devices(ticket_device_id),
  CONSTRAINT fk_quarantine_recorder FOREIGN KEY (recorded_by_user_id) REFERENCES users(user_id),
  CONSTRAINT chk_quarantine_positive CHECK (quantity > 0),
  CONSTRAINT chk_quarantine_source CHECK (
    (source_type = 'SHELF' AND adjustment_movement_id IS NOT NULL
      AND original_use_movement_id IS NULL AND ticket_device_id IS NULL)
    OR (source_type = 'INSTALLATION' AND adjustment_movement_id IS NULL
      AND original_use_movement_id IS NOT NULL AND ticket_device_id IS NOT NULL)
  )
) ENGINE=InnoDB;

-- Original quarantine movements remain immutable. A disposition is a single final decision
-- made by a *different* manager after physically verifying the isolated part.
CREATE TABLE IF NOT EXISTS stock_quarantine_dispositions (
  disposition_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  quarantine_id BIGINT UNSIGNED NOT NULL,
  decision ENUM('RELEASE','SCRAP') NOT NULL,
  release_movement_id BIGINT UNSIGNED NULL,
  approved_by_user_id BIGINT UNSIGNED NOT NULL,
  reason VARCHAR(500) NOT NULL,
  approved_at DATETIME NOT NULL,
  PRIMARY KEY (disposition_id),
  UNIQUE KEY uq_quarantine_final_decision (quarantine_id),
  UNIQUE KEY uq_quarantine_release_movement (release_movement_id),
  KEY idx_fk_disposition_approver (approved_by_user_id),
  CONSTRAINT fk_disposition_quarantine FOREIGN KEY (quarantine_id) REFERENCES stock_quarantines(quarantine_id),
  CONSTRAINT fk_disposition_movement FOREIGN KEY (release_movement_id) REFERENCES inventory_transactions(inventory_transaction_id),
  CONSTRAINT fk_disposition_approver FOREIGN KEY (approved_by_user_id) REFERENCES users(user_id),
  CONSTRAINT chk_disposition_release_movement CHECK (
    (decision = 'RELEASE' AND release_movement_id IS NOT NULL)
    OR (decision = 'SCRAP' AND release_movement_id IS NULL)
  )
) ENGINE=InnoDB;

-- Large physical-count differences are requests, not immediate ledger changes.
-- A pending request is unique per branch/part; old decisions stay as audit evidence.
CREATE TABLE IF NOT EXISTS stock_count_reviews (
  stock_count_review_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  branch_id BIGINT UNSIGNED NOT NULL,
  part_id BIGINT UNSIGNED NOT NULL,
  expected_on_hand DECIMAL(12,3) NOT NULL,
  expected_reserved DECIMAL(12,3) NOT NULL,
  expected_movement_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
  target_on_hand DECIMAL(12,3) NOT NULL,
  reason VARCHAR(500) NOT NULL,
  requested_by_user_id BIGINT UNSIGNED NOT NULL,
  status ENUM('PENDING','APPROVED','REJECTED','CANCELLED') NOT NULL DEFAULT 'PENDING',
  reviewed_by_user_id BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  review_reason VARCHAR(500) NULL,
  adjustment_movement_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  pending_part_id BIGINT UNSIGNED GENERATED ALWAYS AS (
    CASE WHEN status = 'PENDING' THEN part_id ELSE NULL END
  ) STORED,
  PRIMARY KEY (stock_count_review_id),
  UNIQUE KEY uq_pending_stock_count (branch_id, pending_part_id),
  UNIQUE KEY uq_stock_count_adjustment (adjustment_movement_id),
  KEY idx_stock_count_branch_status (branch_id, status, created_at),
  KEY idx_fk_stock_count_branch_part (branch_id, part_id),
  KEY idx_fk_stock_count_requester (requested_by_user_id),
  KEY idx_fk_stock_count_reviewer (reviewed_by_user_id),
  CONSTRAINT fk_stock_count_branch_part FOREIGN KEY (branch_id,part_id) REFERENCES branch_inventory(branch_id,part_id),
  CONSTRAINT fk_stock_count_requester FOREIGN KEY (requested_by_user_id) REFERENCES users(user_id),
  CONSTRAINT fk_stock_count_reviewer FOREIGN KEY (reviewed_by_user_id) REFERENCES users(user_id),
  CONSTRAINT fk_stock_count_movement FOREIGN KEY (adjustment_movement_id) REFERENCES inventory_transactions(inventory_transaction_id),
  CONSTRAINT chk_stock_count_nonnegative CHECK (expected_on_hand >= 0
    AND expected_reserved >= 0 AND target_on_hand >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS stock_transfer_loss_cases (
  loss_case_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  inventory_transfer_item_id BIGINT UNSIGNED NOT NULL,
  missing_audit_event_id BIGINT UNSIGNED NOT NULL,
  received_at_report DECIMAL(12,3) NOT NULL,
  missing_quantity DECIMAL(12,3) NOT NULL,
  evidence_reference VARCHAR(160) NOT NULL,
  report_reason VARCHAR(500) NOT NULL,
  reported_by_user_id BIGINT UNSIGNED NOT NULL,
  reported_at DATETIME NOT NULL,
  status ENUM('PENDING','APPROVED','REJECTED') NOT NULL DEFAULT 'PENDING',
  reviewed_by_user_id BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  review_reason VARCHAR(500) NULL,
  active_item_id BIGINT UNSIGNED GENERATED ALWAYS AS (
    CASE WHEN status IN ('PENDING','APPROVED') THEN inventory_transfer_item_id ELSE NULL END
  ) STORED,
  PRIMARY KEY (loss_case_id),
  UNIQUE KEY uq_active_transfer_loss (active_item_id),
  KEY idx_loss_item_time (inventory_transfer_item_id, reported_at),
  KEY idx_loss_status_time (status, reported_at),
  KEY idx_fk_loss_missing_event (missing_audit_event_id),
  KEY idx_fk_loss_reported_by (reported_by_user_id),
  KEY idx_fk_loss_reviewed_by (reviewed_by_user_id),
  CONSTRAINT fk_loss_transfer_item FOREIGN KEY (inventory_transfer_item_id)
    REFERENCES inventory_transfer_items(inventory_transfer_item_id),
  CONSTRAINT fk_loss_missing_event FOREIGN KEY (missing_audit_event_id)
    REFERENCES audit_events(audit_event_id),
  CONSTRAINT fk_loss_reported_by FOREIGN KEY (reported_by_user_id)
    REFERENCES users(user_id),
  CONSTRAINT fk_loss_reviewed_by FOREIGN KEY (reviewed_by_user_id)
    REFERENCES users(user_id),
  CONSTRAINT chk_loss_positive CHECK (missing_quantity > 0),
  CONSTRAINT chk_loss_received_nonnegative CHECK (received_at_report >= 0)
) ENGINE=InnoDB;

-- Recovered stock after an approved physical loss is a separate, independently
-- approved event. The original approved loss, missing report and dispatch stay intact.
-- Only approval adds a positive TRANSFER_IN and raises received_quantity.
CREATE TABLE IF NOT EXISTS stock_transfer_recoveries (
  recovery_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  loss_case_id BIGINT UNSIGNED NOT NULL,
  quantity DECIMAL(12,3) NOT NULL,
  expected_received_quantity DECIMAL(12,3) NOT NULL,
  evidence_reference VARCHAR(160) NOT NULL,
  report_reason VARCHAR(500) NOT NULL,
  reported_by_user_id BIGINT UNSIGNED NOT NULL,
  reported_at DATETIME NOT NULL,
  status ENUM('PENDING','APPROVED','REJECTED') NOT NULL DEFAULT 'PENDING',
  reviewed_by_user_id BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  review_reason VARCHAR(500) NULL,
  movement_id BIGINT UNSIGNED NULL,
  pending_case_id BIGINT UNSIGNED GENERATED ALWAYS AS (
    CASE WHEN status='PENDING' THEN loss_case_id ELSE NULL END
  ) STORED,
  PRIMARY KEY (recovery_id),
  UNIQUE KEY uq_pending_transfer_recovery (pending_case_id),
  UNIQUE KEY uq_transfer_recovery_movement (movement_id),
  KEY idx_recovery_case_time (loss_case_id, reported_at),
  KEY idx_recovery_status_time (status, reported_at),
  KEY idx_fk_recovery_reporter (reported_by_user_id),
  KEY idx_fk_recovery_reviewer (reviewed_by_user_id),
  CONSTRAINT fk_recovery_loss_case FOREIGN KEY (loss_case_id)
    REFERENCES stock_transfer_loss_cases(loss_case_id),
  CONSTRAINT fk_recovery_reporter FOREIGN KEY (reported_by_user_id)
    REFERENCES users(user_id),
  CONSTRAINT fk_recovery_reviewer FOREIGN KEY (reviewed_by_user_id)
    REFERENCES users(user_id),
  CONSTRAINT fk_recovery_movement FOREIGN KEY (movement_id)
    REFERENCES inventory_transactions(inventory_transaction_id),
  CONSTRAINT chk_recovery_positive CHECK (quantity > 0),
  CONSTRAINT chk_recovery_expected_nonnegative CHECK (expected_received_quantity >= 0),
  CONSTRAINT chk_recovery_approved_movement CHECK (
    (status='APPROVED' AND movement_id IS NOT NULL AND reviewed_by_user_id IS NOT NULL)
    OR (status IN ('PENDING','REJECTED') AND movement_id IS NULL)
  )
) ENGINE=InnoDB;

-- Private, append-only evidence for independently reviewed stock loss/recovery cases.
-- Files are stored outside the project/web root, never in MySQL or public URLs.
CREATE TABLE IF NOT EXISTS stock_transfer_evidence (
  evidence_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  loss_case_id BIGINT UNSIGNED NULL,
  recovery_id BIGINT UNSIGNED NULL,
  stored_name VARCHAR(52) NOT NULL,
  original_filename VARCHAR(150) NOT NULL,
  mime_type ENUM('image/jpeg','image/png','application/pdf') NOT NULL,
  file_bytes INT UNSIGNED NOT NULL,
  sha256 CHAR(64) NOT NULL,
  uploaded_by_user_id BIGINT UNSIGNED NOT NULL,
  uploaded_at DATETIME NOT NULL,
  PRIMARY KEY (evidence_id),
  UNIQUE KEY uq_stock_evidence_stored_name (stored_name),
  KEY idx_stock_evidence_loss (loss_case_id, uploaded_at),
  KEY idx_stock_evidence_recovery (recovery_id, uploaded_at),
  KEY idx_fk_stock_evidence_user (uploaded_by_user_id),
  CONSTRAINT fk_stock_evidence_loss FOREIGN KEY (loss_case_id)
    REFERENCES stock_transfer_loss_cases(loss_case_id),
  CONSTRAINT fk_stock_evidence_recovery FOREIGN KEY (recovery_id)
    REFERENCES stock_transfer_recoveries(recovery_id),
  CONSTRAINT fk_stock_evidence_user FOREIGN KEY (uploaded_by_user_id)
    REFERENCES users(user_id),
  CONSTRAINT chk_stock_evidence_one_case CHECK (
    (loss_case_id IS NOT NULL AND recovery_id IS NULL)
    OR (loss_case_id IS NULL AND recovery_id IS NOT NULL)
  ),
  CONSTRAINT chk_stock_evidence_size CHECK (file_bytes > 0 AND file_bytes <= 5242880)
) ENGINE=InnoDB;

-- Historical PHP cost valuations for approved physical transfer loss cases.
-- This register is NOT a cash receipt, refund, general-ledger entry or stock movement.
-- Every submission records a frozen quantity/cost snapshot; revisions append rows.
CREATE TABLE IF NOT EXISTS part_acquisition_cost_records (
  cost_record_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  branch_id BIGINT UNSIGNED NOT NULL,
  part_id BIGINT UNSIGNED NOT NULL,
  unit_cost_php DECIMAL(12,2) NOT NULL,
  source_type ENUM('SUPPLIER_INVOICE','PURCHASE_RECEIPT','OTHER_VERIFIED') NOT NULL,
  supplier_name VARCHAR(120) NOT NULL,
  document_reference VARCHAR(160) NOT NULL,
  document_date DATE NOT NULL,
  explanation VARCHAR(500) NOT NULL,
  prepared_by_user_id BIGINT UNSIGNED NOT NULL,
  prepared_at DATETIME NOT NULL,
  status ENUM('PENDING','APPROVED','REJECTED') NOT NULL DEFAULT 'PENDING',
  reviewed_by_user_id BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  review_reason VARCHAR(500) NULL,
  pending_branch_id BIGINT UNSIGNED GENERATED ALWAYS AS (
    CASE WHEN status='PENDING' THEN branch_id ELSE NULL END
  ) STORED,
  pending_part_id BIGINT UNSIGNED GENERATED ALWAYS AS (
    CASE WHEN status='PENDING' THEN part_id ELSE NULL END
  ) STORED,
  PRIMARY KEY (cost_record_id),
  UNIQUE KEY uq_pending_part_acquisition_cost (pending_branch_id,pending_part_id),
  KEY idx_part_acquisition_history (branch_id,part_id,cost_record_id),
  KEY idx_part_acquisition_status (status,prepared_at),
  KEY idx_fk_part_cost_part (part_id),
  KEY idx_fk_part_cost_preparer (prepared_by_user_id),
  KEY idx_fk_part_cost_reviewer (reviewed_by_user_id),
  CONSTRAINT fk_part_cost_branch FOREIGN KEY (branch_id) REFERENCES branches(branch_id),
  CONSTRAINT fk_part_cost_part FOREIGN KEY (part_id) REFERENCES parts(part_id),
  CONSTRAINT fk_part_cost_preparer FOREIGN KEY (prepared_by_user_id) REFERENCES users(user_id),
  CONSTRAINT fk_part_cost_reviewer FOREIGN KEY (reviewed_by_user_id) REFERENCES users(user_id),
  CONSTRAINT chk_part_cost_positive CHECK (unit_cost_php > 0 AND unit_cost_php <= 1000000),
  CONSTRAINT chk_part_cost_decision CHECK (
    (status='PENDING' AND reviewed_by_user_id IS NULL AND reviewed_at IS NULL)
    OR (status IN ('APPROVED','REJECTED') AND reviewed_by_user_id IS NOT NULL AND reviewed_at IS NOT NULL)
  )
) ENGINE=InnoDB;

-- Link new monetary valuations to exact immutable, branch-scoped approved cost evidence.
-- Older, manually attested loss valuations remain valid with NULL link.

CREATE TABLE IF NOT EXISTS stock_transfer_loss_valuations (
  valuation_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  loss_case_id BIGINT UNSIGNED NOT NULL,
  revision_no INT UNSIGNED NOT NULL,
  remaining_quantity DECIMAL(12,3) NOT NULL,
  unit_cost_php DECIMAL(12,2) NOT NULL,
  exposure_php DECIMAL(15,2) NOT NULL,
  cost_basis ENUM('SUPPLIER_INVOICE','PURCHASE_RECEIPT','VERIFIED_COST_RECORD','OTHER_VERIFIED') NOT NULL,
  cost_reference VARCHAR(160) NOT NULL,
  part_acquisition_cost_id BIGINT UNSIGNED NULL,
  report_reason VARCHAR(500) NOT NULL,
  prepared_by_user_id BIGINT UNSIGNED NOT NULL,
  prepared_at DATETIME NOT NULL,
  status ENUM('PENDING','APPROVED','REJECTED') NOT NULL DEFAULT 'PENDING',
  reviewed_by_user_id BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  review_reason VARCHAR(500) NULL,
  currency CHAR(3) NOT NULL DEFAULT 'PHP',
  pending_loss_case_id BIGINT UNSIGNED GENERATED ALWAYS AS (
    CASE WHEN status='PENDING' THEN loss_case_id ELSE NULL END
  ) STORED,
  PRIMARY KEY (valuation_id),
  UNIQUE KEY uq_loss_valuation_revision (loss_case_id, revision_no),
  UNIQUE KEY uq_pending_loss_valuation (pending_loss_case_id),
  KEY idx_loss_valuation_latest (loss_case_id, valuation_id),
  KEY idx_loss_valuation_status (status, prepared_at),
  KEY idx_fk_loss_valuation_preparer (prepared_by_user_id),
  KEY idx_fk_loss_valuation_reviewer (reviewed_by_user_id),
  CONSTRAINT fk_loss_valuation_case FOREIGN KEY (loss_case_id)
    REFERENCES stock_transfer_loss_cases(loss_case_id),
  CONSTRAINT fk_loss_valuation_preparer FOREIGN KEY (prepared_by_user_id)
    REFERENCES users(user_id),
  CONSTRAINT fk_loss_valuation_reviewer FOREIGN KEY (reviewed_by_user_id)
    REFERENCES users(user_id),
  KEY idx_loss_valuation_part_cost (part_acquisition_cost_id),
  CONSTRAINT fk_loss_valuation_part_cost FOREIGN KEY (part_acquisition_cost_id)
    REFERENCES part_acquisition_cost_records(cost_record_id),
  CONSTRAINT chk_loss_valuation_remaining CHECK (remaining_quantity >= 0),
  CONSTRAINT chk_loss_valuation_cost CHECK (unit_cost_php > 0 AND unit_cost_php <= 1000000),
  CONSTRAINT chk_loss_valuation_exposure CHECK (exposure_php >= 0),
  CONSTRAINT chk_loss_valuation_currency CHECK (currency='PHP'),
  CONSTRAINT chk_loss_valuation_review_state CHECK (
    (status='PENDING' AND reviewed_by_user_id IS NULL AND reviewed_at IS NULL)
    OR (status IN ('APPROVED','REJECTED') AND reviewed_by_user_id IS NOT NULL
      AND reviewed_at IS NOT NULL)
  )
) ENGINE=InnoDB;

-- Monthly branch-wide physical stocktaking. This is an audited COUNT and sign-off,
-- never a silent replacement for approved inventory adjustments.
CREATE TABLE IF NOT EXISTS inventory_stocktakes (
  stocktake_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  branch_id BIGINT UNSIGNED NOT NULL,
  period_ym CHAR(7) NOT NULL,
  status ENUM('OPEN','PENDING','SIGNED_OFF','CANCELLED') NOT NULL DEFAULT 'OPEN',
  opened_by_user_id BIGINT UNSIGNED NOT NULL,
  opened_at DATETIME NOT NULL,
  submitted_at DATETIME NULL,
  signed_by_user_id BIGINT UNSIGNED NULL,
  signed_at DATETIME NULL,
  decision_note VARCHAR(500) NULL,
  active_branch_id BIGINT UNSIGNED GENERATED ALWAYS AS (
    CASE WHEN status IN ('OPEN','PENDING') THEN branch_id ELSE NULL END
  ) STORED,
  PRIMARY KEY (stocktake_id),
  UNIQUE KEY uq_active_stocktake_branch (active_branch_id),
  KEY idx_stocktake_branch_period (branch_id,period_ym,stocktake_id),
  KEY idx_fk_stocktake_opener (opened_by_user_id),
  KEY idx_fk_stocktake_signer (signed_by_user_id),
  CONSTRAINT fk_stocktake_branch FOREIGN KEY (branch_id) REFERENCES branches(branch_id),
  CONSTRAINT fk_stocktake_opener FOREIGN KEY (opened_by_user_id) REFERENCES users(user_id),
  CONSTRAINT fk_stocktake_signer FOREIGN KEY (signed_by_user_id) REFERENCES users(user_id),
  CONSTRAINT chk_stocktake_period CHECK (period_ym REGEXP '^[0-9]{4}-(0[1-9]|1[0-2])$'),
  CONSTRAINT chk_stocktake_signed CHECK (
    (status='SIGNED_OFF' AND signed_by_user_id IS NOT NULL AND signed_at IS NOT NULL)
    OR (status<>'SIGNED_OFF' AND signed_by_user_id IS NULL AND signed_at IS NULL)
  )
) ENGINE=InnoDB;

-- Every item stocked by the branch (including inactive SKUs) is snapshotted
-- at opening; counts and re-counts preserve evidence through audit_events.
CREATE TABLE IF NOT EXISTS inventory_stocktake_lines (
  stocktake_id BIGINT UNSIGNED NOT NULL,
  part_id BIGINT UNSIGNED NOT NULL,
  opening_on_hand DECIMAL(12,3) NOT NULL,
  opening_reserved DECIMAL(12,3) NOT NULL,
  opening_movement_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
  counted_on_hand DECIMAL(12,3) NULL,
  counted_expected_on_hand DECIMAL(12,3) NULL,
  counted_reserved DECIMAL(12,3) NULL,
  counted_movement_id BIGINT UNSIGNED NULL,
  counted_by_user_id BIGINT UNSIGNED NULL,
  counted_at DATETIME NULL,
  count_note VARCHAR(500) NULL,
  PRIMARY KEY (stocktake_id,part_id),
  KEY idx_stocktake_lines_part (part_id,stocktake_id),
  KEY idx_fk_stocktake_line_counter (counted_by_user_id),
  CONSTRAINT fk_stocktake_line_batch FOREIGN KEY (stocktake_id)
    REFERENCES inventory_stocktakes(stocktake_id),
  CONSTRAINT fk_stocktake_line_part FOREIGN KEY (part_id) REFERENCES parts(part_id),
  CONSTRAINT fk_stocktake_line_counter FOREIGN KEY (counted_by_user_id)
    REFERENCES users(user_id),
  CONSTRAINT chk_stocktake_opening_nonnegative CHECK (
    opening_on_hand>=0 AND opening_reserved>=0
  ),
  CONSTRAINT chk_stocktake_count_complete CHECK (
    (counted_on_hand IS NULL AND counted_expected_on_hand IS NULL
      AND counted_reserved IS NULL AND counted_movement_id IS NULL
      AND counted_by_user_id IS NULL AND counted_at IS NULL AND count_note IS NULL)
    OR (counted_on_hand>=0 AND counted_expected_on_hand>=0 AND counted_reserved>=0
      AND counted_movement_id IS NOT NULL AND counted_by_user_id IS NOT NULL
      AND counted_at IS NOT NULL AND count_note IS NOT NULL)
  )
) ENGINE=InnoDB;

-- Persistent customer conversations and upgrade/customization/cancellation requests.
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
  KEY idx_fk_customer_thread_opener (opened_by_user_id),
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
  KEY idx_fk_customer_interaction_read_message (last_read_message_id),
  CONSTRAINT fk_customer_interaction_read_thread FOREIGN KEY (thread_id)
    REFERENCES customer_interaction_threads(thread_id) ON DELETE CASCADE,
  CONSTRAINT fk_customer_interaction_read_user FOREIGN KEY (user_id)
    REFERENCES users(user_id),
  CONSTRAINT fk_customer_interaction_read_message FOREIGN KEY (last_read_message_id)
    REFERENCES customer_interaction_messages(message_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS mail_delivery_queue (
  job_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  event_key VARCHAR(190) NOT NULL,
  template_key ENUM('CUSTOMER_REPLY','TECHNICIAN_MESSAGE','BRANCH_STAFF_MESSAGE') NOT NULL,
  recipient_user_id BIGINT UNSIGNED NULL,
  customer_id BIGINT UNSIGNED NULL,
  ticket_id BIGINT UNSIGNED NOT NULL,
  thread_id BIGINT UNSIGNED NOT NULL,
  message_id BIGINT UNSIGNED NOT NULL,
  status ENUM('QUEUED','PROCESSING','SENT','FAILED') NOT NULL DEFAULT 'QUEUED',
  attempt_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
  next_attempt_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_error_code VARCHAR(80) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  sent_at DATETIME NULL,
  PRIMARY KEY (job_id),
  UNIQUE KEY uq_mail_delivery_event (event_key),
  KEY idx_mail_delivery_due (status, next_attempt_at, job_id),
  KEY idx_mail_delivery_recipient (recipient_user_id, status),
  KEY idx_mail_delivery_customer (customer_id, status),
  KEY idx_fk_mail_delivery_ticket (ticket_id),
  KEY idx_fk_mail_delivery_thread (thread_id),
  KEY idx_fk_mail_delivery_message (message_id),
  CONSTRAINT fk_mail_delivery_user FOREIGN KEY (recipient_user_id) REFERENCES users(user_id),
  CONSTRAINT fk_mail_delivery_customer FOREIGN KEY (customer_id) REFERENCES customers(customer_id),
  CONSTRAINT fk_mail_delivery_ticket FOREIGN KEY (ticket_id) REFERENCES repair_tickets(ticket_id),
  CONSTRAINT fk_mail_delivery_thread FOREIGN KEY (thread_id) REFERENCES customer_interaction_threads(thread_id),
  CONSTRAINT fk_mail_delivery_message FOREIGN KEY (message_id) REFERENCES customer_interaction_messages(message_id)
) ENGINE=InnoDB;

-- Customer delivery and COD collection. Addresses and contact details are staff-only snapshots.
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
  KEY idx_fk_delivery_run_ticket (ticket_id),
  KEY idx_fk_delivery_run_bill (bill_id),
  KEY idx_fk_delivery_run_assigner (assigned_by_user_id),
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
  KEY idx_fk_delivery_item_device (ticket_device_id),
  CONSTRAINT fk_delivery_item_run FOREIGN KEY (delivery_run_id) REFERENCES delivery_runs(delivery_run_id),
  CONSTRAINT fk_delivery_item_device FOREIGN KEY (ticket_device_id) REFERENCES ticket_devices(ticket_device_id)
) ENGINE=InnoDB;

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
  KEY idx_fk_delivery_attempt_recorder (recorded_by_user_id),
  CONSTRAINT fk_delivery_attempt_run FOREIGN KEY (delivery_run_id) REFERENCES delivery_runs(delivery_run_id),
  CONSTRAINT fk_delivery_attempt_recorder FOREIGN KEY (recorded_by_user_id) REFERENCES users(user_id),
  CONSTRAINT chk_delivery_attempt_handover CHECK (
    (outcome = 'DELIVERED' AND recipient_name IS NOT NULL AND recipient_relationship IS NOT NULL
      AND condition_confirmed = 1 AND cash_received > 0)
    OR (outcome <> 'DELIVERED' AND recipient_name IS NULL AND recipient_relationship IS NULL
      AND condition_confirmed = 0 AND cash_received IS NULL)
  )
) ENGINE=InnoDB;

ALTER TABLE repair_bill_payments
  ADD CONSTRAINT fk_cod_payment_attempt FOREIGN KEY (delivery_attempt_id)
    REFERENCES delivery_attempts(delivery_attempt_id),
  ADD CONSTRAINT chk_payment_delivery_method CHECK (
    (payment_method = 'COUNTER_CASH' AND delivery_attempt_id IS NULL)
    OR (payment_method = 'CASH_ON_DELIVERY' AND delivery_attempt_id IS NOT NULL)
  );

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
  KEY idx_fk_remittance_courier (courier_user_id),
  KEY idx_fk_remittance_receiver (received_by_user_id),
  KEY idx_fk_remittance_reviewer (reviewed_by_user_id),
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
  KEY idx_fk_remittance_resolution_manager (decided_by_user_id),
  CONSTRAINT fk_remittance_resolution_record FOREIGN KEY (remittance_id)
    REFERENCES delivery_cash_remittances(remittance_id),
  CONSTRAINT fk_remittance_resolution_manager FOREIGN KEY (decided_by_user_id)
    REFERENCES users(user_id),
  CONSTRAINT chk_remittance_resolution_note CHECK (CHAR_LENGTH(TRIM(decision_note)) BETWEEN 1 AND 500)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS courier_locations (
  location_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_id BIGINT UNSIGNED NOT NULL,
  delivery_run_id BIGINT UNSIGNED NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  latitude DECIMAL(10,7) NOT NULL,
  longitude DECIMAL(10,7) NOT NULL,
  accuracy_meters DECIMAL(8,2) NULL,
  recorded_at DATETIME NOT NULL,
  PRIMARY KEY (location_id),
  UNIQUE KEY uq_courier_locations_ticket (ticket_id),
  KEY idx_courier_locations_run (delivery_run_id),
  KEY idx_courier_locations_user (user_id),
  KEY idx_courier_locations_time (recorded_at),
  CONSTRAINT fk_courier_loc_ticket FOREIGN KEY (ticket_id) REFERENCES repair_tickets(ticket_id),
  CONSTRAINT fk_courier_loc_run FOREIGN KEY (delivery_run_id) REFERENCES delivery_runs(delivery_run_id),
  CONSTRAINT fk_courier_loc_user FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- Persisted maker/checker requests for sensitive bill exceptions.
-- Execution is performed atomically by the approval service, not by this schema migration.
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
