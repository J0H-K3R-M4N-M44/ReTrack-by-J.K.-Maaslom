-- RepairTrack Multi-Branch Device Repair Tracking System
-- Database Schema (MySQL 8 / MariaDB 10.4+)

CREATE DATABASE IF NOT EXISTS `repairtrack`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `repairtrack`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `login_attempts`;
DROP TABLE IF EXISTS `sms_logs`;
DROP TABLE IF EXISTS `notifications_log`;
DROP TABLE IF EXISTS `progress_notes`;
DROP TABLE IF EXISTS `messages`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `invoices`;
DROP TABLE IF EXISTS `receipt_items`;
DROP TABLE IF EXISTS `receipts`;
DROP TABLE IF EXISTS `quote_items`;
DROP TABLE IF EXISTS `quotes`;
DROP TABLE IF EXISTS `ticket_status_history`;
DROP TABLE IF EXISTS `tickets`;
DROP TABLE IF EXISTS `customers`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `branches`;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Branches
CREATE TABLE `branches` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(120) NOT NULL,
    `code` VARCHAR(20) NOT NULL UNIQUE,
    `address` VARCHAR(255) NOT NULL,
    `contact_number` VARCHAR(30) NOT NULL,
    `email` VARCHAR(120) NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_branches_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Staff Users
CREATE TABLE `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `branch_id` INT UNSIGNED NULL,
    `full_name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'cashier', 'technician') NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_users_branch_role` (`branch_id`, `role`),
    INDEX `idx_users_active` (`is_active`),
    CONSTRAINT `fk_users_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Customers (No account / no password)
CREATE TABLE `customers` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name` VARCHAR(120) NOT NULL,
    `contact_number` VARCHAR(30) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_customers_contact` (`contact_number`),
    INDEX `idx_customers_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tickets
CREATE TABLE `tickets` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ticket_code` VARCHAR(10) NOT NULL UNIQUE,
    `portal_pin` VARCHAR(10) NOT NULL,
    `branch_id` INT UNSIGNED NOT NULL,
    `customer_id` INT UNSIGNED NOT NULL,
    `cashier_id` INT UNSIGNED NOT NULL,
    `technician_id` INT UNSIGNED NULL,
    `release_handler_id` INT UNSIGNED NULL,
    `device_type` VARCHAR(60) NOT NULL,
    `brand` VARCHAR(80) NOT NULL,
    `model` VARCHAR(100) NOT NULL,
    `serial_imei` VARCHAR(100) NOT NULL,
    `accessories` VARCHAR(255) NULL,
    `reported_issue` TEXT NOT NULL,
    `intake_type` ENUM('Walk-in', 'Mail-in') NOT NULL DEFAULT 'Walk-in',
    `courier_name` VARCHAR(100) NULL,
    `courier_tracking_no` VARCHAR(100) NULL,
    `arrival_condition_notes` TEXT NULL,
    `intake_photo_path` VARCHAR(255) NULL,
    `status` ENUM(
        'Received',
        'Diagnosing',
        'Awaiting Admin Validation',
        'Awaiting Customer Approval',
        'In Repair',
        'Waiting for Parts',
        'Repaired - For Validation',
        'Unrepairable - Ready for Return',
        'Denied - Ready for Return',
        'Quote Expired',
        'Ready for Pickup',
        'Out for Delivery',
        'Released'
    ) NOT NULL DEFAULT 'Received',
    `qr_code_path` VARCHAR(255) NULL,
    `repair_started_at` DATETIME NULL,
    `repair_completed_at` DATETIME NULL,
    `unrepairable_reason` TEXT NULL,
    `diagnostic_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `release_method` ENUM('Pickup', 'Delivery') NULL,
    `delivery_courier` VARCHAR(100) NULL,
    `delivery_tracking_no` VARCHAR(100) NULL,
    `release_verification_note` VARCHAR(255) NULL,
    `released_at` DATETIME NULL,
    `unclaimed_policy_note` VARCHAR(255) NOT NULL DEFAULT 'Unclaimed devices after 30 days from ready date are subject to branch storage policy.',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_tickets_branch_status` (`branch_id`, `status`),
    INDEX `idx_tickets_technician` (`technician_id`, `status`),
    INDEX `idx_tickets_status` (`status`),
    INDEX `idx_tickets_created` (`created_at`),
    CONSTRAINT `fk_tickets_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
    CONSTRAINT `fk_tickets_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
    CONSTRAINT `fk_tickets_cashier` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_tickets_technician` FOREIGN KEY (`technician_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_tickets_release_handler` FOREIGN KEY (`release_handler_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Ticket Status History
