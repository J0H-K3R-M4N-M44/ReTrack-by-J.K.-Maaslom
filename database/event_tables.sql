CREATE TABLE IF NOT EXISTS ticket_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ticket_id INT UNSIGNED NOT NULL,
    kind ENUM('message','note','status') NOT NULL,
    legacy_id INT UNSIGNED NULL,
    actor_user_id INT UNSIGNED NULL,
    note_user_id INT UNSIGNED NULL,
    actor_role VARCHAR(30) NULL,
    sender_name VARCHAR(120) NULL,
    body TEXT NULL,
    old_status VARCHAR(60) NULL,
    new_status VARCHAR(60) NULL,
    is_visible_to_customer TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY source_row (kind, legacy_id),
    KEY chat_cursor (ticket_id, kind, id),
    KEY timeline (ticket_id, kind, created_at, id),
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
    FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (note_user_id) REFERENCES users(id),
    CHECK ((kind='message' AND sender_name IS NOT NULL AND body IS NOT NULL AND actor_role IS NOT NULL)
        OR (kind='note' AND note_user_id IS NOT NULL AND body IS NOT NULL)
        OR (kind='status' AND new_status IS NOT NULL AND actor_role IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS operational_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    channel ENUM('email','sms','qr') NOT NULL,
    legacy_id INT UNSIGNED NULL,
    ticket_id INT UNSIGNED NULL,
    actor_user_id INT UNSIGNED NULL,
    event_type VARCHAR(60) NOT NULL,
    status VARCHAR(60) NOT NULL,
    details JSON NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY source_row (channel, legacy_id),
    KEY channel_recent (channel, id),
    KEY ticket_activity (ticket_id, created_at),
    KEY log_time (created_at),
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE SET NULL,
    FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE OR REPLACE SQL SECURITY INVOKER VIEW rt_messages AS
SELECT id,
       ticket_id,
       actor_role AS sender_type,
       actor_user_id AS sender_user_id,
       sender_name AS sender_name,
       body AS message,
       created_at
FROM ticket_events WHERE kind = 'message';

CREATE OR REPLACE SQL SECURITY INVOKER VIEW rt_progress_notes AS
SELECT id,
       ticket_id,
       note_user_id AS user_id,
       body AS note,
       is_visible_to_customer AS is_visible_to_customer,
       created_at
FROM ticket_events WHERE kind = 'note';

CREATE OR REPLACE SQL SECURITY INVOKER VIEW rt_ticket_status_history AS
SELECT id,
       ticket_id,
       old_status AS old_status,
       new_status AS new_status,
       actor_user_id AS changed_by_user_id,
       actor_role AS changed_by_role,
       body AS remarks,
       created_at
FROM ticket_events WHERE kind = 'status';

CREATE OR REPLACE SQL SECURITY INVOKER VIEW rt_notifications_log AS
SELECT id,
       ticket_id,
       event_type AS event_type,
       status AS status,
       CASE WHEN JSON_TYPE(JSON_EXTRACT(details, '$.recipient_email')) = 'NULL' THEN NULL ELSE JSON_UNQUOTE(JSON_EXTRACT(details, '$.recipient_email')) END AS recipient_email,
       CASE WHEN JSON_TYPE(JSON_EXTRACT(details, '$.subject')) = 'NULL' THEN NULL ELSE JSON_UNQUOTE(JSON_EXTRACT(details, '$.subject')) END AS subject,
       CASE WHEN JSON_TYPE(JSON_EXTRACT(details, '$.error_message')) = 'NULL' THEN NULL ELSE JSON_UNQUOTE(JSON_EXTRACT(details, '$.error_message')) END AS error_message,
       created_at
FROM operational_logs WHERE channel = 'email';

CREATE OR REPLACE SQL SECURITY INVOKER VIEW rt_sms_logs AS
SELECT id,
       ticket_id,
       event_type AS event_type,
       status AS status,
       CASE WHEN JSON_TYPE(JSON_EXTRACT(details, '$.recipient_number')) = 'NULL' THEN NULL ELSE JSON_UNQUOTE(JSON_EXTRACT(details, '$.recipient_number')) END AS recipient_number,
       CASE WHEN JSON_TYPE(JSON_EXTRACT(details, '$.message')) = 'NULL' THEN NULL ELSE JSON_UNQUOTE(JSON_EXTRACT(details, '$.message')) END AS message,
       CASE WHEN JSON_TYPE(JSON_EXTRACT(details, '$.provider')) = 'NULL' THEN NULL ELSE JSON_UNQUOTE(JSON_EXTRACT(details, '$.provider')) END AS provider,
       created_at
FROM operational_logs WHERE channel = 'sms';

CREATE OR REPLACE SQL SECURITY INVOKER VIEW rt_qr_scan_logs AS
SELECT id,
       ticket_id,
       actor_user_id AS actor_user_id,
       event_type AS action,
       status AS result,
       CASE WHEN JSON_TYPE(JSON_EXTRACT(details, '$.actor_type')) = 'NULL' THEN NULL ELSE JSON_UNQUOTE(JSON_EXTRACT(details, '$.actor_type')) END AS actor_type,
       CASE WHEN JSON_TYPE(JSON_EXTRACT(details, '$.ip_address')) = 'NULL' THEN NULL ELSE JSON_UNQUOTE(JSON_EXTRACT(details, '$.ip_address')) END AS ip_address,
       created_at
FROM operational_logs WHERE channel = 'qr';
