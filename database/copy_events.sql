INSERT INTO ticket_events (kind, ticket_id, actor_role, actor_user_id, sender_name, body, created_at, legacy_id, id)
SELECT 'message', ticket_id, sender_type, sender_user_id, sender_name, message, created_at, id, id FROM messages ORDER BY id;

INSERT INTO ticket_events (kind, ticket_id, note_user_id, body, is_visible_to_customer, created_at, legacy_id)
SELECT 'note', ticket_id, user_id, note, is_visible_to_customer, created_at, id FROM progress_notes ORDER BY id;

INSERT INTO ticket_events (kind, ticket_id, old_status, new_status, actor_user_id, actor_role, body, created_at, legacy_id)
SELECT 'status', ticket_id, old_status, new_status, changed_by_user_id, changed_by_role, remarks, created_at, id FROM ticket_status_history ORDER BY id;

INSERT INTO operational_logs (channel, ticket_id, event_type, status, details, created_at, legacy_id)
SELECT 'email', ticket_id, event_type, status, JSON_OBJECT('recipient_email', recipient_email, 'subject', subject, 'error_message', error_message), created_at, id FROM notifications_log ORDER BY id;

INSERT INTO operational_logs (channel, ticket_id, event_type, status, details, created_at, legacy_id)
SELECT 'sms', ticket_id, event_type, status, JSON_OBJECT('recipient_number', recipient_number, 'message', message, 'provider', provider), created_at, id FROM sms_logs ORDER BY id;

INSERT INTO operational_logs (channel, ticket_id, actor_user_id, event_type, status, details, created_at, legacy_id)
SELECT 'qr', ticket_id, actor_user_id, action, result, JSON_OBJECT('actor_type', actor_type, 'ip_address', ip_address), created_at, id FROM qr_scan_logs ORDER BY id;