CREATE TABLE `ticket_status_history` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ticket_id` INT UNSIGNED NOT NULL,
    `old_status` VARCHAR(60) NULL,
    `new_status` VARCHAR(60) NOT NULL,
    `changed_by_user_id` INT UNSIGNED NULL,
    `changed_by_role` VARCHAR(30) NOT NULL,
    `remarks` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_history_ticket` (`ticket_id`, `created_at`),
    CONSTRAINT `fk_history_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_history_user` FOREIGN KEY (`changed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Quotes
CREATE TABLE `quotes` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ticket_id` INT UNSIGNED NOT NULL,
    `technician_id` INT UNSIGNED NOT NULL,
    `version` INT UNSIGNED NOT NULL DEFAULT 1,
    `status` ENUM(
        'Pending Admin Validation',
        'Returned for Revision',
        'Awaiting Customer Approval',
        'Approved by Customer',
        'Denied by Customer',
        'Expired'
    ) NOT NULL DEFAULT 'Pending Admin Validation',
    `admin_id` INT UNSIGNED NULL,
    `admin_remarks` TEXT NULL,
    `subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `approved_total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `diagnostic_fee` DECIMAL(10,2) NOT NULL DEFAULT 300.00,
    `expires_at` DATETIME NULL,
    `reminder_sent_at` DATETIME NULL,
    `customer_responded_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_quotes_ticket` (`ticket_id`),
    INDEX `idx_quotes_status_expires` (`status`, `expires_at`),
    CONSTRAINT `fk_quotes_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_quotes_tech` FOREIGN KEY (`technician_id`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_quotes_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Quote Line Items
CREATE TABLE `quote_items` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `quote_id` INT UNSIGNED NOT NULL,
    `item_type` ENUM('Service', 'Part', 'Upgrade', 'Labor') NOT NULL,
    `description` VARCHAR(255) NOT NULL,
    `qty` INT UNSIGNED NOT NULL DEFAULT 1,
    `unit_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `line_total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `is_optional` TINYINT(1) NOT NULL DEFAULT 0,
    `customer_accepted` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_quote_items_quote` (`quote_id`),
    CONSTRAINT `fk_quote_items_quote` FOREIGN KEY (`quote_id`) REFERENCES `quotes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Technician Final Receipts
CREATE TABLE `receipts` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ticket_id` INT UNSIGNED NOT NULL,
    `quote_id` INT UNSIGNED NULL,
    `technician_id` INT UNSIGNED NOT NULL,
    `notes` TEXT NULL,
    `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `has_mismatch` TINYINT(1) NOT NULL DEFAULT 0,
    `validated_by_user_id` INT UNSIGNED NULL,
    `validated_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_receipts_ticket` (`ticket_id`),
    CONSTRAINT `fk_receipts_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_receipts_quote` FOREIGN KEY (`quote_id`) REFERENCES `quotes` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_receipts_tech` FOREIGN KEY (`technician_id`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_receipts_validator` FOREIGN KEY (`validated_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Receipt Line Items
CREATE TABLE `receipt_items` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `receipt_id` INT UNSIGNED NOT NULL,
    `item_type` ENUM('Service', 'Part', 'Upgrade', 'Labor') NOT NULL,
    `description` VARCHAR(255) NOT NULL,
    `qty` INT UNSIGNED NOT NULL DEFAULT 1,
    `unit_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `line_total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_receipt_items_receipt` (`receipt_id`),
    CONSTRAINT `fk_receipt_items_receipt` FOREIGN KEY (`receipt_id`) REFERENCES `receipts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Invoices
CREATE TABLE `invoices` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `invoice_number` VARCHAR(30) NOT NULL UNIQUE,
    `ticket_id` INT UNSIGNED NOT NULL,
    `branch_id` INT UNSIGNED NOT NULL,
    `cashier_id` INT UNSIGNED NOT NULL,
    `subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `diagnostic_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `amount_paid` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `payment_status` ENUM('Unpaid', 'Partial', 'Paid') NOT NULL DEFAULT 'Unpaid',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_invoices_ticket` (`ticket_id`),
    INDEX `idx_invoices_branch_created` (`branch_id`, `created_at`),
    CONSTRAINT `fk_invoices_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_invoices_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
    CONSTRAINT `fk_invoices_cashier` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Payments
CREATE TABLE `payments` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `invoice_id` INT UNSIGNED NOT NULL,
    `ticket_id` INT UNSIGNED NOT NULL,
    `recorded_by_user_id` INT UNSIGNED NOT NULL,
    `payment_method` ENUM('Cash', 'GCash', 'Maya', 'Bank Transfer', 'Card') NOT NULL DEFAULT 'Cash',
    `amount` DECIMAL(10,2) NOT NULL,
    `reference_no` VARCHAR(100) NULL,
    `paid_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_payments_invoice` (`invoice_id`),
    INDEX `idx_payments_paid_at` (`paid_at`),
    CONSTRAINT `fk_payments_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_payments_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_payments_user` FOREIGN KEY (`recorded_by_user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Chat Messages (Customer <-> Technician)
CREATE TABLE `messages` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ticket_id` INT UNSIGNED NOT NULL,
    `sender_type` ENUM('customer', 'technician', 'cashier', 'admin') NOT NULL,
    `sender_user_id` INT UNSIGNED NULL,
    `sender_name` VARCHAR(120) NOT NULL,
    `message` TEXT NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_messages_ticket` (`ticket_id`, `id`),
    CONSTRAINT `fk_messages_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_messages_user` FOREIGN KEY (`sender_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Repair Progress Notes
CREATE TABLE `progress_notes` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ticket_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `note` TEXT NOT NULL,
    `is_visible_to_customer` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_progress_notes_ticket` (`ticket_id`, `created_at`),
    CONSTRAINT `fk_progress_notes_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_progress_notes_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Email Notifications Log
CREATE TABLE `notifications_log` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ticket_id` INT UNSIGNED NULL,
    `recipient_email` VARCHAR(150) NOT NULL,
    `subject` VARCHAR(255) NOT NULL,
    `event_type` VARCHAR(60) NOT NULL,
    `status` ENUM('sent', 'failed', 'logged') NOT NULL DEFAULT 'logged',
    `error_message` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_notifications_ticket` (`ticket_id`),
    CONSTRAINT `fk_notifications_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Simulated SMS Logs (Ready for Semaphore / gateway swap)
CREATE TABLE `sms_logs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ticket_id` INT UNSIGNED NULL,
    `recipient_number` VARCHAR(30) NOT NULL,
    `message` TEXT NOT NULL,
    `event_type` VARCHAR(60) NOT NULL,
    `provider` VARCHAR(50) NOT NULL DEFAULT 'mock',
    `status` VARCHAR(20) NOT NULL DEFAULT 'logged',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_sms_ticket` (`ticket_id`),
    CONSTRAINT `fk_sms_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. Customer Portal Login Attempts (Rate-limit / 15-min lockout after 5 failures)
CREATE TABLE `login_attempts` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ticket_code` VARCHAR(10) NOT NULL,
    `ip_address` VARCHAR(45) NOT NULL,
    `failed_attempts` INT UNSIGNED NOT NULL DEFAULT 0,
    `locked_until` DATETIME NULL,
    `last_attempt_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_login_ticket_ip` (`ticket_code`, `ip_address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. Audit Logs
CREATE TABLE `audit_logs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NULL,
    `actor_role` VARCHAR(30) NOT NULL,
    `actor_name` VARCHAR(120) NOT NULL,
    `action` VARCHAR(100) NOT NULL,
    `entity_type` VARCHAR(60) NOT NULL,
    `entity_id` INT UNSIGNED NULL,
    `ticket_id` INT UNSIGNED NULL,
    `details` TEXT NULL,
    `ip_address` VARCHAR(45) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_audit_created` (`created_at`),
    INDEX `idx_audit_ticket` (`ticket_id`),
    INDEX `idx_audit_action` (`action`),
    CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_audit_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
